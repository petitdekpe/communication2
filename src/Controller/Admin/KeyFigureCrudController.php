<?php

namespace App\Controller\Admin;

use App\Entity\KeyFigure;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<KeyFigure> */
class KeyFigureCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return KeyFigure::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('chiffre clé')
            ->setEntityLabelInPlural('Chiffres clés')
            ->setHelp(Crud::PAGE_INDEX, "Les 4 premiers chiffres (par ordre) sont affichés sur la page d'accueil.")
            ->setDefaultSort(['position' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IntegerField::new('position', 'Ordre');
        yield TextField::new('value', 'Valeur')->setHelp('Ex. : « 128 », « 85% », « 450+ ».');
        yield TextField::new('label', 'Libellé');
        yield TextField::new('source', 'Source');
        yield TextField::new('updatedLabel', 'Mise à jour')->setHelp('Ex. : « Janvier 2026 ».');
    }
}
