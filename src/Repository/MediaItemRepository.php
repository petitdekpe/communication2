<?php

namespace App\Repository;

use App\Entity\MediaItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MediaItem>
 */
class MediaItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MediaItem::class);
    }

    public function createPublishedQueryBuilder(?string $type = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('m')
            ->andWhere('m.isPublished = true')
            ->orderBy('m.publishedAt', 'DESC')
            ->addOrderBy('m.id', 'DESC');

        if ($type) {
            $qb->andWhere('m.type = :type')->setParameter('type', $type);
        }

        return $qb;
    }

    public function findLatestOfType(string $type): ?MediaItem
    {
        return $this->createPublishedQueryBuilder($type)->setMaxResults(1)->getQuery()->getOneOrNullResult();
    }
}
