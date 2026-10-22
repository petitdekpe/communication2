<?php

namespace App\Controller\Admin;

use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/** @extends AbstractCrudController<User> */
#[IsGranted('ROLE_ADMIN')]
class UserCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return User::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('utilisateur')
            ->setEntityLabelInPlural('Utilisateurs')
            ->setHelp(Crud::PAGE_INDEX, "Les éditeurs gèrent les contenus ; seuls les administrateurs gèrent les comptes.")
            ->setDefaultSort(['fullName' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('fullName', 'Nom complet');
        yield EmailField::new('email', 'E-mail (identifiant)');
        yield ChoiceField::new('roles', 'Rôles')
            ->setChoices(User::ROLES)
            ->allowMultipleChoices()
            ->renderExpanded()
            ->renderAsBadges(['ROLE_ADMIN' => 'danger', 'ROLE_EDITOR' => 'info']);
        yield TextField::new('plainPassword', Crud::PAGE_NEW === $pageName ? 'Mot de passe' : 'Nouveau mot de passe')
            ->setFormType(RepeatedType::class)
            ->setFormTypeOptions([
                'type' => PasswordType::class,
                'mapped' => false,
                'required' => Crud::PAGE_NEW === $pageName,
                'first_options' => ['label' => Crud::PAGE_NEW === $pageName ? 'Mot de passe' : 'Nouveau mot de passe', 'hash_property_path' => 'password'],
                'second_options' => ['label' => 'Confirmation'],
                'invalid_message' => 'Les deux mots de passe ne correspondent pas.',
                'constraints' => array_values(array_filter([
                    Crud::PAGE_NEW === $pageName ? new NotBlank(message: 'Le mot de passe est obligatoire.') : null,
                    new Length(min: 10, minMessage: 'Au moins {{ limit }} caractères.'),
                ])),
            ])
            ->setHelp(Crud::PAGE_EDIT === $pageName ? 'Laisser vide pour conserver le mot de passe actuel.' : '')
            ->onlyOnForms();
    }
}
