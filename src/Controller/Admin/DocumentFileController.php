<?php

namespace App\Controller\Admin;

use App\Admin\UploadStorage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Lets the editors open a document file even when it is not published (and therefore not public).
 * Protected by the ^/admin access rule.
 */
class DocumentFileController extends AbstractController
{
    #[Route('/admin/fichiers/documents/{name}', name: 'admin_document_file', requirements: ['name' => '[A-Za-z0-9_][A-Za-z0-9._-]*'], methods: ['GET'])]
    public function __invoke(string $name, UploadStorage $storage): BinaryFileResponse
    {
        $path = $storage->locate('documents', $name) ?? throw $this->createNotFoundException();

        $response = new BinaryFileResponse($path);
        $response->setContentDisposition(
            str_ends_with($name, '.pdf') ? ResponseHeaderBag::DISPOSITION_INLINE : ResponseHeaderBag::DISPOSITION_ATTACHMENT,
            $name,
        );
        $response->setPrivate();
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}
