<?php

namespace App\Controller\Admin;

use App\Entity\Project;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Project> */
class ProjectCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Project::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('projet')
            ->setEntityLabelInPlural('Programmes et projets')
            ->setHelp(Crud::PAGE_INDEX, 'La page Notre action → Programmes et projets affiche la liste numérotée des titres publiés, dans l\'ordre. Le titre et l\'introduction de la page se modifient dans Pages → projets.')
            ->setDefaultSort(['position' => 'ASC', 'id' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IntegerField::new('position', 'Ordre')->setHelp('Le numéro affiché suit cet ordre.')->setColumns(2);
        yield TextField::new('title', 'Titre')->setColumns(8);
        yield BooleanField::new('isPublished', 'Publié')->renderAsSwitch()->setColumns(2);

        yield FormField::addFieldset('Détails (facultatif)')
            ->setHelp('Si l\'un de ces champs est rempli, le titre devient cliquable dans la liste et ouvre une page dédiée au projet.')
            ->collapsible()
            ->renderCollapsed();
        yield SlugField::new('slug', 'Adresse (slug)')->setTargetFieldName('title')->hideOnIndex();
        yield TextareaField::new('description', 'Résumé')->hideOnIndex();
        yield TextEditorField::new('content', 'Présentation détaillée')->hideOnIndex();
        yield TextField::new('impact', 'Impact attendu')->hideOnIndex();
        yield TextField::new('status', 'Statut')->setHelp('Ex. : « En cours », « Lancé », « Achevé ».')->hideOnIndex();
        yield IntegerField::new('progress', 'Avancement (%)')->hideOnIndex();
        yield UploadFields::image('image', 'Image', 'projects')->hideOnIndex();
    }
}
