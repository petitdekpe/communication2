<?php

namespace App\Tests\Admin;

use App\Admin\ResourceRegistry;
use App\Admin\UploadStorage;
use App\Entity\AccreditationRequest;
use App\Entity\Article;
use App\Entity\Document;
use App\Entity\Page;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Safeguards of the administration: e-mails, uploaded files, addresses, accounts and rights.
 */
final class AdminSafeguardsTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private User $user;
    /** @var list<array{class-string, int}> */
    private array $created = [];
    /** @var list<string> */
    private array $files = [];

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
    }

    protected function tearDown(): void
    {
        $this->em->clear();
        foreach (array_reverse($this->created) as [$class, $id]) {
            if ($entity = $this->em->find($class, $id)) {
                $this->em->remove($entity);
            }
        }
        $this->em->flush();
        array_map(static fn (string $file) => @unlink($file), $this->files);
        parent::tearDown();
    }

    private function track(object $entity): void
    {
        $this->created[] = [$entity::class, $entity->getId()];
    }

    private function loginAs(string $role): void
    {
        $this->user = (new User())
            ->setEmail(uniqid('test-', true).'@example.invalid')
            ->setFullName('Testeur Admin')
            ->setRoles([$role])
            ->setPassword('x');
        $this->em->persist($this->user);
        $this->em->flush();
        $this->track($this->user);
        $this->client->loginUser($this->user);
    }

    private function paths(string $name): array
    {
        $project = static::getContainer()->getParameter('kernel.project_dir');
        $private = static::getContainer()->getParameter('app.private_uploads_dir');
        $paths = [
            'public' => $project.'/public/uploads/documents/'.$name,
            'private' => $private.'/documents/'.$name,
            'retired' => $private.'/_retires/documents/'.$name,
        ];
        array_push($this->files, ...array_values($paths));

        return $paths;
    }

    private function assertStoredOnlyIn(string $where, array $paths): void
    {
        clearstatcache();
        foreach ($paths as $key => $path) {
            self::assertSame($key === $where, is_file($path), $key.' (expected: '.$where.')');
        }
    }

    private function toggleDocument(string $title): void
    {
        $crawler = $this->client->request('GET', '/admin/documents?q='.urlencode($title));
        $this->client->submit($crawler->filter('form[action$="/toggle/isPublished"]')->first()->form());
    }

    public function testEveryUploadFieldIsWatched(): void
    {
        $declared = [];
        foreach (static::getContainer()->get(ResourceRegistry::class)->all() as $definition) {
            foreach ($definition->fields as $field) {
                if (\in_array($field->type, ['image', 'file'], true)) {
                    $declared[$definition->entityClass][$field->name] = $field->folder;
                }
            }
        }

        self::assertEquals($declared, UploadStorage::FIELDS);
    }

    public function testDocumentFileIsPublicOnlyWhileItIsPublishedAndUsed(): void
    {
        $this->loginAs('ROLE_EDITOR');
        $source = sys_get_temp_dir().'/note-secrete.pdf';
        file_put_contents($source, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $this->files[] = $source;

        $crawler = $this->client->request('GET', '/admin/documents/new');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form['resource[title]'] = 'Document de test brouillon';
        $form['resource[type]'] = 'Rapport';
        $form['resource[publishedAt]'] = '2026-01-15';
        $form['resource[file]']->upload($source);
        $form['resource[isPublished]']->untick();
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/documents');

        $document = $this->em->getRepository(Document::class)->findOneBy(['title' => 'Document de test brouillon']);
        $this->track($document);
        $name = $document->getFile();
        $paths = $this->paths($name);
        $this->assertStoredOnlyIn('private', $paths);

        // Editors can still open it, visitors cannot.
        $this->client->request('GET', '/admin/fichiers/documents/'.$name);
        self::assertResponseIsSuccessful();
        $this->client->getCookieJar()->clear();
        $this->client->request('GET', '/admin/fichiers/documents/'.$name);
        self::assertResponseRedirects('/connexion');
        $this->client->loginUser($this->user);

        $this->toggleDocument('Document de test brouillon');
        $this->assertStoredOnlyIn('public', $paths);
        $this->toggleDocument('Document de test brouillon');
        $this->assertStoredOnlyIn('private', $paths);
        $this->toggleDocument('Document de test brouillon');

        // Removing the file from the record takes it offline.
        $crawler = $this->client->request('GET', '/admin/documents/'.$document->getId().'/edit');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form['resource[file__remove]']->tick();
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/documents');
        $this->assertStoredOnlyIn('retired', $paths);
    }

    public function testSharedFileStaysUntilItsLastRecordIsDeleted(): void
    {
        $name = 'partage-'.bin2hex(random_bytes(6)).'.pdf';
        $paths = $this->paths($name);
        if (!is_dir(\dirname($paths['public']))) {
            mkdir(\dirname($paths['public']), 0755, true);
        }
        file_put_contents($paths['public'], '%PDF-1.4');

        $documents = [];
        foreach (['Partage A', 'Partage B'] as $title) {
            $documents[] = $document = (new Document())->setTitle($title)->setType('Rapport')
                ->setPublishedAt(new \DateTimeImmutable())->setFile($name)->setIsPublished(true);
            $this->em->persist($document);
        }
        $this->em->flush();
        array_map($this->track(...), $documents);

        $this->em->remove($documents[0]);
        $this->em->flush();
        $this->assertStoredOnlyIn('public', $paths);

        $this->em->remove($documents[1]);
        $this->em->flush();
        $this->assertStoredOnlyIn('retired', $paths);
    }

    public function testSameTitleGivesDistinctAddresses(): void
    {
        $this->loginAs('ROLE_EDITOR');

        foreach (['compte-rendu-de-test', 'compte-rendu-de-test-2', 'compte-rendu-de-test-3'] as $expected) {
            $crawler = $this->client->request('GET', '/admin/articles/new');
            $form = $crawler->selectButton('Enregistrer')->form();
            $form['resource[title]'] = 'Compte rendu de test';
            $this->client->submit($form);
            self::assertResponseRedirects('/admin/articles');

            $article = $this->em->getRepository(Article::class)->findOneBy(['slug' => $expected]);
            self::assertNotNull($article, $expected);
            $this->track($article);
        }

        // An address typed twice is reported on the form.
        $page = (new Page())->setTitle('Existante')->setSlug('adresse-deja-prise');
        $this->em->persist($page);
        $this->em->flush();
        $this->track($page);

        $crawler = $this->client->request('GET', '/admin/pages/new');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form['resource[title]'] = 'Doublon';
        $form['resource[slug]'] = 'adresse-deja-prise';
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.adm-errors', 'Cette adresse est déjà utilisée.');
    }

    public function testOwnAccountAndLastAdministratorAreProtected(): void
    {
        $this->loginAs('ROLE_ADMIN');
        $id = $this->user->getId();

        $crawler = $this->client->request('GET', '/admin/utilisateurs?q='.urlencode($this->user->getEmail()));
        $token = $crawler->filter('[data-confirm-delete]')->first()->attr('data-token');
        $this->client->request('POST', '/admin/utilisateurs/'.$id.'/delete', ['_token' => $token]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.adm-flash', 'votre propre compte');

        $crawler = $this->client->request('GET', '/admin/utilisateurs/'.$id.'/edit');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form['resource[roles]'][0]->untick();
        $form['resource[roles]'][1]->tick();
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('.adm-errors', 'seul administrateur');

        // The refusal changed nothing and did not sign the administrator out.
        $this->client->request('GET', '/admin/utilisateurs');
        self::assertResponseIsSuccessful();
        $this->em->clear();
        self::assertContains('ROLE_ADMIN', $this->em->find(User::class, $id)->getRoles());
    }

    public function testSettingsAreReservedToAdministrators(): void
    {
        $this->loginAs('ROLE_EDITOR');

        $this->client->request('GET', '/admin/parametres');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/admin');
        self::assertSelectorTextNotContains('body', 'Apparence');
    }

    public function testAccreditationDecisionIsSentOnce(): void
    {
        $this->loginAs('ROLE_EDITOR');
        $request = (new AccreditationRequest())->setFullName('Journaliste Test')->setMediaOutlet('Radio Test')
            ->setEmail('journaliste@example.invalid')->setPhone('0100000000')->setEventName('Briefing de test');
        $this->em->persist($request);
        $this->em->flush();
        $this->track($request);
        $url = '/admin/accreditations/'.$request->getId().'/edit';

        $form = $this->client->request('GET', $url)->selectButton('Enregistrer')->form();
        $form['resource[status]'] = 'approved';
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/accreditations');
        self::assertEmailCount(1);
        $email = self::getMailerMessage();
        self::assertEmailAddressContains($email, 'To', 'journaliste@example.invalid');
        self::assertEmailTextBodyContains($email, 'a été acceptée');

        // The test transport throws messages away: the editor must be told.
        $this->client->followRedirect();
        self::assertSelectorTextContains('main', 'Prévenez le demandeur vous-même');

        $form = $this->client->request('GET', $url)->selectButton('Enregistrer')->form();
        $this->client->submit($form);
        self::assertEmailCount(0);
    }
}
