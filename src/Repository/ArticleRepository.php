<?php

namespace App\Repository;

use App\Entity\Article;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Article>
 */
class ArticleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Article::class);
    }

    public function createPublishedQueryBuilder(?string $category = null): QueryBuilder
    {
        $qb = $this->createQueryBuilder('a')
            ->andWhere('a.isPublished = true')
            ->andWhere('a.publishedAt <= :now')
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('a.publishedAt', 'DESC');

        if ($category) {
            $qb->andWhere('a.category = :category')->setParameter('category', $category);
        }

        return $qb;
    }

    /** @return list<Article> */
    public function findLatest(int $limit, ?string $category = null, ?Article $exclude = null): array
    {
        $qb = $this->createPublishedQueryBuilder($category)->setMaxResults($limit);
        if ($exclude) {
            $qb->andWhere('a != :exclude')->setParameter('exclude', $exclude);
        }

        return $qb->getQuery()->getResult();
    }

    public function findFeatured(): ?Article
    {
        return $this->createPublishedQueryBuilder()
            ->andWhere('a.isFeatured = true')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult()
            ?? $this->findLatest(1)[0] ?? null;
    }

    public function findOnePublishedBySlug(string $slug): ?Article
    {
        return $this->createPublishedQueryBuilder()
            ->andWhere('a.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /** @return list<Article> */
    public function search(string $terms, int $limit = 20): array
    {
        return $this->createPublishedQueryBuilder()
            ->andWhere('a.title LIKE :q OR a.excerpt LIKE :q OR a.content LIKE :q')
            ->setParameter('q', '%'.addcslashes($terms, '%_').'%')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
