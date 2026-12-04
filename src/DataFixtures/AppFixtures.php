<?php

namespace App\DataFixtures;

use App\Content\DefaultPages;
use App\Entity\Article;
use App\Entity\Document;
use App\Entity\Event;
use App\Entity\KeyFigure;
use App\Entity\MediaItem;
use App\Entity\MediaSector;
use App\Entity\Mission;
use App\Entity\Page;
use App\Entity\PageBlock;
use App\Entity\NumberedItem;
use App\Entity\Project;
use App\Entity\SiteSettings;
use App\Entity\Structure;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Demo content taken from the reference mock-up of the ministry portal.
 */
class AppFixtures extends Fixture
{
    public const ADMIN_EMAIL = 'admin@communication.gouv.bj';

    private Filesystem $filesystem;

    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
        $this->filesystem = new Filesystem();
    }

    public function load(ObjectManager $manager): void
    {
        $admin = (new User())
            ->setEmail(self::ADMIN_EMAIL)
            ->setFullName('Administrateur')
            ->setRoles(['ROLE_ADMIN']);
        // Aucun mot de passe par défaut dans le dépôt : soit FIXTURES_ADMIN_PASSWORD (10 caractères min.),
        // soit un mot de passe aléatoire inconnu, à remplacer avec « php bin/console app:create-user ».
        $password = (string) ($_SERVER['FIXTURES_ADMIN_PASSWORD'] ?? $_ENV['FIXTURES_ADMIN_PASSWORD'] ?? '');
        if (mb_strlen($password) < 10) {
            $password = bin2hex(random_bytes(24));
        }
        $admin->setPassword($this->passwordHasher->hashPassword($admin, $password));
        $manager->persist($admin);

        $manager->persist(new SiteSettings());

        $documents = $this->loadDocuments($manager);
        $this->loadArticles($manager, $documents);
        $this->loadEvents($manager);
        $this->loadInstitution($manager);
        $this->loadMedia($manager);
        $this->loadPages($manager);

        $manager->flush();
    }

    /** @return array<string, Document> */
    private function loadDocuments(ObjectManager $manager): array
    {
        $rows = [
            ['code', 'Code du Numérique (Révisé)', 'Loi', '2026-01-12', 'Texte consolidé du Code du numérique intégrant les dispositions relatives aux médias en ligne.'],
            ['rapport-medias', 'Rapport Annuel sur les Médias', 'Rapport', '2025-12-10', 'État des lieux du paysage médiatique béninois pour l\'année écoulée.'],
            ['strategie-inclusion', "Stratégie Nationale d'Inclusion Numérique des Médias", 'Stratégie', '2025-11-18', null],
            ['loi-info', "Loi portant code de l'information et de la communication", 'Loi', '2026-01-15', null],
            ['rapport-activite', "Rapport d'activité annuel 2025 du Ministère", 'Rapport', '2026-03-05', null],
            ['decret-tnt', "Décret fixant les conditions d'exploitation de la TNT", 'Décret', '2026-09-22', null],
            ['carte-presse', 'Formulaire officiel de demande de carte de presse', 'Formulaire', '2026-02-01', null],
            ['arrete-conseil', 'Arrêté portant nomination des membres du conseil de régulation', 'Arrêté', '2026-08-10', null],
            ['dp-fonds', 'Dossier de presse - Lancement du fonds numérique', 'Dossier de presse', '2026-10-20', null],
            ['tdr-fonds', "Termes de référence et conditions d'éligibilité", 'Formulaire', '2026-10-20', null],
            ['dp-sommet', "Dossier de presse - Sommet National de l'Audiovisuel 2026", 'Dossier de presse', '2026-10-15', null],
        ];

        $documents = [];
        foreach ($rows as [$key, $title, $type, $date, $description]) {
            $filename = $key.'.pdf';
            $path = $this->projectDir.'/public/uploads/documents/'.$filename;
            $this->filesystem->dumpFile($path, $this->makePdf($title, $type, $date));

            $document = (new Document())
                ->setTitle($title)
                ->setType($type)
                ->setDescription($description)
                ->setPublishedAt(new \DateTimeImmutable($date))
                ->setFile($filename)
                ->setFileSize(filesize($path));
            $manager->persist($document);
            $documents[$key] = $document;
        }

        return $documents;
    }

    /** @param array<string, Document> $documents */
    private function loadArticles(ObjectManager $manager, array $documents): void
    {
        $fundContent = <<<'HTML'
            <p>Dans le cadre du Programme d'Action du Gouvernement (PAG 2026-2030), le Ministère de la Communication, chargé des Médias, réaffirme son engagement pour l'émergence d'une presse professionnelle, viable et adaptée aux défis de l'ère numérique.</p>
            <h2>Un soutien direct à la transition technologique</h2>
            <p>Ce nouveau mécanisme d'accompagnement financier vise spécifiquement à soutenir les projets d'investissement matériel (serveurs, équipements de production vidéo, studios podcasts) et le développement de plateformes web innovantes par les organes de presse.</p>
            <p>« La viabilité économique de nos médias passe inévitablement par une maîtrise de l'espace numérique. Ce fonds n'est pas une subvention de fonctionnement, mais un véritable levier d'investissement pour structurer les entreprises de presse », a souligné le ministère.</p>
            <h2>Conditions d'éligibilité</h2>
            <p>L'appel à projets sera ouvert du <strong>1er novembre au 15 décembre 2026</strong>. Sont éligibles :</p>
            <ul>
                <li>Les entreprises de presse écrite justifiant d'une existence légale de plus de 3 ans.</li>
                <li>Les radiodiffusions et télévisions privées à jour vis-à-vis de la HAAC.</li>
                <li>Les médias exclusivement en ligne disposant d'une carte d'identité professionnelle reconnue.</li>
            </ul>
            <p>Les dossiers seront évalués par un comité paritaire incluant des représentants du ministère, de la Haute Autorité de l'Audiovisuel et de la Communication (HAAC), et des associations professionnelles.</p>
            HTML;

        $generic = static fn (string $lead) => '<p>'.$lead.'</p><h2>Les principales mesures</h2><p>Le ministère a présenté les grandes orientations retenues, élaborées en concertation avec les acteurs du secteur, les organisations professionnelles et les partenaires techniques.</p><ul><li>Un calendrier de mise en œuvre progressif sur l\'ensemble du territoire.</li><li>Un dispositif de suivi associant les professionnels des médias.</li><li>Une communication régulière sur l\'état d\'avancement.</li></ul><p>Les documents de référence sont disponibles dans la rubrique Textes et documents du portail.</p>';

        $rows = [
            ["Lancement de la stratégie d'inclusion numérique", 'Dossier', '-3 days', 'press-briefing.jpg', "Le Gouvernement dévoile sa feuille de route pour réduire la fracture numérique et garantir à tous les citoyens l'accès à une information fiable.", true, ['strategie-inclusion']],
            ['Transformation numérique des médias : Lancement du nouveau fonds d\'appui', 'Communiqué', '-2 days', 'meeting-digital.jpg', "Le Gouvernement annonce la mise en place d'un fonds doté de 2 milliards de FCFA pour accompagner la modernisation des entreprises de presse béninoises et la formation des journalistes aux nouveaux formats numériques.", false, ['dp-fonds', 'tdr-fonds'], $fundContent, 'Conférence de presse de présentation du fonds d\'appui, Cotonou. Crédit : DirCom/MCM'],
            ['Décision de la HAAC relative aux médias numériques : Le Ministère accompagne la transition', 'Communiqué', '-2 hours', 'interview.jpg', 'Le ministère salue la décision de la Haute Autorité et annonce un dispositif d\'accompagnement des promoteurs de médias en ligne.', false, []],
            ['Lancement du programme de formation des journalistes territoriaux', 'Communiqué', 'yesterday 15:00', 'ceremony.jpg', 'Plus de 200 correspondants régionaux bénéficieront de modules de formation aux techniques du reportage et à la vérification des faits.', false, []],
            ['Compte rendu du Conseil des Ministres du 15 Octobre 2026', 'Compte rendu', '2026-10-15 18:00', 'visit.jpg', 'Retrouvez les principales décisions du Conseil des ministres concernant le secteur de la communication et des médias.', false, []],
            ['Mise à jour du cadre réglementaire pour les télévisions privées', 'Communiqué', '2026-10-08 10:00', 'institutional-meeting.jpg', "Le conseil des ministres a adopté le nouveau décret fixant les conditions d'exploitation des services de radiodiffusion télévisuelle.", false, ['decret-tnt']],
            ["Le fonds d'appui au développement des médias dévoile ses lauréats 2026", 'Dossier', '2026-10-05 10:00', 'digital-creators.jpg', 'Plus de 40 projets éditoriaux et structurels bénéficieront d\'un accompagnement renforcé cette année.', false, []],
            ["Campagne nationale d'éducation aux médias et à l'information", 'Annonce', '2026-10-02 10:00', 'audiovisual-production.jpg', "Lancement des ateliers de sensibilisation dans les collèges et lycées en partenariat avec le Ministère de l'Éducation.", false, []],
            ['Sommet National de l\'Audiovisuel 2026 : les inscriptions sont ouvertes', 'Annonce', '2026-09-28 09:00', 'press-conference.jpg', 'Professionnels, producteurs et diffuseurs sont invités à prendre part à la grande rencontre annuelle du secteur audiovisuel.', false, ['dp-sommet']],
            ['Remise d\'équipements à l\'Agence Bénin Presse', 'Actualité', '2026-09-20 11:00', 'studio-mic.jpg', 'Le ministère a procédé à la remise de matériel de reportage et de production pour renforcer les capacités de l\'agence de presse nationale.', false, []],
        ];

        foreach ($rows as $row) {
            [$title, $category, $date, $image, $excerpt, $featured, $docs] = $row;
            $article = (new Article())
                ->setTitle($title)
                ->setCategory($category)
                ->setPublishedAt(new \DateTimeImmutable($date))
                ->setImage($this->copyImage($image, 'articles'))
                ->setExcerpt($excerpt)
                ->setContent($row[7] ?? $generic($excerpt))
                ->setImageCaption($row[8] ?? null)
                ->setIsFeatured($featured);
            foreach ($docs as $key) {
                $article->addDocument($documents[$key]);
            }
            $manager->persist($article);
        }
    }

    private function loadEvents(ObjectManager $manager): void
    {
        $rows = [
            ['Briefing de presse hebdomadaire du Gouvernement', '+2 days 10:00', '+2 days 11:30', 'Palais de la Marina', 'Point de presse hebdomadaire du porte-parole du Gouvernement.'],
            ["Sommet National de l'Audiovisuel 2026", '+5 days 09:00', '+5 days 17:00', 'Palais des Congrès, Cotonou', 'Rencontre annuelle des acteurs de la radio, de la télévision et de la production audiovisuelle.'],
            ['Atelier de concertation sur la presse écrite', '+14 days 09:00', '+14 days 13:00', 'Cotonou, Bénin', 'Échanges avec les éditeurs sur la distribution et la viabilité économique de la presse papier.'],
            ['Lancement de la Semaine de l\'éducation aux médias', '+21 days 10:00', null, 'Porto-Novo', null],
            ['Briefing de presse hebdomadaire du Gouvernement', '-5 days 10:00', '-5 days 11:30', 'Palais de la Marina', null],
        ];

        foreach ($rows as [$title, $start, $end, $location, $description]) {
            $manager->persist((new Event())
                ->setTitle($title)
                ->setStartAt(new \DateTimeImmutable($start))
                ->setEndAt($end ? new \DateTimeImmutable($end) : null)
                ->setLocation($location)
                ->setDescription($description));
        }
    }

    private function loadInstitution(ObjectManager $manager): void
    {
        $missions = [
            ['radio', 'Paysage audiovisuel', "Régulation et développement de la TNT, de la radio et de la télévision sur l'ensemble du territoire."],
            ['laptop', 'Presse et Numérique', "Accompagnement de la presse écrite et de la transition numérique des médias béninois."],
            ['shield-check', 'Information certifiée', 'Lutte contre la désinformation et promotion d\'un journalisme de qualité et vérifié.'],
            ['landmark', "Communication de l'État", "Coordination de la prise de parole gouvernementale et valorisation de l'action publique."],
            ['users', 'Éducation aux médias', 'Formation des citoyens et protection des publics vulnérables face aux contenus médiatiques.'],
            ['scale', 'Cadre légal', "Élaboration des textes régissant le secteur de l'information et de la communication."],
        ];
        foreach ($missions as $i => [$icon, $title, $description]) {
            $manager->persist((new Mission())->setIcon($icon)->setTitle($title)->setDescription($description)->setPosition($i + 1));
        }

        $structures = [
            ['Office de Radiodiffusion et Télévision du Bénin', 'ORTB', "Service public de l'audiovisuel béninois opérant la télévision nationale et un réseau de radiodiffusion sur l'ensemble du territoire.", "Route de l'Aéroport, Cotonou", '+229 21 30 10 96', 'contact@ortb.bj', 'https://ortb.bj'],
            ['Agence Bénin Presse', 'ABP', "Agence de presse d'État chargée de collecter, traiter et diffuser l'information crédible et authentifiée sur tout le territoire national.", 'Quartier Haie-Vive, Cotonou', '+229 21 30 04 00', 'contact@abp.bj', 'https://abp.bj'],
            ["Office National d'Imprimerie et de Presse", 'ONIP', "Éditeur du quotidien national d'information « La Nation » et imprimeur officiel des documents et publications de l'État béninois.", 'Cotonou', '+229 21 30 02 02', 'contact@onip.bj', 'https://lanation.bj'],
        ];
        foreach ($structures as $i => [$name, $acronym, $description, $address, $phone, $email, $website]) {
            $manager->persist((new Structure())
                ->setName($name)->setAcronym($acronym)->setDescription($description)
                ->setAddress($address)->setPhone($phone)->setEmail($email)->setWebsite($website)
                ->setPosition($i + 1));
        }

        $sectors = [
            ['tv', 'Audiovisuel & Radiodiffusion', "Régulation et modernisation du paysage audiovisuel béninois, incluant le déploiement de la Télévision Numérique Terrestre (TNT) et l'appui aux radios de proximité.", 'audiovisual-production.jpg'],
            ['globe', 'Médias Numériques & Presse en ligne', "Accompagnement de la transition digitale, viabilité des modèles économiques des pure-players et encadrement de la presse en ligne.", 'digital-creators.jpg'],
            ['radio', 'Presse Écrite', "Soutien à la presse papier traditionnelle face aux défis de la distribution, de l'impression et de la fidélisation du lectorat.", 'newspaper.jpg'],
            ['shield-check', 'Éthique, Déontologie & Publicité', "Veille sur le respect de l'éthique journalistique, lutte contre la désinformation et régulation du marché publicitaire.", 'press-conference.jpg'],
        ];
        foreach ($sectors as $i => [$icon, $title, $description, $image]) {
            $manager->persist((new MediaSector())
                ->setIcon($icon)->setTitle($title)->setDescription($description)
                ->setImage($this->copyImage($image, 'sectors'))->setPosition($i + 1));
        }

        foreach (DefaultPages::PROJECTS as $i => $title) {
            $manager->persist((new Project())->setTitle($title)->setPosition($i + 1));
        }
        $manager->persist((new Page())
            ->setSlug('projets')
            ->setTitle(DefaultPages::PROJECTS_PAGE['title'])
            ->setIntro(DefaultPages::PROJECTS_PAGE['intro']));

        $figures = [
            ['128', 'Organes de presse certifiés', 'HAAC', 'Janvier 2026'],
            ['85%', 'Taux de couverture TNT', 'ARCEP', 'Décembre 2025'],
            ['450+', 'Journalistes accrédités', 'Ministère', 'Février 2026'],
            ['12', 'Projets de loi adoptés', 'Gouvernement', 'Bilan 2021-2026'],
        ];
        foreach ($figures as $i => [$value, $label, $source, $updated]) {
            $manager->persist((new KeyFigure())->setValue($value)->setLabel($label)->setSource($source)->setUpdatedLabel($updated)->setPosition($i + 1));
        }
    }

    private function loadMedia(ObjectManager $manager): void
    {
        $rows = [
            ['video', 'Conférence de presse post-conseil des ministres', '-1 day', '45:20', 'press-conference.jpg'],
            ['photo', 'Visite des locaux de la HAAC', '-3 days', '12 photos', 'visit.jpg'],
            ['audio', 'Podcast : Les enjeux de la TNT au Bénin', '-6 days', '22:15', 'studio-mic.jpg'],
            ['photo', "Remise d'équipements à l'Agence Bénin Presse", '-9 days', '8 photos', 'digital-creators.jpg'],
            ['video', "Cérémonie d'ouverture du Sommet de l'Audiovisuel", '-14 days', '1:12:00', 'ceremony.jpg'],
            ['audio', 'Interview de la Ministre sur ORTB', '-19 days', '15:30', 'interview.jpg'],
        ];
        foreach ($rows as [$type, $title, $date, $meta, $image]) {
            $manager->persist((new MediaItem())
                ->setType($type)->setTitle($title)->setPublishedAt(new \DateTimeImmutable($date))
                ->setMeta($meta)->setThumbnail($this->copyImage($image, 'media')));
        }
    }

    private function loadPages(ObjectManager $manager): void
    {
        $presentation = (new Page())
            ->setSlug('ministere')
            ->setTitle('Le Ministère')
            ->setContent(DefaultPages::PRESENTATION['content'])
            ->setMetaDescription("Découvrez les missions, les attributions et l'organisation du Ministère de la Communication de la République du Bénin.");

        foreach (DefaultPages::PRESENTATION['blocks'] as $i => $block) {
            $presentation->addBlock((new PageBlock())
                ->setTitle($block['title'])
                ->setContent($block['content'])
                ->setColor($block['color'])
                ->setPosition($i + 1));
        }
        $manager->persist($presentation);

        $lists = [
            NumberedItem::LIST_PRIORITIES => DefaultPages::PRIORITIES,
            NumberedItem::LIST_ACTIONS => DefaultPages::ACTIONS,
            NumberedItem::LIST_DOMAINS => DefaultPages::DOMAINS,
        ];
        foreach ($lists as $listKey => $items) {
            foreach ($items as $i => [$title, $description]) {
                $manager->persist((new NumberedItem())
                    ->setListKey($listKey)
                    ->setTitle($title)
                    ->setDescription($description)
                    ->setPosition($i + 1));
            }
        }

        foreach (DefaultPages::ACTION_PAGES as $slug => $page) {
            $manager->persist((new Page())
                ->setSlug($slug)
                ->setTitle($page['title'])
                ->setKicker($page['kicker'])
                ->setIntro($page['intro']));
        }

        $manager->persist((new Page())
            ->setSlug('ministre')
            ->setTitle(DefaultPages::MINISTER_MESSAGE['title'])
            ->setContent(DefaultPages::MINISTER_MESSAGE['content'])
            ->setQuote("Notre responsabilité est de bâtir un espace médiatique fort, indépendant et économiquement viable, capable de porter la voix du Bénin et d'éclairer le jugement de nos concitoyens en toute transparence."));

        foreach (DefaultPages::PAGES as $slug => $page) {
            $manager->persist((new Page())
                ->setSlug($slug)
                ->setTitle($page['title'])
                ->setIntro($page['intro'])
                ->setContent($page['content']));
        }

        $manager->persist((new Page())
            ->setSlug('mentions-legales')
            ->setTitle('Mentions légales')
            ->setContent('<h2>Éditeur du site</h2><p>Ministère de la Communication, chargé des Médias – République du Bénin, Avenue Jean-Paul II, Cotonou.</p><h2>Directeur de la publication</h2><p>Le Secrétaire général du ministère.</p><h2>Propriété intellectuelle</h2><p>Les contenus publiés sur ce portail sont réutilisables sous réserve de mentionner la source. Les photographies restent la propriété de leurs auteurs.</p>'));

        $manager->persist((new Page())
            ->setSlug('donnees-personnelles')
            ->setTitle('Données personnelles')
            ->setContent('<p>Les données collectées via les formulaires du portail (contact, accréditation, lettre d\'information) sont utilisées exclusivement pour le traitement de vos demandes, conformément au Code du numérique de la République du Bénin.</p><h2>Vos droits</h2><p>Vous disposez d\'un droit d\'accès, de rectification et de suppression de vos données. Pour l\'exercer, utilisez le formulaire de contact.</p>'));

        $manager->persist((new Page())
            ->setSlug('accessibilite')
            ->setTitle('Accessibilité')
            ->setContent('<p>Le ministère s\'engage à rendre son portail accessible à tous, conformément aux standards internationaux (WCAG 2.1, niveau AA).</p><h2>Mesures mises en œuvre</h2><ul><li>Navigation complète au clavier et lien d\'évitement vers le contenu principal.</li><li>Contrastes de couleurs vérifiés et textes redimensionnables.</li><li>Animations réduites lorsque le système le demande.</li></ul><h2>Signaler un problème</h2><p>Si vous rencontrez une difficulté d\'accès, contactez-nous via le formulaire de contact.</p>'));
    }

    private function copyImage(string $filename, string $folder): string
    {
        $this->filesystem->copy(__DIR__.'/images/'.$filename, $this->projectDir.'/public/uploads/'.$folder.'/'.$filename);

        return $filename;
    }

    /**
     * Minimal one-page PDF so that the demo documents can be downloaded.
     */
    private function makePdf(string $title, string $type, string $date): string
    {
        $escape = static fn (string $text) => str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) iconv('UTF-8', 'Windows-1252//TRANSLIT', $text));
        $lines = [
            ['F2', 11, 760, 'REPUBLIQUE DU BENIN - Ministere de la Communication'],
            ['F1', 10, 740, $type.' - '.(new \DateTimeImmutable($date))->format('d/m/Y')],
            ['F2', 16, 690, $title],
            ['F1', 11, 650, 'Document de demonstration genere pour le portail institutionnel.'],
        ];
        $stream = '';
        foreach ($lines as [$font, $size, $y, $text]) {
            $stream .= \sprintf("BT /%s %d Tf 60 %d Td (%s) Tj ET\n", $font, $size, $y, $escape($text));
        }

        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            "<< /Length ".\strlen($stream)." >>\nstream\n".$stream."endstream",
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = \strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = \strlen($pdf);
        $pdf .= "xref\n0 ".(\count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= \sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf."trailer\n<< /Size ".(\count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF\n";
    }
}
