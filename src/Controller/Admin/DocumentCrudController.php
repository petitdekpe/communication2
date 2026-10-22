<?php

namespace App\Controller\Admin;

use App\Entity\Document;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FileField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** @extends AbstractCrudController<Document> */
class DocumentCrudController extends AbstractCrudController
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads/documents')]
        private readonly string $uploadDir,
    ) {
    }

    public static function getEntityFqcn(): string
    {
        return Document::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('document')
            ->setEntityLabelInPlural('Documents')
            ->setPageTitle(Crud::PAGE_INDEX, 'Textes et documents officiels')
            ->setDefaultSort(['publishedAt' => 'DESC'])
            ->setSearchFields(['title', 'description', 'type']);
    }

    public function configureFilters(Filters $filters): Filters
    {
        return $filters->add('type')->add('publishedAt')->add('isPublished');
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('title', 'Titre');
        yield ChoiceField::new('type', 'Type')->setChoices(array_combine(Document::TYPES, Document::TYPES));
        yield DateField::new('publishedAt', 'Date de publication');
        yield FileField::new('file', 'Fichier')
            ->setBasePath('uploads/documents')
            ->setUploadDir('public/uploads/documents')
            ->setUploadedFileNamePattern('[slug]-[randomhash].[extension]')
            ->mimeTypes('application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,application/vnd.ms-excel,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/zip')
            ->maxSize('40M')
            ->setHelp('PDF de préférence (Word, Excel ou ZIP acceptés), 40 Mo maximum.');
        yield IntegerField::new('fileSize', 'Taille')
            ->formatValue(fn (?int $value) => $value ? number_format($value / 1048576, 1, ',', ' ').' Mo' : '')
            ->hideOnForm();
        yield TextareaField::new('description', 'Description')->hideOnIndex();
        yield BooleanField::new('isPublished', 'Publié')->renderAsSwitch();
    }

    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->updateFileSize($entityInstance);
        parent::persistEntity($entityManager, $entityInstance);
    }

    public function updateEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        $this->updateFileSize($entityInstance);
        parent::updateEntity($entityManager, $entityInstance);
    }

    private function updateFileSize(Document $document): void
    {
        $path = $document->getFile() ? $this->uploadDir.'/'.$document->getFile() : null;
        $document->setFileSize($path && is_file($path) ? filesize($path) : null);
    }
}
