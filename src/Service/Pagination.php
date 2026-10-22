<?php

namespace App\Service;

use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

/**
 * @template T
 */
final class Pagination implements \IteratorAggregate, \Countable
{
    /** @var list<T> */
    private array $items;
    private int $total;

    public function __construct(QueryBuilder $queryBuilder, public readonly int $page, public readonly int $perPage)
    {
        $paginator = new Paginator(
            $queryBuilder->setFirstResult(($page - 1) * $perPage)->setMaxResults($perPage),
        );
        $this->total = \count($paginator);
        $this->items = iterator_to_array($paginator, false);
    }

    public static function fromQuery(QueryBuilder $queryBuilder, mixed $page, int $perPage): self
    {
        return new self($queryBuilder, max(1, (int) $page), $perPage);
    }

    /** @return \ArrayIterator<int, T> */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->items);
    }

    public function count(): int
    {
        return \count($this->items);
    }

    public function getTotal(): int
    {
        return $this->total;
    }

    public function getPageCount(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function hasNextPage(): bool
    {
        return $this->page < $this->getPageCount();
    }

    public function hasPreviousPage(): bool
    {
        return $this->page > 1;
    }
}
