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
use App\Repository\NewsletterSubscriberRepository;
use App\Service\SiteSettingsProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    private const CHART_DAYS = 14;

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly SiteSettingsProvider $settingsProvider,
        private readonly ArticleRepository $articles,
        private readonly EventRepository $events,
        private readonly NewsletterSubscriberRepository $subscribers,
    ) {
    }

    #[Route('/admin', name: 'admin', methods: ['GET'])]
    public function index(): Response
    {
        $count = fn (string $class, array $criteria = []): int => $this->entityManager->getRepository($class)->count($criteria);
        $weekAgo = new \DateTimeImmutable('-7 days');

        $unread = $count(ContactMessage::class, ['isHandled' => false]);
        $pending = $count(AccreditationRequest::class, ['status' => 'pending']);
        $drafts = $count(Article::class, ['isPublished' => false]);
        $upcoming = \count($this->events->findUpcoming(100));

        $newSubscribers = (int) $this->entityManager->createQueryBuilder()
            ->select('COUNT(s.id)')->from(NewsletterSubscriber::class, 's')
            ->where('s.createdAt >= :since')->setParameter('since', $weekAgo)
            ->getQuery()->getSingleScalarResult();

        return $this->render('admin/dashboard.html.twig', [
            'todo' => [
                ['label' => 'Messages', 'value' => $unread, 'hint' => 'non lus', 'resource' => 'messages', 'query' => ['vue' => 'À traiter'], 'hot' => $unread > 0],
                ['label' => 'Accréditations', 'value' => $pending, 'hint' => 'en attente', 'resource' => 'accreditations', 'query' => ['vue' => 'En attente'], 'hot' => $pending > 0],
                ['label' => 'Brouillons', 'value' => $drafts, 'hint' => 'actualités à publier', 'resource' => 'articles', 'query' => ['vue' => 'Brouillons'], 'hot' => false],
                ['label' => 'Agenda', 'value' => $upcoming, 'hint' => 'événements à venir', 'resource' => 'agenda', 'query' => ['vue' => 'À venir'], 'hot' => false],
            ],
            'stats' => [
                ['label' => 'Actualités publiées', 'value' => $count(Article::class, ['isPublished' => true]), 'hint' => 'sur le site', 'resource' => 'articles'],
                ['label' => 'Documents', 'value' => $count(Document::class), 'hint' => 'textes officiels', 'resource' => 'documents'],
                ['label' => 'Médias', 'value' => $count(MediaItem::class), 'hint' => 'vidéos, photos, audio', 'resource' => 'mediatheque'],
                ['label' => 'Abonnés newsletter', 'value' => $count(NewsletterSubscriber::class), 'hint' => '+'.$newSubscribers.' cette semaine', 'resource' => 'abonnes'],
            ],
            'chart' => $this->subscribersPerDay(),
            'latestArticles' => $this->articles->findBy([], ['publishedAt' => 'DESC'], 6),
            'upcomingEvents' => $this->events->findUpcoming(5),
            'settings' => $this->settingsProvider->get(),
        ]);
    }

    /** @return array{days: list<array{label: string, count: int, today: bool}>, max: int, total: int} */
    private function subscribersPerDay(): array
    {
        $from = new \DateTimeImmutable('today -'.(self::CHART_DAYS - 1).' days');
        $counts = [];
        foreach ($this->subscribers->createQueryBuilder('s')->where('s.createdAt >= :from')->setParameter('from', $from)->getQuery()->getResult() as $subscriber) {
            $key = $subscriber->getCreatedAt()->format('Y-m-d');
            $counts[$key] = ($counts[$key] ?? 0) + 1;
        }

        $days = [];
        for ($i = 0; $i < self::CHART_DAYS; ++$i) {
            $day = $from->modify('+'.$i.' days');
            $days[] = [
                'label' => $day->format('d/m'),
                'count' => $counts[$day->format('Y-m-d')] ?? 0,
                'today' => $i === self::CHART_DAYS - 1,
            ];
        }

        return ['days' => $days, 'max' => max(1, ...array_column($days, 'count')), 'total' => array_sum(array_column($days, 'count'))];
    }
}
