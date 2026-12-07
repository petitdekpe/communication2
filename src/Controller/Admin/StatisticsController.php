<?php

namespace App\Controller\Admin;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class StatisticsController extends AbstractController
{
    private const PERIODS = [7, 30, 90];

    // The priority keeps this address from being read as a content section by ResourceController.
    #[Route('/admin/statistiques', name: 'admin_statistics', methods: ['GET'], priority: 10)]
    public function index(Request $request, Connection $connection): Response
    {
        $period = $request->query->getInt('jours', 30);
        $period = \in_array($period, self::PERIODS, true) ? $period : 30;
        $from = new \DateTimeImmutable('today -'.($period - 1).' days');
        $since = [$from->format('Y-m-d')];

        $perDay = $connection->fetchAllAssociativeIndexed(
            'SELECT viewed_on, COUNT(DISTINCT visitor) AS visitors, SUM(hits) AS views FROM page_view WHERE viewed_on >= ? GROUP BY viewed_on',
            $since,
        );

        $days = [];
        for ($i = 0; $i < $period; ++$i) {
            $day = $from->modify('+'.$i.' days');
            $row = $perDay[$day->format('Y-m-d')] ?? [];
            $days[] = ['label' => $day->format('d/m'), 'visitors' => (int) ($row['visitors'] ?? 0), 'views' => (int) ($row['views'] ?? 0)];
        }

        return $this->render('admin/statistics.html.twig', [
            'period' => $period,
            'periods' => self::PERIODS,
            'days' => $days,
            'max' => max(1, ...array_column($days, 'visitors')),
            'visitors' => array_sum(array_column($days, 'visitors')),
            'views' => array_sum(array_column($days, 'views')),
            'today' => $days[$period - 1],
            'pages' => $connection->fetchAllAssociative(
                'SELECT path, SUM(hits) AS views, COUNT(DISTINCT visitor) AS visitors FROM page_view WHERE viewed_on >= ? GROUP BY path ORDER BY views DESC, path LIMIT 20',
                $since,
            ),
        ]);
    }
}
