<?php

namespace App\Controller\Admin;

use App\Entity\PageBlock;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Form of a page box, embedded in the page form (Pages → Encadrés). Not linked from the menu.
 *
 * @extends AbstractCrudController<PageBlock>
 */
class PageBlockCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return PageBlock::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('encadré')
            ->setEntityLabelInPlural('Encadrés');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('title', 'Titre')->setColumns(8);
        yield ChoiceField::new('color', 'Couleur du filet')->setChoices(PageBlock::COLORS)->setColumns(2);
        yield IntegerField::new('position', 'Ordre')->setColumns(2);
        yield TextEditorField::new('content', 'Texte')
            ->setNumOfRows(6)
            ->setHelp('Retours à la ligne, gras, listes et liens (vers une page du site : /ministere/missions par exemple).');
    }
}
