<?php

namespace App\Repository;

use App\Entity\Event;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Event>
 */
class EventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Event::class);
    }

    /** @return list<Event> */
    public function findUpcoming(?int $limit = null): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.isPublished = true')
            ->andWhere('COALESCE(e.endAt, e.startAt) >= :today')
            ->setParameter('today', new \DateTimeImmutable('today'))
            ->orderBy('e.startAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /** @return list<Event> */
    public function findPast(int $limit): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.isPublished = true')
            ->andWhere('COALESCE(e.endAt, e.startAt) < :today')
            ->setParameter('today', new \DateTimeImmutable('today'))
            ->orderBy('e.startAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /** @return list<Event> */
    public function search(string $terms, int $limit = 10): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.isPublished = true')
            ->andWhere('e.title LIKE :q OR e.description LIKE :q OR e.location LIKE :q')
            ->setParameter('q', '%'.addcslashes($terms, '%_').'%')
            ->orderBy('e.startAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
