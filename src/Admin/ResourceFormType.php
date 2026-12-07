<?php

namespace App\Admin;

use App\Admin\Definition\Field;
use App\Admin\Definition\ResourceDefinition;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\PasswordType;
use Symfony\Component\Form\Extension\Core\Type\RepeatedType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\UrlType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormEvent;
use Symfony\Component\Form\FormEvents;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;
use Symfony\Component\Validator\Constraints\File;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * Builds the form of any admin resource from its definition.
 */
final class ResourceFormType extends AbstractType
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PropertyAccessorInterface $accessor,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var ResourceDefinition $definition */
        $definition = $options['definition'];
        $page = $options['page'];

        foreach ($definition->formFields($page) as $field) {
            $this->addField($builder, $field, $page);

            // An optional address left empty is built from the title, before validation runs.
            if ('slug' === $field->type && !$field->required) {
                $builder->addEventListener(
                    FormEvents::POST_SUBMIT,
                    fn (FormEvent $event) => $this->fillSlug($event->getData(), $field),
                    10,
                );
            }
        }
    }

    /** Two records may share a title: the second one gets "-2", then "-3"... */
    private function fillSlug(object $record, Field $field): void
    {
        $source = (string) $this->accessor->getValue($record, $field->slugFrom);
        if ($this->accessor->getValue($record, $field->name) || '' === $source) {
            return;
        }

        $base = (new AsciiSlugger('fr'))->slug($source)->lower()->truncate(200, '', false)->toString() ?: 'page';
        $repository = $this->entityManager->getRepository($record::class);

        for ($slug = $base, $suffix = 2; ($other = $repository->findOneBy([$field->name => $slug])) && $other !== $record; ++$suffix) {
            $slug = $base.'-'.$suffix;
        }

        $this->accessor->setValue($record, $field->name, $slug);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setRequired(['definition', 'page'])
            ->setAllowedValues('page', ['new', 'edit'])
            ->setDefaults(['attr' => ['novalidate' => 'novalidate']]);
    }

    public function getBlockPrefix(): string
    {
        return 'resource';
    }

    private function addField(FormBuilderInterface $builder, Field $field, string $page): void
    {
        $options = [
            'label' => $field->label,
            'help' => $field->help,
            'required' => $field->required,
            'attr' => $field->attr,
        ];
        if ($field->lockedOnEdit && 'edit' === $page) {
            $options['disabled'] = true;
        }

        switch ($field->type) {
            case 'text':
            case 'slug':
            case 'hex':
                $builder->add($field->name, TextType::class, $options);
                break;

            case 'textarea':
                $options['attr'] += ['rows' => 4];
                $builder->add($field->name, TextareaType::class, $options);
                break;

            case 'richtext':
                $options['attr'] += ['data-richtext' => '1', 'rows' => 8];
                $builder->add($field->name, TextareaType::class, $options);
                break;

            case 'integer':
                $builder->add($field->name, IntegerType::class, $options);
                break;

            case 'boolean':
                $options['required'] = false;
                $builder->add($field->name, CheckboxType::class, $options);
                break;

            case 'date':
                $builder->add($field->name, DateType::class, $options + ['widget' => 'single_text', 'input' => 'datetime_immutable']);
                break;

            case 'datetime':
                $builder->add($field->name, DateTimeType::class, $options + ['widget' => 'single_text', 'input' => 'datetime_immutable']);
                break;

            case 'choice':
            case 'icon':
                $builder->add($field->name, ChoiceType::class, $options + [
                    'choices' => $field->choices,
                    'multiple' => $field->multiple,
                    'expanded' => $field->multiple,
                    'placeholder' => !$field->multiple && !$field->required ? '—' : false,
                ]);
                break;

            case 'email':
                $builder->add($field->name, EmailType::class, $options);
                break;

            case 'tel':
                $builder->add($field->name, TelType::class, $options);
                break;

            case 'url':
                $builder->add($field->name, UrlType::class, $options + ['default_protocol' => null]);
                break;

            case 'image':
            case 'file':
                $builder->add($field->name, FileType::class, [
                    'label' => $field->label,
                    'help' => $field->help,
                    'required' => false,
                    'mapped' => false,
                    'attr' => ['accept' => implode(',', $field->mimeTypes), 'data-preview' => 'image' === $field->type ? '1' : '0'],
                    'constraints' => [new File(
                        maxSize: $field->maxSize,
                        mimeTypes: $field->mimeTypes,
                        mimeTypesMessage: 'Ce type de fichier n\'est pas accepté.',
                        maxSizeMessage: 'Ce fichier est trop volumineux ({{ size }} {{ suffix }}). Maximum : {{ limit }} {{ suffix }}.',
                    )],
                ]);
                if ('edit' === $page) {
                    $builder->add($field->name.'__remove', CheckboxType::class, [
                        'label' => 'Supprimer le fichier actuel',
                        'required' => false,
                        'mapped' => false,
                    ]);
                }
                break;

            case 'relation':
                $labelProperty = $field->relationLabel;
                $builder->add($field->name, EntityType::class, $options + [
                    'class' => $field->relationClass,
                    'choice_label' => $labelProperty,
                    'multiple' => true,
                    'expanded' => true,
                    'by_reference' => false,
                    'query_builder' => static fn (EntityRepository $repository) => $repository->createQueryBuilder('r')->orderBy('r.id', 'DESC'),
                ]);
                break;

            case 'collection':
                $builder->add($field->name, CollectionType::class, $options + [
                    'entry_type' => $field->entryType,
                    'allow_add' => true,
                    'allow_delete' => true,
                    'by_reference' => false,
                    'delete_empty' => false,
                    'prototype' => true,
                    'required' => false,
                ]);
                break;

            case 'password':
                $isNew = 'new' === $page;
                $builder->add($field->name, RepeatedType::class, [
                    'type' => PasswordType::class,
                    'mapped' => false,
                    'required' => $isNew,
                    'invalid_message' => 'Les deux mots de passe ne correspondent pas.',
                    'first_options' => [
                        'label' => $isNew ? 'Mot de passe' : 'Nouveau mot de passe',
                        'help' => $field->help,
                        'hash_property_path' => 'password',
                        'attr' => ['autocomplete' => 'new-password'],
                    ],
                    'second_options' => ['label' => 'Confirmation', 'attr' => ['autocomplete' => 'new-password']],
                    'constraints' => array_values(array_filter([
                        $isNew ? new NotBlank(message: 'Le mot de passe est obligatoire.') : null,
                        new Length(min: 10, minMessage: 'Au moins {{ limit }} caractères.'),
                    ])),
                ]);
                break;
        }
    }
}
