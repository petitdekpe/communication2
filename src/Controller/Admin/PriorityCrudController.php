<?php

namespace App\Controller\Admin;

use App\Entity\NumberedItem;

class PriorityCrudController extends AbstractNumberedItemCrudController
{
    protected static function listKey(): string
    {
        return NumberedItem::LIST_PRIORITIES;
    }

    protected static function labels(): array
    {
        return [
            'singular' => 'priorité',
            'plural' => 'Priorités',
            'help' => 'Affichées et numérotées dans cet ordre sur la page Le ministère → Présentation (« Les priorités qui orientent notre action »).',
        ];
    }
}
