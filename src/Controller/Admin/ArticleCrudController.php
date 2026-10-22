<?php

namespace App\Controller\Admin;

use App\Entity\Article;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Article> */
class ArticleCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Article::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('actualité')
            ->setEntityLabelInPlural('Actualités')
            ->setPageTitle(Crud::PAGE_INDEX, 'Actualités et communiqués')
            ->setDefaultSort(['publishedAt' => 'DESC'])
            ->setSearchFields(['title', 'excerpt', 'content']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $view = Action::new('view', 'Voir sur le site', 'fa fa-eye')
            ->linkToUrl(fn (Article $article) => $this->generateUrl('app_news_show', ['slug' => $article->getSlug()]))
            ->setHtmlAttributes(['target' => '_blank']);

        return $actions
            ->add(Crud::PAGE_INDEX, $view)
            ->add(Crud::PAGE_EDIT, $view);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('category')->add('isPublished')->add('isFeatured')->add('publishedAt');
    }

    public function configureFields(string $pageName): iterable
    {
        yield FormField::addColumn(8);
        yield FormField::addFieldset('Contenu');
        yield TextField::new('title', 'Titre');
        yield SlugField::new('slug', 'Adresse (slug)')->setTargetFieldName('title')->hideOnIndex();
        yield TextareaField::new('excerpt', 'Chapô')->setHelp('Résumé affiché dans les listes et en introduction.')->hideOnIndex();
        yield TextEditorField::new('content', 'Texte')->hideOnIndex();

        yield FormField::addColumn(4);
        yield FormField::addFieldset('Publication');
        yield ChoiceField::new('category', 'Catégorie')
            ->setChoices(array_combine(Article::CATEGORIES, Article::CATEGORIES))
            ->renderAsBadges(['Communiqué' => 'danger', 'Dossier' => 'info', 'Annonce' => 'warning']);
        yield DateTimeField::new('publishedAt', 'Date de publication');
        yield BooleanField::new('isPublished', 'Publié')->renderAsSwitch();
        yield BooleanField::new('isFeatured', 'À la une')->setHelp("Affiché en grand sur la page d'accueil.");

        yield FormField::addFieldset('Illustration');
        yield UploadFields::image('image', 'Image', 'articles');
        yield TextField::new('imageCaption', 'Légende / crédit')->hideOnIndex();

        yield FormField::addFieldset('Documents associés');
        yield AssociationField::new('documents', 'Documents à télécharger')
            ->setFormTypeOption('by_reference', false)
            ->autocomplete()
            ->hideOnIndex();
    }
}
