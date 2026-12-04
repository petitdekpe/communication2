<?php

namespace App\Tests\Admin;

use App\Admin\ResourceRegistry;
use App\Entity\Article;
use App\Entity\Event;
use App\Entity\Page;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Functional tests of the custom administration (needs the *_test database schema).
 */
final class AdminPanelTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    /** @var list<object> */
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
        foreach ($this->files as $file) {
            @unlink($file);
        }
        $this->em->clear();
        foreach (array_reverse($this->created) as $entity) {
            $managed = $this->em->find($entity::class, $entity->getId());
            if ($managed) {
                $this->em->remove($managed);
            }
        }
        $this->em->flush();
        parent::tearDown();
    }

    private function loginAs(string $role): void
    {
        $user = (new User())
            ->setEmail(uniqid('test-', true).'@example.invalid')
            ->setFullName('Testeur Admin')
            ->setRoles([$role])
            ->setPassword('x');
        $this->em->persist($user);
        $this->em->flush();
        $this->created[] = $user;
        $this->client->loginUser($user);
    }

    public function testAnonymousIsSentToTheLoginPage(): void
    {
        $this->client->request('GET', '/admin');
        self::assertResponseRedirects('/connexion');

        $this->client->request('GET', '/admin/articles');
        self::assertResponseRedirects('/connexion');

        $this->client->request('GET', '/connexion');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('form input[name=_username]');
        self::assertSelectorExists('form input[name=_csrf_token]');
    }

    public function testDashboardAndEverySectionRender(): void
    {
        $this->loginAs('ROLE_ADMIN');

        $this->client->request('GET', '/admin');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Tableau de bord');

        $registry = static::getContainer()->get(ResourceRegistry::class);
        foreach ($registry->all() as $key => $definition) {
            $this->client->request('GET', '/admin/'.$key);
            if ($definition->singleton) {
                self::assertResponseRedirects(message: $key);
                $this->client->followRedirect();
                self::assertResponseIsSuccessful($key.' (edit)');
                continue;
            }
            self::assertResponseIsSuccessful('list '.$key);

            if ($definition->canCreate) {
                $this->client->request('GET', '/admin/'.$key.'/new');
                self::assertResponseIsSuccessful('new '.$key);
                self::assertSelectorExists('form.adm-form', 'new form '.$key);
            }
        }
    }

    /**
     * AssetMapper loads CSS imported from JavaScript through data: scripts and the importmap is inline:
     * the policy must allow both, otherwise the page loses its styles and scripts.
     */
    public function testContentSecurityPolicyAllowsWhatThePagesLoad(): void
    {
        $this->loginAs('ROLE_ADMIN');

        foreach (['/admin', '/connexion', '/'] as $path) {
            $this->client->request('GET', $path);
            $csp = (string) $this->client->getResponse()->headers->get('Content-Security-Policy');
            self::assertNotSame('', $csp, $path);
            preg_match('/script-src [^;]*/', $csp, $scriptSrc);
            $html = (string) $this->client->getResponse()->getContent();

            if (str_contains($html, 'type="importmap"')) {
                self::assertStringContainsString("'unsafe-inline'", $scriptSrc[0], $path);
            }
            if (str_contains($html, 'data:application/javascript')) {
                self::assertStringContainsString('data:', $scriptSrc[0], $path);
            }
        }

        $this->client->request('GET', '/admin');
        self::assertStringContainsString('"admin"', (string) $this->client->getResponse()->getContent());
    }

    public function testArticleLifecycle(): void
    {
        $this->loginAs('ROLE_EDITOR');

        $crawler = $this->client->request('GET', '/admin/articles/new');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form['resource[title]'] = 'Article de test admin';
        $form['resource[content]'] = '<div>Contenu <strong>de test</strong></div>';
        $form['resource[category]'] = 'Communiqué';
        $form['resource[isPublished]']->tick();
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/articles');

        $article = $this->em->getRepository(Article::class)->findOneBy(['title' => 'Article de test admin']);
        self::assertNotNull($article);
        $this->created[] = $article;
        self::assertSame('article-de-test-admin', $article->getSlug());
        self::assertSame('Communiqué', $article->getCategory());
        self::assertTrue($article->isPublished());

        // List + search + filter views.
        $this->client->request('GET', '/admin/articles?q=Article+de+test');
        self::assertSelectorTextContains('.adm-table', 'Article de test admin');
        $this->client->request('GET', '/admin/articles?vue=Brouillons');
        self::assertSelectorTextNotContains('main', 'Article de test admin');

        // Switch from the list.
        $crawler = $this->client->request('GET', '/admin/articles?q=Article+de+test');
        $toggle = $crawler->filter('form[action$="/toggle/isPublished"]')->first()->form();
        $this->client->submit($toggle);
        $this->em->clear();
        self::assertFalse($this->em->find(Article::class, $article->getId())->isPublished());

        // Edit.
        $crawler = $this->client->request('GET', '/admin/articles/'.$article->getId().'/edit');
        self::assertResponseIsSuccessful();
        $form = $crawler->selectButton('Enregistrer')->form();
        $form['resource[title]'] = 'Article de test modifié';
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/articles');
        $this->em->clear();
        self::assertSame('Article de test modifié', $this->em->find(Article::class, $article->getId())->getTitle());

        // Delete (CSRF protected).
        $this->client->request('POST', '/admin/articles/'.$article->getId().'/delete', ['_token' => 'wrong']);
        self::assertResponseStatusCodeSame(403);
        $crawler = $this->client->request('GET', '/admin/articles?q=Article+de+test');
        $token = $crawler->filter('[data-confirm-delete]')->first()->attr('data-token');
        $this->client->request('POST', '/admin/articles/'.$article->getId().'/delete', ['_token' => $token]);
        self::assertResponseRedirects('/admin/articles');
        $this->em->clear();
        self::assertNull($this->em->find(Article::class, $article->getId()));
    }

    public function testValidationErrorsKeepTheForm(): void
    {
        $this->loginAs('ROLE_EDITOR');

        $crawler = $this->client->request('GET', '/admin/articles/new');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form['resource[title]'] = '';
        $this->client->submit($form);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.adm-errors');
    }

    public function testImageUploadIsStoredAndDangerousFilesAreRefused(): void
    {
        $this->loginAs('ROLE_EDITOR');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        $dir = sys_get_temp_dir();

        // A real image is accepted and stored under a random name.
        file_put_contents($dir.'/photo-test.png', $png);
        $crawler = $this->client->request('GET', '/admin/articles/new');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form['resource[title]'] = 'Article avec image';
        $form['resource[image]']->upload($dir.'/photo-test.png');
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/articles');

        $article = $this->em->getRepository(Article::class)->findOneBy(['title' => 'Article avec image']);
        self::assertNotNull($article);
        $this->created[] = $article;
        self::assertMatchesRegularExpression('/^photo-test-[0-9a-f]{12}\.png$/', (string) $article->getImage());
        $stored = static::getContainer()->getParameter('kernel.project_dir').'/public/uploads/articles/'.$article->getImage();
        $this->files[] = $stored;
        self::assertFileExists($stored);

        // A PHP script is refused, even renamed with an image extension.
        file_put_contents($dir.'/shell.php', '<?php echo "pwned";');
        $crawler = $this->client->request('GET', '/admin/articles/new');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form['resource[title]'] = 'Article piégé';
        $form['resource[image]']->upload($dir.'/shell.php');
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->em->getRepository(Article::class)->findOneBy(['title' => 'Article piégé']));

        file_put_contents($dir.'/shell.jpg', '<?php echo "pwned";');
        $crawler = $this->client->request('GET', '/admin/articles/new');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form['resource[title]'] = 'Article piégé 2';
        $form['resource[image]']->upload($dir.'/shell.jpg');
        $this->client->submit($form);
        self::assertResponseStatusCodeSame(422);
        self::assertNull($this->em->getRepository(Article::class)->findOneBy(['title' => 'Article piégé 2']));

        foreach (['photo-test.png', 'shell.php', 'shell.jpg'] as $name) {
            @unlink($dir.'/'.$name);
        }
    }

    public function testPageWithEmbeddedBoxes(): void
    {
        $this->loginAs('ROLE_EDITOR');

        $crawler = $this->client->request('GET', '/admin/pages/new');
        $form = $crawler->selectButton('Enregistrer')->form();
        $values = $form->getPhpValues();
        $values['resource']['title'] = 'Page de test';
        $values['resource']['slug'] = 'page-de-test-admin';
        $values['resource']['blocks'] = [
            0 => ['title' => 'Premier encadré', 'color' => 'accent', 'position' => 1, 'content' => '<div>Texte</div>'],
            1 => ['title' => 'Second encadré', 'color' => 'primary', 'position' => 2, 'content' => ''],
        ];
        $this->client->request('POST', '/admin/pages/new', $values);
        self::assertResponseRedirects('/admin/pages');

        $page = $this->em->getRepository(Page::class)->findOneBy(['slug' => 'page-de-test-admin']);
        self::assertNotNull($page);
        $this->created[] = $page;
        self::assertCount(2, $page->getBlocks());
    }

    public function testEventDatesAndEditorCannotManageUsers(): void
    {
        $this->loginAs('ROLE_EDITOR');

        $crawler = $this->client->request('GET', '/admin/agenda/new');
        $form = $crawler->selectButton('Enregistrer')->form();
        $form['resource[title]'] = 'Réunion de test';
        $form['resource[startAt]'] = '2030-05-04T09:30';
        $form['resource[location]'] = 'Cotonou';
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/agenda');

        $event = $this->em->getRepository(Event::class)->findOneBy(['title' => 'Réunion de test']);
        self::assertNotNull($event);
        $this->created[] = $event;
        self::assertSame('2030-05-04 09:30', $event->getStartAt()->format('Y-m-d H:i'));

        $this->client->request('GET', '/admin/utilisateurs');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/admin/inconnu');
        self::assertResponseStatusCodeSame(404);
    }

    public function testNewUserPasswordIsHashed(): void
    {
        $this->loginAs('ROLE_ADMIN');

        $crawler = $this->client->request('GET', '/admin/utilisateurs/new');
        $form = $crawler->selectButton('Enregistrer')->form();
        $email = uniqid('nouveau-', true).'@example.invalid';
        $form['resource[fullName]'] = 'Nouvel Éditeur';
        $form['resource[email]'] = $email;
        $form['resource[roles]'][0]->tick();
        $form['resource[plainPassword][first]'] = 'un-mot-de-passe-solide';
        $form['resource[plainPassword][second]'] = 'un-mot-de-passe-solide';
        $this->client->submit($form);
        self::assertResponseRedirects('/admin/utilisateurs');

        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
        self::assertNotNull($user);
        $this->created[] = $user;
        self::assertNotSame('un-mot-de-passe-solide', $user->getPassword());
        self::assertStringStartsWith('$', (string) $user->getPassword());
    }
}
