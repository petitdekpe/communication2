<?php

namespace App\Controller\Admin;

use App\Entity\NumberedItem;

class DomainItemCrudController extends AbstractNumberedItemCrudController
{
    protected static function listKey(): string
    {
        return NumberedItem::LIST_DOMAINS;
    }

    protected static function labels(): array
    {
        return [
            'singular' => "domaine d'intervention",
            'plural' => "Domaines d'intervention",
            'help' => 'Cartes numérotées de la page Notre action → Domaines d\'intervention. Le titre et le sous-titre de la page se modifient dans Pages → domaines-intervention.',
        ];
    }
}
