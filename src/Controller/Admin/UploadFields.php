<?php

namespace App\Controller\Admin;

use App\Twig\Icons;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ImageField;

/**
 * Field factories shared by the CRUD controllers.
 */
final class UploadFields
{
    public static function image(string $property, string $label, string $folder): ImageField
    {
        return ImageField::new($property, $label)
            ->setBasePath('uploads/'.$folder)
            ->setUploadDir('public/uploads/'.$folder)
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')
            ->maxSize('8M')
            ->mimeTypes('image/jpeg,image/png,image/webp,image/gif')
            ->setHelp('JPG, PNG ou WebP, 8 Mo maximum.');
    }

    public static function icon(string $property = 'icon'): ChoiceField
    {
        $names = array_keys(Icons::PATHS);

        return ChoiceField::new($property, 'Icône')
            ->setChoices(array_combine($names, $names))
            ->setHelp('Pictogramme affiché dans la pastille ronde.');
    }
}
