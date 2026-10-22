<?php

namespace App\Controller\Admin;

use App\Entity\NumberedItem;

class ActionItemCrudController extends AbstractNumberedItemCrudController
{
    protected static function listKey(): string
    {
        return NumberedItem::LIST_ACTIONS;
    }

    protected static function labels(): array
    {
        return [
            'singular' => 'action',
            'plural' => 'Nos actions',
            'help' => 'Cartes numérotées de la page Notre action → Nos actions. Le titre et le texte d\'introduction de la page se modifient dans Pages → actions.',
        ];
    }
}
