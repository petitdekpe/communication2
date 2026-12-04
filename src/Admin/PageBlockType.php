<?php

namespace App\Admin;

use App\Entity\PageBlock;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * One box of a page ("Encadrés"), embedded in the page form.
 */
final class PageBlockType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, ['label' => 'Titre'])
            ->add('color', ChoiceType::class, ['label' => 'Couleur du filet', 'choices' => PageBlock::COLORS])
            ->add('position', IntegerType::class, ['label' => 'Ordre'])
            ->add('content', TextareaType::class, [
                'label' => 'Texte',
                'required' => false,
                'attr' => ['data-richtext' => '1', 'rows' => 6],
                'help' => 'Retours à la ligne, gras, listes et liens (vers une page du site : /ministere/missions par exemple).',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => PageBlock::class]);
    }
}
