<?php

namespace App\Controller\Admin;

use App\Entity\NewsletterSubscriber;
use App\Repository\NewsletterSubscriberRepository;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\EmailField;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** @extends AbstractCrudController<NewsletterSubscriber> */
class NewsletterSubscriberCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return NewsletterSubscriber::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('abonné')
            ->setEntityLabelInPlural('Abonnés newsletter')
            ->setDefaultSort(['createdAt' => 'DESC'])
            ->setSearchFields(['email']);
    }

    public function configureActions(Actions $actions): Actions
    {
        $export = Action::new('exportCsv', 'Exporter (CSV)', 'fa fa-file-csv')
            ->linkToCrudAction('exportCsv')
            ->createAsGlobalAction();

        return $actions
            ->add(Crud::PAGE_INDEX, $export)
            ->disable(Action::EDIT);
    }

    public function configureFields(string $pageName): iterable
    {
        yield EmailField::new('email', 'Adresse e-mail');
        yield DateTimeField::new('createdAt', 'Inscrit le')->hideOnForm();
    }

    #[AdminRoute('/export', name: 'export_csv', options: ['methods' => ['GET']])]
    public function exportCsv(NewsletterSubscriberRepository $subscribers): StreamedResponse
    {
        $response = new StreamedResponse(static function () use ($subscribers): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, ['email', 'date_inscription'], ';', '"', '');
            foreach ($subscribers->findBy([], ['createdAt' => 'ASC']) as $subscriber) {
                fputcsv($out, [$subscriber->getEmail(), $subscriber->getCreatedAt()?->format('Y-m-d H:i')], ';', '"', '');
            }
            fclose($out);
        });
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_ATTACHMENT,
            'abonnes-newsletter-'.date('Y-m-d').'.csv',
        ));

        return $response;
    }
}
