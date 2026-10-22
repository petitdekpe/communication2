<?php

namespace App\Controller\Admin;

use App\Entity\AccreditationRequest;
use App\Entity\Article;
use App\Entity\ContactMessage;
use App\Entity\Document;
use App\Entity\MediaItem;
use App\Entity\NewsletterSubscriber;
use App\Repository\ArticleRepository;
use App\Repository\EventRepository;
use App\Service\SiteSettingsProvider;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\Theme;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SiteSettingsProvider $settingsProvider,
        private readonly ArticleRepository $articles,
        private readonly EventRepository $events,
    ) {
    }

    public function index(): Response
    {
        $count = fn (string $class, array $criteria = []) => $this->entityManager->getRepository($class)->count($criteria);

        return $this->render('admin/dashboard.html.twig', [
            'stats' => [
                ['label' => 'Actualités publiées', 'value' => $count(Article::class, ['isPublished' => true]), 'icon' => 'fa fa-newspaper', 'route' => 'admin_article_index'],
                ['label' => 'Documents officiels', 'value' => $count(Document::class), 'icon' => 'fa fa-file-pdf', 'route' => 'admin_document_index'],
                ['label' => 'Médias', 'value' => $count(MediaItem::class), 'icon' => 'fa fa-photo-film', 'route' => 'admin_media_item_index'],
                ['label' => 'Abonnés newsletter', 'value' => $count(NewsletterSubscriber::class), 'icon' => 'fa fa-envelope-open-text', 'route' => 'admin_newsletter_subscriber_index'],
            ],
            'unreadMessages' => $count(ContactMessage::class, ['isHandled' => false]),
            'pendingAccreditations' => $count(AccreditationRequest::class, ['status' => 'pending']),
            'latestArticles' => $this->articles->findBy([], ['publishedAt' => 'DESC'], 5),
            'upcomingEvents' => $this->events->findUpcoming(5),
            'settings' => $this->settingsProvider->get(),
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        $settings = $this->settingsProvider->get();

        return Dashboard::new()
            ->setTitle('<img src="/logo-mcm.png" alt="'.htmlspecialchars((string) $settings->getSiteName()).'" style="max-height:44px;width:auto">')
            ->setFaviconPath('favic-mcm.png')
            ->setLocales(['fr'])
            ->setTheme(Theme::new()->primaryColor($settings->getPrimaryColor() ?? '#162233')->radius('sm'));
    }

    public function configureCrud(): Crud
    {
        return Crud::new()
            ->setDateFormat('dd/MM/yyyy')
            ->setDateTimeFormat('dd/MM/yyyy HH:mm')
            ->setPaginatorPageSize(20)
            ->showEntityActionsInlined();
    }

    public function configureAssets(): Assets
    {
        return Assets::new()
            ->addHtmlContentToHead('<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin><link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">')
            ->addCssFile('admin/admin.css');
    }

    public function configureMenuItems(): iterable
    {
        $settingsId = $this->settingsProvider->getOrCreate()->getId();
        $unread = $this->entityManager->getRepository(ContactMessage::class)->count(['isHandled' => false]);
        $pending = $this->entityManager->getRepository(AccreditationRequest::class)->count(['status' => 'pending']);

        yield MenuItem::linkToDashboard('Tableau de bord', 'fa fa-gauge');
        yield MenuItem::linkToUrl('Voir le site', 'fa fa-arrow-up-right-from-square', $this->generateUrl('app_home'))->setLinkTarget('_blank');

        yield MenuItem::section('Contenus');
        yield MenuItem::linkTo(ArticleCrudController::class, 'Actualités', 'fa fa-newspaper');
        yield MenuItem::linkTo(DocumentCrudController::class, 'Textes et documents', 'fa fa-file-pdf');
        yield MenuItem::linkTo(EventCrudController::class, 'Agenda', 'fa fa-calendar-days');
        yield MenuItem::linkTo(MediaItemCrudController::class, 'Médiathèque', 'fa fa-photo-film');
        yield MenuItem::linkTo(ProjectCrudController::class, 'Programmes et projets', 'fa fa-diagram-project');

        yield MenuItem::section('Institution');
        yield MenuItem::linkTo(PageCrudController::class, 'Pages', 'fa fa-file-lines');
        yield MenuItem::linkTo(MissionCrudController::class, 'Missions et attributions', 'fa fa-landmark');
        yield MenuItem::linkTo(PriorityCrudController::class, 'Priorités', 'fa fa-list-ol');
        yield MenuItem::linkTo(ActionItemCrudController::class, 'Nos actions', 'fa fa-person-running');
        yield MenuItem::linkTo(DomainItemCrudController::class, "Domaines d'intervention", 'fa fa-shapes');
        yield MenuItem::linkTo(StructureCrudController::class, 'Structures sous tutelle', 'fa fa-building-columns');
        yield MenuItem::linkTo(MediaSectorCrudController::class, 'Secteur des médias', 'fa fa-tower-broadcast');
        yield MenuItem::linkTo(KeyFigureCrudController::class, 'Chiffres clés', 'fa fa-chart-simple');

        yield MenuItem::section('Relations publiques');
        yield MenuItem::linkTo(ContactMessageCrudController::class, 'Messages', 'fa fa-inbox')->setBadge($unread ?: null, 'danger');
        yield MenuItem::linkTo(AccreditationRequestCrudController::class, 'Accréditations', 'fa fa-id-card')->setBadge($pending ?: null, 'warning');
        yield MenuItem::linkTo(NewsletterSubscriberCrudController::class, 'Abonnés newsletter', 'fa fa-envelope-open-text');

        yield MenuItem::section('Configuration');
        yield MenuItem::linkTo(SiteSettingsCrudController::class, 'Apparence et couleurs', 'fa fa-palette')
            ->setAction(Action::EDIT)
            ->setEntityId($settingsId);
        if ($this->isGranted('ROLE_ADMIN')) {
            yield MenuItem::linkTo(UserCrudController::class, 'Utilisateurs', 'fa fa-users');
        }
    }
}
