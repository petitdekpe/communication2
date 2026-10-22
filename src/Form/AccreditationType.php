<?php

namespace App\Form;

use App\Entity\AccreditationRequest;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\IsTrue;

class AccreditationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('fullName', TextType::class, ['label' => 'Nom complet'])
            ->add('mediaOutlet', TextType::class, ['label' => 'Organe de presse'])
            ->add('jobTitle', TextType::class, ['label' => 'Fonction', 'required' => false, 'attr' => ['placeholder' => 'Journaliste, reporter, caméraman...']])
            ->add('pressCardNumber', TextType::class, ['label' => 'N° de carte de presse', 'required' => false])
            ->add('email', EmailType::class, ['label' => 'Adresse e-mail'])
            ->add('phone', TelType::class, ['label' => 'Téléphone'])
            ->add('eventName', TextType::class, ['label' => 'Événement concerné', 'attr' => ['placeholder' => 'Ex. : Briefing de presse hebdomadaire du Gouvernement']])
            ->add('message', TextareaType::class, ['label' => 'Informations complémentaires', 'required' => false, 'attr' => ['rows' => 4]])
            ->add('consent', CheckboxType::class, [
                'mapped' => false,
                'label' => "Je certifie l'exactitude des informations fournies et j'accepte leur traitement pour l'instruction de ma demande.",
                'constraints' => [new IsTrue(message: 'Votre consentement est requis.')],
            ])
        ;
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => AccreditationRequest::class]);
    }
}
