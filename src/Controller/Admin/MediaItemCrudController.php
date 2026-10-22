<?php

namespace App\Controller\Admin;

use App\Entity\MediaItem;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\UrlField;

/** @extends AbstractCrudController<MediaItem> */
class MediaItemCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return MediaItem::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('média')
            ->setEntityLabelInPlural('Médiathèque')
            ->setDefaultSort(['publishedAt' => 'DESC'])
            ->setSearchFields(['title']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('type')->add('publishedAt');
    }

    public function configureFields(string $pageName): iterable
    {
        yield UploadFields::image('thumbnail', 'Vignette', 'media');
        yield TextField::new('title', 'Titre');
        yield ChoiceField::new('type', 'Type')
            ->setChoices(MediaItem::TYPES)
            ->renderAsBadges(['video' => 'danger', 'photo' => 'success', 'audio' => 'warning']);
        yield DateField::new('publishedAt', 'Date');
        yield TextField::new('meta', 'Durée / nombre')->setHelp('Ex. : « 45:20 » pour une vidéo, « 12 photos » pour un album.');
        yield UrlField::new('url', 'Lien externe')->setHelp('YouTube, Facebook, SoundCloud, album en ligne... Sans lien, la vignette est ouverte en grand.')->hideOnIndex();
        yield BooleanField::new('isPublished', 'Publié')->renderAsSwitch();
    }
}
