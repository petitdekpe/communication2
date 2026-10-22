<?php

namespace App\Controller\Admin;

use App\Entity\Structure;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TelephoneField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;

/** @extends AbstractCrudController<Structure> */
class StructureCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Structure::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('structure')
            ->setEntityLabelInPlural('Structures sous tutelle')
            ->setDefaultSort(['position' => 'ASC'])
            ->setSearchFields(['name', 'acronym']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IntegerField::new('position', 'Ordre')->hideOnIndex();
        yield UploadFields::image('logo', 'Logo', 'structures')
            ->setHelp('PNG à fond transparent de préférence (JPG ou WebP acceptés), 8 Mo maximum. Sans logo, le sigle est affiché.');
        yield TextField::new('acronym', 'Sigle');
        yield TextField::new('name', 'Nom');
        yield TextareaField::new('description', 'Présentation')->hideOnIndex();
        yield TextField::new('address', 'Adresse')->hideOnIndex();
        yield TelephoneField::new('phone', 'Téléphone');
        yield EmailField::new('email', 'E-mail');
        yield UrlField::new('website', 'Site web');
    }
}
