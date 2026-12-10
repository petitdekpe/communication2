<?php

namespace App\Admin;

use App\Admin\Definition\Field;
use App\Admin\Definition\ResourceDefinition;
use App\Entity\AccreditationRequest;
use App\Entity\Article;
use App\Entity\ContactMessage;
use App\Entity\Document;
use App\Entity\Event;
use App\Entity\KeyFigure;
use App\Entity\MediaItem;
use App\Entity\MediaSector;
use App\Entity\Mission;
use App\Entity\NewsletterSubscriber;
use App\Entity\NumberedItem;
use App\Entity\Page;
use App\Entity\PageBlock;
use App\Entity\Project;
use App\Entity\SiteSettings;
use App\Entity\Structure;
use App\Entity\User;
use App\Service\AccreditationNotifier;
use App\Service\SiteSettingsProvider;
use App\Twig\Icons;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Every section of the administration, described once. The generic ResourceController,
 * the menu and the dashboard are all driven by these definitions.
 */
final class ResourceRegistry
{
    /** Order of the groups in the menu. */
    public const GROUPS = ['Contenu', 'Institution', 'Relations publiques', 'Configuration'];

    /** @var array<string, ResourceDefinition>|null */
    private ?array $resources = null;

    public function __construct(
        private readonly UrlGeneratorInterface $urls,
        private readonly SiteSettingsProvider $settingsProvider,
        private readonly EntityManagerInterface $entityManager,
        private readonly Security $security,
        private readonly AccreditationNotifier $accreditationNotifier,
    ) {
    }

    /** @return array<string, ResourceDefinition> */
    public function all(): array
    {
        return $this->resources ??= $this->build();
    }

    public function get(string $key): ?ResourceDefinition
    {
        return $this->all()[$key] ?? null;
    }

    private function count(string $class, array $criteria): int
    {
        return $this->entityManager->getRepository($class)->count($criteria);
    }

    /** @return array<string, ResourceDefinition> */
    private function build(): array
    {
        $icons = array_keys(Icons::PATHS);
        $published = ['isPublished' => true];
        $draft = ['isPublished' => false];
        $today = static fn (QueryBuilder $qb) => $qb->andWhere('e.startAt >= :today')->setParameter('today', new \DateTimeImmutable('today'));
        $past = static fn (QueryBuilder $qb) => $qb->andWhere('e.startAt < :today')->setParameter('today', new \DateTimeImmutable('today'));

        $definitions = [
            // ---------------------------------------------------------------- Contenu
            ResourceDefinition::create('articles', Article::class, 'actualité', 'Actualités')
                ->icon('newspaper')->group('Contenu')
                ->title('Actualités et communiqués')
                ->sort(['publishedAt' => 'DESC'])
                ->search(['title', 'excerpt', 'content'])
                ->wizard()
                ->views(['Tous' => null, 'Publiés' => $published, 'Brouillons' => $draft, 'À la une' => ['isFeatured' => true]])
                ->publicUrl(fn (Article $a) => $this->urls->generate('app_news_show', ['slug' => $a->getSlug()]))
                ->fields(
                    Field::text('title', 'Titre')->required()->step('Contenu'),
                    Field::slug('slug', 'Adresse (slug)')->help('Laissé vide : généré automatiquement à partir du titre.')->step('Contenu'),
                    Field::textarea('excerpt', 'Chapô')->help('Résumé affiché dans les listes et en introduction.')->step('Contenu'),
                    Field::richtext('content', 'Texte')->step('Contenu'),
                    Field::choice('category', 'Catégorie', Article::CATEGORIES)->required()->filter()->step('Informations')->span(6)
                        ->badges(['Communiqué' => 'danger', 'Dossier' => 'info', 'Annonce' => 'warning']),
                    Field::datetime('publishedAt', 'Date de publication')->required()->step('Informations')->span(6),
                    Field::boolean('isPublished', 'Publié')->toggle()->step('Informations')->span(6),
                    Field::boolean('isFeatured', 'À la une')->toggle()->help("Affiché en grand sur la page d'accueil.")->step('Informations')->span(6),
                    Field::image('image', 'Image', 'articles')->step('Informations'),
                    Field::text('imageCaption', 'Légende / crédit')->step('Informations'),
                    Field::relation('documents', 'Documents à télécharger', Document::class)->multiple()
                        ->help('Fichiers proposés en téléchargement sous l\'article.')->step('Informations'),
                )
                ->columns('image', 'title', 'category', 'isFeatured', 'isPublished', 'publishedAt'),

            ResourceDefinition::create('documents', Document::class, 'document', 'Textes et documents')
                ->icon('files')->group('Contenu')
                ->sort(['publishedAt' => 'DESC'])
                ->search(['title', 'description', 'type'])
                ->views(['Tous' => null, 'Publiés' => $published, 'Brouillons' => $draft])
                ->publicUrl(fn (Document $d) => $d->getFile() ? $this->urls->generate('admin_document_file', ['name' => $d->getFile()]) : null)
                ->fields(
                    Field::text('title', 'Titre')->required(),
                    Field::choice('type', 'Type', Document::TYPES)->required()->filter()->span(6),
                    Field::date('publishedAt', 'Date de publication')->required()->span(6),
                    Field::file('file', 'Fichier', 'documents', [
                        'application/pdf',
                        'application/msword',
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                        'application/vnd.ms-excel',
                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        'application/zip',
                    ], '40M')->sizeProperty('fileSize')->help('PDF de préférence (Word, Excel ou ZIP acceptés), 40 Mo maximum.'),
                    Field::bytes('fileSize', 'Taille'),
                    Field::textarea('description', 'Description'),
                    Field::boolean('isPublished', 'Publié')->toggle(),
                )
                ->columns('title', 'type', 'publishedAt', 'fileSize', 'isPublished'),

            ResourceDefinition::create('agenda', Event::class, 'événement', 'Agenda')
                ->icon('calendar-days')->group('Contenu')
                ->title('Agenda institutionnel')
                ->sort(['startAt' => 'DESC'])
                ->search(['title', 'location', 'description'])
                ->views(['Tous' => null, 'À venir' => $today, 'Passés' => $past, 'Brouillons' => $draft])
                ->fields(
                    Field::text('title', 'Intitulé')->required(),
                    Field::datetime('startAt', 'Début')->required()->span(6),
                    Field::datetime('endAt', 'Fin')->span(6),
                    Field::text('location', 'Lieu'),
                    Field::textarea('description', 'Description'),
                    Field::boolean('isPublished', 'Publié')->toggle(),
                )
                ->columns('title', 'startAt', 'location', 'isPublished'),

            ResourceDefinition::create('mediatheque', MediaItem::class, 'média', 'Médiathèque')
                ->icon('clapperboard')->group('Contenu')
                ->sort(['publishedAt' => 'DESC'])
                ->search(['title'])
                ->views(['Tous' => null, 'Vidéos' => ['type' => 'video'], 'Photos' => ['type' => 'photo'], 'Audio' => ['type' => 'audio']])
                ->fields(
                    Field::image('thumbnail', 'Vignette', 'media'),
                    Field::text('title', 'Titre')->required(),
                    Field::choice('type', 'Type', MediaItem::TYPES)->required()->filter()->span(6)
                        ->badges(['video' => 'danger', 'photo' => 'success', 'audio' => 'warning']),
                    Field::date('publishedAt', 'Date')->required()->span(6),
                    Field::text('meta', 'Durée / nombre')->help('Ex. : « 45:20 » pour une vidéo, « 12 photos » pour un album.'),
                    Field::url('url', 'Lien externe')->help('YouTube, Facebook, SoundCloud, album en ligne... Sans lien, la vignette est ouverte en grand.'),
                    Field::boolean('isPublished', 'Publié')->toggle(),
                )
                ->columns('thumbnail', 'title', 'type', 'meta', 'publishedAt', 'isPublished'),

            ResourceDefinition::create('projets', Project::class, 'projet', 'Programmes et projets')
                ->icon('kanban')->group('Contenu')
                ->help('La page Notre action → Programmes et projets affiche la liste numérotée des titres publiés, dans l\'ordre. Le titre et l\'introduction de la page se modifient dans Pages → projets.')
                ->sort(['position' => 'ASC', 'id' => 'ASC'])
                ->views(['Tous' => null, 'Publiés' => $published, 'Brouillons' => $draft])
                ->fields(
                    Field::integer('position', 'Ordre')->help('Le numéro affiché suit cet ordre.')->span(3),
                    Field::text('title', 'Titre')->required()->span(6),
                    Field::boolean('isPublished', 'Publié')->toggle()->span(3),
                    Field::slug('slug', 'Adresse (slug)')->section('Détails (facultatif)')
                        ->help('Si l\'un de ces champs est rempli, le titre devient cliquable dans la liste et ouvre une page dédiée au projet.'),
                    Field::textarea('description', 'Résumé'),
                    Field::richtext('content', 'Présentation détaillée'),
                    Field::text('impact', 'Impact attendu'),
                    Field::text('status', 'Statut')->help('Ex. : « En cours », « Lancé », « Achevé ».')->span(6),
                    Field::integer('progress', 'Avancement (%)')->span(6),
                    Field::image('image', 'Image', 'projects'),
                )
                ->columns('position', 'title', 'status', 'isPublished'),

            // ------------------------------------------------------------ Institution
            ResourceDefinition::create('pages', Page::class, 'page', 'Pages')
                ->icon('file-text')->group('Institution')
                ->title('Pages éditoriales')
                ->help('Rubrique « Le ministère » : « ministere » (Présentation), « ministre » (message de la Ministre ; le titre affiché est son nom, défini dans Apparence et couleurs → La ministre), « missions » et « organisation ». Rubrique « Notre action » : « actions » et « domaines-intervention » (les cartes se gèrent dans Institution → Nos actions / Domaines d\'intervention). Les autres pages sont accessibles à l\'adresse /page/slug.')
                ->sort(['title' => 'ASC'])
                ->search(['title', 'slug'])
                ->publicUrl(fn (Page $p) => match ($p->getSlug()) {
                    'ministere' => $this->urls->generate('app_ministry'),
                    'ministre' => $this->urls->generate('app_minister'),
                    'missions' => $this->urls->generate('app_missions'),
                    'organisation' => $this->urls->generate('app_organisation'),
                    'actions' => $this->urls->generate('app_actions'),
                    'domaines-intervention' => $this->urls->generate('app_domains'),
                    'projets' => $this->urls->generate('app_projects'),
                    default => $this->urls->generate('app_page', ['slug' => $p->getSlug()]),
                })
                ->fields(
                    Field::text('title', 'Titre')->required()->span(6),
                    Field::slug('slug', 'Adresse (slug)')->required()->span(6),
                    Field::text('kicker', 'Sous-titre')->help('Pages « actions » et « domaines-intervention » : titre de section affiché au-dessus des cartes (ex. « Agir sur le secteur, avec ses acteurs »).'),
                    Field::textarea('intro', 'Introduction'),
                    Field::richtext('content', 'Contenu'),
                    Field::textarea('quote', 'Citation')->help('Affichée en exergue en fin de page (facultatif).'),
                    Field::text('metaDescription', 'Description pour les moteurs de recherche'),
                    Field::collection('blocks', 'Encadrés', PageBlock::class, PageBlockType::class)
                        ->help('Blocs avec un filet de couleur affichés côte à côte après le contenu (ex. « Notre cap », « Comment fonctionne le Ministère ? »).')
                        ->section('Encadrés'),
                )
                ->columns('title', 'slug'),

            ResourceDefinition::create('missions', Mission::class, 'mission', 'Missions & attributions')
                ->icon('landmark')->group('Institution')
                ->help('Cartes affichées sur la page Le ministère → Missions et attributions et dans le bloc « Missions & Attributions » de la page d\'accueil. Le texte au-dessus des cartes se modifie dans Pages → missions.')
                ->sort(['position' => 'ASC'])
                ->fields(
                    Field::integer('position', 'Ordre')->span(3),
                    Field::icon('icon', 'Icône', $icons)->span(9),
                    Field::text('title', 'Titre')->required(),
                    Field::richtext('description', 'Description')->help('Listes à puces ou numérotées, gras, italique et liens sont conservés à l\'affichage.'),
                )
                ->columns('position', 'title'),

            $this->numbered('priorites', NumberedItem::LIST_PRIORITIES, 'priorité', 'Priorités', 'list-ordered',
                'Affichées et numérotées dans cet ordre sur la page Le ministère → Présentation (« Les priorités qui orientent notre action »).'),
            $this->numbered('actions', NumberedItem::LIST_ACTIONS, 'action', 'Nos actions', 'activity',
                'Cartes numérotées de la page Notre action → Nos actions. Le titre et le texte d\'introduction de la page se modifient dans Pages → actions.'),
            $this->numbered('domaines', NumberedItem::LIST_DOMAINS, "domaine d'intervention", "Domaines d'intervention", 'shapes',
                'Cartes numérotées de la page Notre action → Domaines d\'intervention. Le titre et le sous-titre de la page se modifient dans Pages → domaines-intervention.'),

            ResourceDefinition::create('structures', Structure::class, 'structure', 'Structures sous tutelle')
                ->icon('building')->group('Institution')
                ->sort(['position' => 'ASC'])
                ->search(['name', 'acronym'])
                ->fields(
                    Field::integer('position', 'Ordre')->span(3),
                    Field::text('acronym', 'Sigle')->span(3),
                    Field::text('name', 'Nom')->required()->span(6),
                    Field::image('logo', 'Logo', 'structures')
                        ->help('PNG à fond transparent de préférence (JPG ou WebP acceptés), 8 Mo maximum. Sans logo, le sigle est affiché.'),
                    Field::textarea('description', 'Présentation'),
                    Field::text('address', 'Adresse'),
                    Field::tel('phone', 'Téléphone')->span(4),
                    Field::email('email', 'E-mail')->span(4),
                    Field::url('website', 'Site web')->span(4),
                )
                ->columns('logo', 'acronym', 'name', 'phone', 'email'),

            ResourceDefinition::create('secteur-medias', MediaSector::class, 'pilier', 'Secteur des médias')
                ->icon('radio-tower')->group('Institution')
                ->sort(['position' => 'ASC'])
                ->fields(
                    Field::integer('position', 'Ordre')->span(3),
                    Field::icon('icon', 'Icône', $icons)->span(9),
                    Field::image('image', 'Image', 'sectors'),
                    Field::text('title', 'Titre')->required(),
                    Field::textarea('description', 'Description'),
                )
                ->columns('image', 'position', 'title'),

            ResourceDefinition::create('chiffres-cles', KeyFigure::class, 'chiffre clé', 'Chiffres clés')
                ->icon('chart-column')->group('Institution')
                ->help("Les 4 premiers chiffres (par ordre) sont affichés sur la page d'accueil.")
                ->sort(['position' => 'ASC'])
                ->fields(
                    Field::integer('position', 'Ordre')->span(3),
                    Field::text('value', 'Valeur')->required()->help('Ex. : « 128 », « 85% », « 450+ ».')->span(9),
                    Field::text('label', 'Libellé')->required(),
                    Field::text('source', 'Source')->span(6),
                    Field::text('updatedLabel', 'Mise à jour')->help('Ex. : « Janvier 2026 ».')->span(6),
                )
                ->columns('position', 'value', 'label', 'updatedLabel'),

            // -------------------------------------------------- Relations publiques
            ResourceDefinition::create('messages', ContactMessage::class, 'message', 'Messages reçus')
                ->icon('inbox')->group('Relations publiques')
                ->sort(['isHandled' => 'ASC', 'createdAt' => 'DESC'])
                ->search(['fullName', 'email', 'subject', 'message'])
                ->views(['Tous' => null, 'À traiter' => ['isHandled' => false], 'Traités' => ['isHandled' => true]])
                ->readOnly()->detail()
                ->badge(fn () => $this->count(ContactMessage::class, ['isHandled' => false]))
                ->detailLink('Répondre', fn (ContactMessage $m) => 'mailto:'.$m->getEmail().'?subject='.rawurlencode('Re: '.$m->getSubject()))
                ->fields(
                    Field::datetime('createdAt', 'Reçu le')->listOnly(),
                    Field::choice('subject', 'Objet', ContactMessage::SUBJECTS)->listOnly()->filter(),
                    Field::text('fullName', 'Nom')->listOnly(),
                    Field::email('email', 'E-mail')->listOnly(),
                    Field::textarea('message', 'Message')->detailOnly(),
                    Field::boolean('isHandled', 'Traité')->toggle()->listOnly(),
                )
                ->columns('createdAt', 'subject', 'fullName', 'email', 'isHandled'),

            ResourceDefinition::create('accreditations', AccreditationRequest::class, "demande d'accréditation", 'Accréditations')
                ->icon('id-card')->group('Relations publiques')
                ->title("Demandes d'accréditation")
                ->sort(['createdAt' => 'DESC'])
                ->search(['fullName', 'mediaOutlet', 'email', 'eventName'])
                ->views(['Tous' => null, 'En attente' => ['status' => 'pending'], 'Acceptées' => ['status' => 'approved'], 'Refusées' => ['status' => 'rejected']])
                ->noCreate()->detail()
                ->help('Quand le statut passe à « Acceptée » ou « Refusée », un e-mail est envoyé au demandeur.')
                ->afterSave(fn (AccreditationRequest $r, array $former) => ($former['status'] ?? null) !== $r->getStatus()
                    ? $this->accreditationNotifier->notify($r)
                    : null)
                ->badge(fn () => $this->count(AccreditationRequest::class, ['status' => 'pending']))
                ->fields(
                    Field::datetime('createdAt', 'Reçue le')->listOnly(),
                    Field::text('fullName', 'Nom')->lockedOnEdit()->span(6),
                    Field::text('mediaOutlet', 'Organe de presse')->lockedOnEdit()->span(6),
                    Field::text('jobTitle', 'Fonction')->lockedOnEdit()->span(6),
                    Field::text('pressCardNumber', 'Carte de presse')->lockedOnEdit()->span(6),
                    Field::email('email', 'E-mail')->lockedOnEdit()->span(6),
                    Field::tel('phone', 'Téléphone')->lockedOnEdit()->span(6),
                    Field::text('eventName', 'Événement')->lockedOnEdit(),
                    Field::textarea('message', 'Informations complémentaires')->lockedOnEdit(),
                    Field::choice('status', 'Statut', AccreditationRequest::STATUSES)->required()->filter()
                        ->badges(['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger']),
                )
                ->columns('createdAt', 'fullName', 'mediaOutlet', 'eventName', 'status'),

            ResourceDefinition::create('abonnes', NewsletterSubscriber::class, 'abonné', 'Abonnés newsletter')
                ->icon('mail')->group('Relations publiques')
                ->sort(['createdAt' => 'DESC'])
                ->search(['email'])
                ->noEdit()->exportable()
                ->fields(
                    Field::email('email', 'Adresse e-mail')->required(),
                    Field::datetime('createdAt', 'Inscrit le')->listOnly(),
                )
                ->columns('email', 'createdAt'),

            // ---------------------------------------------------------- Configuration
            ResourceDefinition::create('parametres', SiteSettings::class, 'paramètres', 'Apparence et paramètres')
                ->icon('palette')->group('Configuration')
                ->title('Apparence et paramètres du site')
                ->role('ROLE_ADMIN')
                ->singleton(fn () => $this->settingsProvider->getOrCreate())
                ->fields(...$this->settingsFields()),

            ResourceDefinition::create('utilisateurs', User::class, 'utilisateur', 'Utilisateurs')
                ->icon('users')->group('Configuration')
                ->role('ROLE_ADMIN')
                ->help('Les éditeurs gèrent les contenus ; seuls les administrateurs gèrent les comptes, l\'apparence et les paramètres du site.')
                ->guardDelete(fn (User $u) => match (true) {
                    $u === $this->security->getUser() => 'Vous ne pouvez pas supprimer votre propre compte.',
                    $this->isLastAdmin($u) => 'Suppression impossible : ce compte est le seul administrateur.',
                    default => null,
                })
                ->guardSave(fn (User $u) => !\in_array('ROLE_ADMIN', $u->getRoles(), true) && $this->hasNoOtherAdmin($u)
                    ? ['roles', 'Ce compte est le seul administrateur : il doit conserver ce rôle.']
                    : null)
                ->sort(['fullName' => 'ASC'])
                ->search(['fullName', 'email'])
                ->fields(
                    Field::text('fullName', 'Nom complet')->required()->span(6),
                    Field::email('email', 'E-mail (identifiant)')->required()->span(6),
                    Field::choice('roles', 'Rôles', User::ROLES)->multiple()
                        ->badges(['ROLE_ADMIN' => 'danger', 'ROLE_EDITOR' => 'info']),
                    Field::password('plainPassword', 'Mot de passe')->help('10 caractères minimum. En modification, laissez vide pour conserver le mot de passe actuel.'),
                )
                ->columns('fullName', 'email', 'roles'),
        ];

        $resources = [];
        foreach ($definitions as $definition) {
            $resources[$definition->key] = $definition;
        }

        return $resources;
    }

    private function isLastAdmin(User $user): bool
    {
        return \in_array('ROLE_ADMIN', $user->getRoles(), true) && $this->hasNoOtherAdmin($user);
    }

    private function hasNoOtherAdmin(User $user): bool
    {
        foreach ($this->entityManager->getRepository(User::class)->findAll() as $other) {
            if ($other !== $user && \in_array('ROLE_ADMIN', $other->getRoles(), true)) {
                return false;
            }
        }

        return true;
    }

    private function numbered(string $key, string $listKey, string $singular, string $plural, string $icon, string $help): ResourceDefinition
    {
        return ResourceDefinition::create($key, NumberedItem::class, $singular, $plural)
            ->icon($icon)->group('Institution')
            ->help($help)
            ->sort(['position' => 'ASC', 'id' => 'ASC'])
            ->scope(['listKey' => $listKey])
            ->factory(static fn () => (new NumberedItem())->setListKey($listKey))
            ->fields(
                Field::integer('position', 'Ordre')->help('Le numéro affiché suit cet ordre.'),
                Field::text('title', 'Titre')->required(),
                Field::richtext('description', 'Description')->help('Listes, gras, italique et liens sont conservés à l\'affichage.'),
            )
            ->columns('position', 'title');
    }

    /** @return list<Field> */
    private function settingsFields(): array
    {
        $colors = SiteSettings::DEFAULT_COLORS;
        $sizes = SiteSettings::DEFAULT_SIZES;
        $hex = static fn (string $name, string $label, string $usage, string $step) => Field::hex($name, $label, $colors[$name])
            ->help(\sprintf('%s Par défaut : %s.', $usage, $colors[$name]))->step($step)->span(6);
        $size = static fn (string $name, string $label, string $unit, int $min, int $max, int $step, string $usage) => Field::size($name, $label, $unit, $min, $max, $step)
            ->help(\sprintf('%s Par défaut : %d %s (de %d à %d).', $usage, $sizes[$name], $unit, $min, $max))->step('Typographie')->span(6);

        return [
            $hex('primaryColor', 'Couleur principale', 'Textes, titres, liens, boutons, barre supérieure, bandeau « Consultations », newsletter, médiathèque, filets.', 'Couleurs'),
            $hex('surfaceColor', 'Fond de page', 'Couleur de fond générale.', 'Couleurs'),
            $hex('accentColor', "Couleur d'accent", 'Boutons « S\'abonner », « À la une », dates de l\'agenda.', 'Couleurs'),
            $hex('cardColor', 'Fond des blocs', 'En-tête, pied de page, cartes, formulaires.', 'Couleurs'),
            $hex('highlightColor', 'Couleur de mise en évidence', 'Catégories des actualités, badges « Communiqué ».', 'Couleurs'),
            $hex('borderColor', 'Bordures', 'Filets et contours des cartes.', 'Couleurs'),

            $size('fontScale', 'Taille générale du texte', '%', 80, 130, 5, 'Agrandit ou réduit tous les textes (menus, paragraphes, cartes, boutons).'),
            $size('heroTitleSize', "Titre de la page d'accueil", 'px', 32, 96, 1, 'Titres du carrousel de la page d\'accueil (bandeau principal et actualités), affichés à 70 % de cette valeur.'),
            $size('pageTitleSize', 'Titres des pages', 'px', 24, 72, 1, 'Titre principal des pages intérieures et des articles.'),
            $size('sectionTitleSize', 'Titres des sections', 'px', 20, 56, 1, 'Ex. « Actualités de l\'action publique », « Ressources pour les professionnels ».'),

            Field::text('siteName', 'Nom du site')->required()->step('Identité'),
            Field::text('siteSubtitle', 'Sous-titre')->step('Identité'),
            Field::text('footerTagline', 'Phrase du pied de page')->step('Identité'),

            Field::richtext('heroTitle', 'Titre')->required()->section('Bandeau principal')->step("Page d'accueil")
                ->help('Entrée ou Maj + Entrée pour aller à la ligne. Gras et italique sont conservés (l\'italique s\'affiche en couleur secondaire) ; titres, listes et liens sont ignorés.'),
            Field::richtext('heroText', 'Texte')->step("Page d'accueil")
                ->help('Retours à la ligne, gras, italique, liens et listes sont conservés.'),
            Field::image('heroImage', 'Image du bandeau', 'site')->step("Page d'accueil")
                ->help("Facultatif : sans image, celle de l'actualité « À la une » est utilisée."),
            Field::boolean('heroShowButtons', 'Afficher les boutons')->toggle()->step("Page d'accueil")
                ->help('Boutons « Dernières actualités » et « Découvrir les projets » sous le texte du bandeau.'),
            Field::text('consultationTitle', 'Titre')->section('Bloc consultations publiques')->step("Page d'accueil")->help('Laisser vide pour masquer le bloc.'),
            Field::textarea('consultationText', 'Texte')->step("Page d'accueil"),

            Field::text('ministerName', 'Nom')->step('La ministre')->span(6)->section('Identité de la ministre')->help('Titre de la page La Ministre. Son message se rédige dans Pages → « ministre ».'),
            Field::text('ministerFunction', 'Fonction')->step('La ministre')->span(6),
            Field::text('ministerAppointment', 'Date de nomination')->step('La ministre')->span(6),
            Field::image('ministerPhoto', 'Portrait officiel', 'site')->step('La ministre')->span(6),
            Field::url('ministerFacebookUrl', 'Facebook')->step('La ministre')->span(6)->section('Réseaux sociaux de la ministre')->help('Laisser vide un réseau pour ne pas l\'afficher.'),
            Field::url('ministerXUrl', 'X (Twitter)')->step('La ministre')->span(6),
            Field::url('ministerInstagramUrl', 'Instagram')->step('La ministre')->span(6),
            Field::url('ministerLinkedinUrl', 'LinkedIn')->step('La ministre')->span(6),
            Field::url('ministerYoutubeUrl', 'YouTube')->step('La ministre')->span(6),

            Field::text('address', 'Adresse')->step('Contact et réseaux'),
            Field::text('phone', 'Téléphone')->step('Contact et réseaux')->span(6),
            Field::email('email', 'E-mail')->step('Contact et réseaux')->span(6),
            Field::text('openingHours', "Horaires d'ouverture")->step('Contact et réseaux'),
            Field::url('facebookUrl', 'Page Facebook')->step('Contact et réseaux')->span(4),
            Field::url('xUrl', 'Compte X (Twitter)')->step('Contact et réseaux')->span(4),
            Field::url('youtubeUrl', 'Chaîne YouTube')->step('Contact et réseaux')->span(4),
        ];
    }
}
