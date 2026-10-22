<?php

namespace App\Form;

use App\Entity\ContactMessage;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\IsTrue;

class ContactType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('subject', ChoiceType::class, [
                'label' => 'Objet de la demande',
                'choices' => array_combine(ContactMessage::SUBJECTS, ContactMessage::SUBJECTS),
            ])
            ->add('fullName', TextType::class, ['label' => 'Nom complet'])
            ->add('email', EmailType::class, ['label' => 'Adresse e-mail'])
            ->add('message', TextareaType::class, ['label' => 'Message', 'attr' => ['rows' => 5]])
            ->add('consent', CheckboxType::class, [
                'mapped' => false,
                'label' => "J'accepte que mes données personnelles soient traitées pour la gestion de ma demande, conformément à la loi en vigueur au Bénin.",
                'constraints' => [new IsTrue(message: 'Votre consentement est requis.')],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => ContactMessage::class]);
    }
}
