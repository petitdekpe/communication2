<?php

namespace App\Controller\Admin;

use App\Entity\Mission;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Mission> */
class MissionCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Mission::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('mission')
            ->setEntityLabelInPlural('Missions & attributions')
            ->setHelp(Crud::PAGE_INDEX, 'Cartes affichées sur la page Le ministère → Missions et attributions et dans le bloc « Missions & Attributions » de la page d\'accueil. Le texte au-dessus des cartes se modifie dans Pages → missions.')
            ->setDefaultSort(['position' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IntegerField::new('position', 'Ordre');
        yield UploadFields::icon();
        yield TextField::new('title', 'Titre');
        yield TextEditorField::new('description', 'Description')
            ->setNumOfRows(6)
            ->setHelp('Listes à puces ou numérotées, gras, italique et liens sont conservés à l\'affichage.')
            ->hideOnIndex();
    }
}
