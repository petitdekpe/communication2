<?php

namespace App\Controller\Admin;

use App\Entity\Event;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Event> */
class EventCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Event::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('événement')
            ->setEntityLabelInPlural('Agenda')
            ->setPageTitle(Crud::PAGE_INDEX, 'Agenda institutionnel')
            ->setDefaultSort(['startAt' => 'DESC'])
            ->setSearchFields(['title', 'location', 'description']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('startAt')->add('isPublished');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('title', 'Intitulé');
        yield DateTimeField::new('startAt', 'Début');
        yield DateTimeField::new('endAt', 'Fin')->setRequired(false);
        yield TextField::new('location', 'Lieu');
        yield TextareaField::new('description', 'Description')->hideOnIndex();
        yield BooleanField::new('isPublished', 'Publié')->renderAsSwitch();
    }
}
