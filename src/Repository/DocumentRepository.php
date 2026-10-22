<?php

namespace App\Repository;

use App\Entity\Document;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Document>
 */
class DocumentRepository extends ServiceEntityRepository
{
    public const SORTS = [
        'recent' => 'Le plus récent',
        'ancien' => 'Le plus ancien',
        'alpha' => 'Ordre alphabétique',
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Document::class);
    }

    /**
     * @param list<string> $types
     */
    public function createFilteredQueryBuilder(?string $terms = null, array $types = [], ?int $year = null, string $sort = 'recent'): QueryBuilder
    {
        $qb = $this->createQueryBuilder('d')->andWhere('d.isPublished = true');

        if ($terms) {
            $qb->andWhere('d.title LIKE :q OR d.description LIKE :q')
                ->setParameter('q', '%'.addcslashes($terms, '%_').'%');
        }
        if ($types) {
            $qb->andWhere('d.type IN (:types)')->setParameter('types', $types);
        }
        if ($year) {
            $qb->andWhere('d.publishedAt >= :from AND d.publishedAt < :to')
                ->setParameter('from', new \DateTimeImmutable($year.'-01-01'))
                ->setParameter('to', new \DateTimeImmutable(($year + 1).'-01-01'));
        }

        match ($sort) {
            'ancien' => $qb->orderBy('d.publishedAt', 'ASC'),
            'alpha' => $qb->orderBy('d.title', 'ASC'),
            default => $qb->orderBy('d.publishedAt', 'DESC'),
        };

        return $qb->addOrderBy('d.id', 'DESC');
    }

    /** @return array<string, int> document type => number of published documents */
    public function countByType(): array
    {
        $rows = $this->createQueryBuilder('d')
            ->select('d.type AS type, COUNT(d.id) AS total')
            ->andWhere('d.isPublished = true')
            ->groupBy('d.type')
            ->getQuery()
            ->getArrayResult();

        return array_map('intval', array_column($rows, 'total', 'type'));
    }

    /** @return list<int> */
    public function findYears(): array
    {
        $years = $this->createQueryBuilder('d')
            ->select('DISTINCT SUBSTRING(d.publishedAt, 1, 4) AS year')
            ->andWhere('d.isPublished = true')
            ->orderBy('year', 'DESC')
            ->getQuery()
            ->getSingleColumnResult();

        return array_map('intval', $years);
    }

    /** @return list<Document> */
    public function findLatest(int $limit): array
    {
        return $this->createFilteredQueryBuilder()->setMaxResults($limit)->getQuery()->getResult();
    }
}
