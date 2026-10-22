<?php

namespace App\Controller\Admin;

use App\Entity\AccreditationRequest;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TelephoneField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<AccreditationRequest> */
class AccreditationRequestCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return AccreditationRequest::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular("demande d'accréditation")
            ->setEntityLabelInPlural('Accréditations')
            ->setPageTitle(Crud::PAGE_INDEX, "Demandes d'accréditation")
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['fullName', 'mediaOutlet', 'email', 'eventName']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW)
            ->add(Crud::PAGE_INDEX, Action::DETAIL);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add(\EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter::new('status', 'Statut')->setChoices(AccreditationRequest::STATUSES))
            ->add('createdAt');
    }

    public function configureFields(string $pageName): iterable
    {
        $readOnly = Crud::PAGE_EDIT === $pageName;

        yield DateTimeField::new('createdAt', 'Reçue le')->hideOnForm();
        yield TextField::new('fullName', 'Nom')->setDisabled($readOnly);
        yield TextField::new('mediaOutlet', 'Organe de presse')->setDisabled($readOnly);
        yield TextField::new('jobTitle', 'Fonction')->hideOnIndex()->setDisabled($readOnly);
        yield TextField::new('pressCardNumber', 'Carte de presse')->hideOnIndex()->setDisabled($readOnly);
        yield EmailField::new('email', 'E-mail')->setDisabled($readOnly);
        yield TelephoneField::new('phone', 'Téléphone')->hideOnIndex()->setDisabled($readOnly);
        yield TextField::new('eventName', 'Événement')->setDisabled($readOnly);
        yield TextareaField::new('message', 'Informations complémentaires')->hideOnIndex()->setDisabled($readOnly);
        yield ChoiceField::new('status', 'Statut')
            ->setChoices(AccreditationRequest::STATUSES)
            ->renderAsBadges(['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger']);
    }
}
