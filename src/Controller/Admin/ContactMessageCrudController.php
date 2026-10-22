<?php

namespace App\Controller\Admin;

use App\Entity\ContactMessage;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<ContactMessage> */
class ContactMessageCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return ContactMessage::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('message')
            ->setEntityLabelInPlural('Messages reçus')
            ->setDefaultSort(['isHandled' => 'ASC', 'createdAt' => 'DESC'])
            ->setDefaultRowAction(Action::DETAIL)
            ->setSearchFields(['fullName', 'email', 'subject', 'message']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $reply = Action::new('reply', 'Répondre', 'fa fa-reply')
            ->linkToUrl(fn (ContactMessage $m) => 'mailto:'.$m->getEmail().'?subject='.rawurlencode('Re: '.$m->getSubject()));

        return $actions
            ->disable(Action::NEW, Action::EDIT)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, $reply);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('subject')->add('isHandled')->add('createdAt');
    }

    public function configureFields(string $pageName): iterable
    {
        yield DateTimeField::new('createdAt', 'Reçu le');
        yield TextField::new('subject', 'Objet');
        yield TextField::new('fullName', 'Nom');
        yield EmailField::new('email', 'E-mail');
        yield TextareaField::new('message', 'Message')->onlyOnDetail()->renderAsHtml(false);
        yield BooleanField::new('isHandled', 'Traité')->renderAsSwitch();
    }
}
