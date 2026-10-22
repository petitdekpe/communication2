<?php

namespace App\Repository;

use App\Entity\NumberedItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<NumberedItem>
 */
class NumberedItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NumberedItem::class);
    }

    /** @return list<NumberedItem> */
    public function findList(string $listKey): array
    {
        return $this->findBy(['listKey' => $listKey], ['position' => 'ASC', 'id' => 'ASC']);
    }
}
