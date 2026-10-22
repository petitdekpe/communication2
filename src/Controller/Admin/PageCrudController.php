<?php

namespace App\Controller\Admin;

use App\Entity\Page;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\SlugField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextEditorField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/** @extends AbstractCrudController<Page> */
class PageCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Page::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('page')
            ->setEntityLabelInPlural('Pages')
            ->setPageTitle(Crud::PAGE_INDEX, 'Pages éditoriales')
            ->setHelp(Crud::PAGE_INDEX, 'Rubrique « Le ministère » : « ministere » (Présentation), « ministre » (message de la Ministre ; le titre affiché est son nom, défini dans Apparence et couleurs → La ministre), « missions » et « organisation ». Rubrique « Notre action » : « actions » et « domaines-intervention » (les cartes se gèrent dans Institution → Nos actions / Domaines d\'intervention). Les autres pages sont accessibles à l\'adresse /page/slug.')
            ->setDefaultSort(['title' => 'ASC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $view = Action::new('view', 'Voir sur le site', 'fa fa-eye')
            ->linkToUrl(fn (Page $page) => match ($page->getSlug()) {
                'ministere' => $this->generateUrl('app_ministry'),
                'ministre' => $this->generateUrl('app_minister'),
                'missions' => $this->generateUrl('app_missions'),
                'organisation' => $this->generateUrl('app_organisation'),
                'actions' => $this->generateUrl('app_actions'),
                'domaines-intervention' => $this->generateUrl('app_domains'),
                'projets' => $this->generateUrl('app_projects'),
                default => $this->generateUrl('app_page', ['slug' => $page->getSlug()]),
            })
            ->setHtmlAttributes(['target' => '_blank']);

        return $actions->add(Crud::PAGE_INDEX, $view)->add(Crud::PAGE_EDIT, $view);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('title', 'Titre');
        yield SlugField::new('slug', 'Adresse (slug)')->setTargetFieldName('title');
        yield TextField::new('kicker', 'Sous-titre')
            ->setHelp('Pages « actions » et « domaines-intervention » : titre de section affiché au-dessus des cartes (ex. « Agir sur le secteur, avec ses acteurs »).')
            ->hideOnIndex();
        yield TextareaField::new('intro', 'Introduction')->hideOnIndex();
        yield TextEditorField::new('content', 'Contenu')->hideOnIndex();
        yield TextareaField::new('quote', 'Citation')->setHelp('Affichée en exergue en fin de page (facultatif).')->hideOnIndex();
        yield TextField::new('metaDescription', 'Description pour les moteurs de recherche')->hideOnIndex();
        yield CollectionField::new('blocks', 'Encadrés')
            ->useEntryCrudForm(PageBlockCrudController::class)
            ->setEntryIsComplex()
            ->setHelp('Blocs avec un filet de couleur affichés côte à côte après le contenu (ex. « Notre cap », « Comment fonctionne le Ministère ? »).')
            ->onlyOnForms();
    }
}
