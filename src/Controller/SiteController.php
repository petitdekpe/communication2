<?php

namespace App\Controller;

use App\Entity\Article;
use App\Entity\Document;
use App\Entity\KeyFigure;
use App\Entity\MediaItem;
use App\Entity\MediaSector;
use App\Entity\Mission;
use App\Entity\Page;
use App\Entity\NumberedItem;
use App\Entity\Structure;
use App\Repository\ArticleRepository;
use App\Repository\DocumentRepository;
use App\Repository\EventRepository;
use App\Repository\MediaItemRepository;
use App\Repository\NumberedItemRepository;
use App\Repository\PageRepository;
use App\Repository\ProjectRepository;
use App\Service\Pagination;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class SiteController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ArticleRepository $articles,
        private readonly DocumentRepository $documents,
        private readonly EventRepository $events,
        private readonly MediaItemRepository $mediaItems,
        private readonly PageRepository $pages,
        private readonly NumberedItemRepository $numberedItems,
    ) {
    }

    #[Route('/', name: 'app_home')]
    public function home(): Response
    {
        $featured = $this->articles->findFeatured();

        return $this->render('site/home.html.twig', [
            'featured' => $featured,
            'pressReleases' => $this->articles->findLatest(3, 'Communiqué'),
            'latestDocuments' => $this->documents->findLatest(3),
            'upcomingEvents' => $this->events->findUpcoming(3),
            'latestArticles' => $this->articles->findLatest(3, null, $featured),
            'missions' => $this->entityManager->getRepository(Mission::class)->findBy([], ['position' => 'ASC']),
            'keyFigures' => $this->entityManager->getRepository(KeyFigure::class)->findBy([], ['position' => 'ASC'], 4),
            'mediaTeaser' => $this->mediaTeaser(),
        ]);
    }

    #[Route('/ministere', name: 'app_ministry')]
    public function ministry(): Response
    {
        return $this->render('site/ministry.html.twig', [
            'page' => $this->findPage('ministere'),
            'priorities' => $this->numberedItems->findList(NumberedItem::LIST_PRIORITIES),
        ]);
    }

    #[Route('/notre-action', name: 'app_actions')]
    public function actions(): Response
    {
        return $this->render('site/numbered_page.html.twig', [
            'page' => $this->findPage('actions'),
            'items' => $this->numberedItems->findList(NumberedItem::LIST_ACTIONS),
            'defaultTitle' => 'Nos actions',
        ]);
    }

    #[Route('/notre-action/domaines-intervention', name: 'app_domains')]
    public function domains(): Response
    {
        return $this->render('site/numbered_page.html.twig', [
            'page' => $this->findPage('domaines-intervention'),
            'items' => $this->numberedItems->findList(NumberedItem::LIST_DOMAINS),
            'defaultTitle' => "Domaines d'intervention",
        ]);
    }

    #[Route('/ministere/missions', name: 'app_missions')]
    public function missions(): Response
    {
        return $this->render('site/missions.html.twig', [
            'page' => $this->findPage('missions'),
            'missions' => $this->entityManager->getRepository(Mission::class)->findBy([], ['position' => 'ASC']),
        ]);
    }

    #[Route('/ministere/organisation', name: 'app_organisation')]
    public function organisation(): Response
    {
        return $this->render('site/organisation.html.twig', [
            'page' => $this->findPage('organisation'),
        ]);
    }

    #[Route('/ministre', name: 'app_minister')]
    public function minister(): Response
    {
        return $this->render('site/minister.html.twig', [
            'page' => $this->findPage('ministre'),
        ]);
    }

    #[Route('/structures', name: 'app_structures')]
    public function structures(): Response
    {
        return $this->render('site/structures.html.twig', [
            'structures' => $this->entityManager->getRepository(Structure::class)->findBy([], ['position' => 'ASC']),
        ]);
    }

    #[Route('/secteur-medias', name: 'app_media_sector')]
    public function mediaSector(): Response
    {
        return $this->render('site/media_sector.html.twig', [
            'sectors' => $this->entityManager->getRepository(MediaSector::class)->findBy([], ['position' => 'ASC']),
            'keyFigures' => $this->entityManager->getRepository(KeyFigure::class)->findBy([], ['position' => 'ASC'], 4),
        ]);
    }

    #[Route('/projets', name: 'app_projects')]
    public function projects(ProjectRepository $projects): Response
    {
        return $this->render('site/projects.html.twig', [
            'page' => $this->findPage('projets'),
            'projects' => $projects->findBy(['isPublished' => true], ['position' => 'ASC', 'id' => 'ASC']),
        ]);
    }

    #[Route('/projets/{slug}', name: 'app_project_show')]
    public function project(string $slug, ProjectRepository $projects): Response
    {
        $project = $projects->findOneBy(['slug' => $slug, 'isPublished' => true]) ?? throw $this->createNotFoundException();

        return $this->render('site/project_show.html.twig', [
            'project' => $project,
        ]);
    }

    #[Route('/actualites', name: 'app_news')]
    public function news(Request $request): Response
    {
        $category = $request->query->getString('categorie');
        $category = \in_array($category, Article::CATEGORIES, true) ? $category : null;

        return $this->render('site/news.html.twig', [
            'articles' => Pagination::fromQuery($this->articles->createPublishedQueryBuilder($category), $request->query->getInt('page', 1), 9),
            'category' => $category,
        ]);
    }

    #[Route('/actualites/{slug}', name: 'app_news_show')]
    public function article(string $slug): Response
    {
        $article = $this->articles->findOnePublishedBySlug($slug) ?? throw $this->createNotFoundException();

        return $this->render('site/article.html.twig', [
            'article' => $article,
            'related' => $this->articles->findLatest(3, null, $article),
        ]);
    }

    #[Route('/presse', name: 'app_press')]
    public function press(): Response
    {
        return $this->render('site/press.html.twig', [
            'pressReleases' => $this->articles->findLatest(3, 'Communiqué'),
            'latestDocuments' => $this->documents->findLatest(3),
            'upcomingEvents' => $this->events->findUpcoming(3),
            'mediaTeaser' => $this->mediaTeaser(),
            'pressKits' => $this->documents->createFilteredQueryBuilder(null, ['Dossier de presse'])->setMaxResults(4)->getQuery()->getResult(),
        ]);
    }

    #[Route('/documents', name: 'app_documents')]
    public function documents(Request $request): Response
    {
        $terms = trim($request->query->getString('q'));
        $types = array_values(array_intersect($request->query->all('type'), Document::TYPES));
        $year = $request->query->getInt('annee') ?: null;
        $sort = $request->query->getString('tri', 'recent');
        $sort = \array_key_exists($sort, DocumentRepository::SORTS) ? $sort : 'recent';

        return $this->render('site/documents.html.twig', [
            'documents' => Pagination::fromQuery(
                $this->documents->createFilteredQueryBuilder($terms, $types, $year, $sort),
                $request->query->getInt('page', 1),
                10,
            ),
            'typeCounts' => $this->documents->countByType(),
            'years' => $this->documents->findYears(),
            'sorts' => DocumentRepository::SORTS,
            'filters' => ['q' => $terms, 'types' => $types, 'year' => $year, 'sort' => $sort],
        ]);
    }

    #[Route('/agenda', name: 'app_agenda')]
    public function agenda(): Response
    {
        return $this->render('site/agenda.html.twig', [
            'upcoming' => $this->events->findUpcoming(),
            'past' => $this->events->findPast(6),
        ]);
    }

    #[Route('/mediatheque', name: 'app_mediatheque')]
    public function mediatheque(Request $request): Response
    {
        $type = $request->query->getString('type');
        $type = \in_array($type, MediaItem::TYPES, true) ? $type : null;

        return $this->render('site/mediatheque.html.twig', [
            'items' => Pagination::fromQuery($this->mediaItems->createPublishedQueryBuilder($type), $request->query->getInt('page', 1), 9),
            'type' => $type,
        ]);
    }

    #[Route('/recherche', name: 'app_search')]
    public function search(Request $request): Response
    {
        $terms = trim($request->query->getString('q'));
        $results = ['articles' => [], 'documents' => [], 'events' => []];

        if (mb_strlen($terms) >= 2) {
            $results = [
                'articles' => $this->articles->search($terms),
                'documents' => $this->documents->createFilteredQueryBuilder($terms)->setMaxResults(20)->getQuery()->getResult(),
                'events' => $this->events->search($terms),
            ];
        }

        return $this->render('site/search.html.twig', [
            'terms' => $terms,
            'results' => $results,
            'total' => array_sum(array_map('count', $results)),
        ]);
    }

    #[Route('/plan-du-site', name: 'app_sitemap')]
    public function sitemap(): Response
    {
        return $this->render('site/sitemap.html.twig', [
            'pages' => $this->pages->findBy([], ['title' => 'ASC']),
        ]);
    }

    #[Route('/page/{slug}', name: 'app_page')]
    public function page(string $slug): Response
    {
        // Pages with a dedicated layout keep their canonical URL.
        $dedicated = [
            'ministere' => 'app_ministry',
            'ministre' => 'app_minister',
            'missions' => 'app_missions',
            'organisation' => 'app_organisation',
            'actions' => 'app_actions',
            'domaines-intervention' => 'app_domains',
            'projets' => 'app_projects',
        ];
        if (isset($dedicated[$slug])) {
            return $this->redirectToRoute($dedicated[$slug], status: Response::HTTP_MOVED_PERMANENTLY);
        }

        return $this->render('site/page.html.twig', [
            'page' => $this->pages->findOneBy(['slug' => $slug]) ?? throw $this->createNotFoundException(),
        ]);
    }

    private function findPage(string $slug): Page
    {
        return $this->pages->findOneBy(['slug' => $slug]) ?? (new Page())->setSlug($slug)->setTitle('');
    }

    /** @return array{video: ?MediaItem, photo: ?MediaItem} */
    private function mediaTeaser(): array
    {
        return [
            'video' => $this->mediaItems->findLatestOfType('video'),
            'photo' => $this->mediaItems->findLatestOfType('photo'),
        ];
    }
}
