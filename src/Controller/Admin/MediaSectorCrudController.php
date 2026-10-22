<?php

namespace App\Controller\Admin;

use App\Entity\MediaSector;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<MediaSector> */
class MediaSectorCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return MediaSector::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('pilier')
            ->setEntityLabelInPlural('Secteur des médias')
            ->setDefaultSort(['position' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IntegerField::new('position', 'Ordre');
        yield UploadFields::image('image', 'Image', 'sectors');
        yield UploadFields::icon();
        yield TextField::new('title', 'Titre');
        yield TextareaField::new('description', 'Description')->hideOnIndex();
    }
}
