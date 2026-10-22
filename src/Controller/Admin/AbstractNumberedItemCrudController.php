<?php

namespace App\Controller\Admin;

use App\Entity\NumberedItem;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * One admin menu per numbered list (priorities, actions, intervention areas), all stored as NumberedItem.
 *
 * @extends AbstractCrudController<NumberedItem>
 */
abstract class AbstractNumberedItemCrudController extends AbstractCrudController
{
    /** NumberedItem::LIST_* value handled by the controller. */
    abstract protected static function listKey(): string;

    /** @return array{singular: string, plural: string, help: string} */
    abstract protected static function labels(): array;

    public static function getEntityFqcn(): string
    {
        return NumberedItem::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        $labels = static::labels();

        return $crud
            ->setEntityLabelInSingular($labels['singular'])
            ->setEntityLabelInPlural($labels['plural'])
            ->setHelp(Crud::PAGE_INDEX, $labels['help'])
            ->setDefaultSort(['position' => 'ASC', 'id' => 'ASC']);
    }

    public function createIndexQueryBuilder(SearchDto $searchDto, EntityDto $entityDto, FieldCollection $fields, FilterCollection $filters): QueryBuilder
    {
        return parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters)
            ->andWhere('entity.listKey = :listKey')
            ->setParameter('listKey', static::listKey());
    }

    public function createEntity(string $entityFqcn): NumberedItem
    {
        return (new NumberedItem())->setListKey(static::listKey());
    }

    public function configureFields(string $pageName): iterable
    {
        yield IntegerField::new('position', 'Ordre')->setHelp('Le numéro affiché suit cet ordre.');
        yield TextField::new('title', 'Titre');
        yield TextEditorField::new('description', 'Description')
            ->setNumOfRows(5)
            ->setHelp('Listes, gras, italique et liens sont conservés à l\'affichage.')
            ->hideOnIndex();
    }
}
