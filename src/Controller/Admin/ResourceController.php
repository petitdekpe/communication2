<?php

namespace App\Controller\Admin;

use App\Admin\Definition\Field;
use App\Admin\Definition\ResourceDefinition;
use App\Admin\ResourceFormType;
use App\Admin\ResourceRegistry;
use App\Admin\UploadManager;
use App\Service\Pagination;
use Doctrine\DBAL\Exception\ForeignKeyConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * One controller for every section of the administration: list, detail, create, edit, delete.
 * What is shown and editable comes from the ResourceDefinition of the section.
 */
#[Route('/admin/{resource}', requirements: ['resource' => '[a-z][a-z-]*'])]
class ResourceController extends AbstractController
{
    private const CSRF = 'admin_action';

    public function __construct(
        private readonly ResourceRegistry $registry,
        private readonly EntityManagerInterface $entityManager,
        private readonly UploadManager $uploads,
        private readonly PropertyAccessorInterface $accessor,
    ) {
    }

    #[Route('', name: 'admin_resource_index', methods: ['GET'])]
    public function index(Request $request, string $resource): Response
    {
        $definition = $this->definition($resource);

        if ($definition->singleton) {
            return $this->redirectToRoute('admin_resource_edit', ['resource' => $resource, 'id' => ($definition->singleton)()->getId()]);
        }

        $views = array_keys($definition->views);
        $view = $request->query->getString('vue');
        $view = \in_array($view, $views, true) ? $view : ($views[0] ?? null);
        $terms = trim($request->query->getString('q'));

        $filters = [];
        foreach ($definition->fields as $field) {
            if ($field->filter) {
                $value = $request->query->getString('f_'.$field->name);
                $filters[$field->name] = \in_array($value, array_map('strval', $field->choices), true) ? $value : '';
            }
        }

        $items = Pagination::fromQuery(
            $this->query($definition, $view, $terms, $filters),
            $request->query->getInt('page', 1),
            $definition->perPage,
        );

        return $this->render('admin/resource/index.html.twig', [
            'def' => $definition,
            'items' => $items,
            'view' => $view,
            'q' => $terms,
            'filters' => $filters,
            'csrf' => self::CSRF,
        ]);
    }

    #[Route('/new', name: 'admin_resource_new', methods: ['GET', 'POST'])]
    public function new(Request $request, string $resource): Response
    {
        $definition = $this->definition($resource);
        if (!$definition->canCreate) {
            throw $this->createNotFoundException();
        }

        $record = $definition->factory ? ($definition->factory)() : new ($definition->entityClass)();

        return $this->handleForm($request, $definition, $record, 'new');
    }

    #[Route('/{id}/edit', name: 'admin_resource_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, string $resource, int $id): Response
    {
        $definition = $this->definition($resource);
        if (!$definition->canEdit && !$definition->singleton) {
            throw $this->createNotFoundException();
        }

        return $this->handleForm($request, $definition, $this->record($definition, $id), 'edit');
    }

    #[Route('/{id}', name: 'admin_resource_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(string $resource, int $id): Response
    {
        $definition = $this->definition($resource);
        if (!$definition->hasDetail) {
            return $this->redirectToRoute('admin_resource_edit', ['resource' => $resource, 'id' => $id]);
        }

        return $this->render('admin/resource/show.html.twig', [
            'def' => $definition,
            'record' => $this->record($definition, $id),
            'csrf' => self::CSRF,
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_resource_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, string $resource, int $id): Response
    {
        $definition = $this->definition($resource);
        $this->checkToken($request);
        if (!$definition->canDelete) {
            throw $this->createNotFoundException();
        }

        $record = $this->record($definition, $id);
        if ($definition->deleteGuard && $reason = ($definition->deleteGuard)($record)) {
            $this->addFlash('error', $reason);

            return $this->redirectToRoute('admin_resource_index', ['resource' => $resource]);
        }

        try {
            $this->entityManager->remove($record);
            $this->entityManager->flush();
            $this->addFlash('success', ucfirst($definition->singular).' supprimé(e).');
        } catch (ForeignKeyConstraintViolationException) {
            $this->addFlash('error', 'Suppression impossible : cet élément est encore utilisé ailleurs sur le site.');
        }

        return $this->redirectToRoute('admin_resource_index', ['resource' => $resource]);
    }

    /** Flips a yes/no field (published, handled...) straight from the list. */
    #[Route('/{id}/toggle/{field}', name: 'admin_resource_toggle', requirements: ['id' => '\d+', 'field' => '[A-Za-z]+'], methods: ['POST'])]
    public function toggle(Request $request, string $resource, int $id, string $field): Response
    {
        $definition = $this->definition($resource);
        $this->checkToken($request);

        $spec = $definition->field($field);
        if (!$spec || !$spec->toggle) {
            throw $this->createNotFoundException();
        }

        $record = $this->record($definition, $id);
        $this->accessor->setValue($record, $field, !$this->accessor->getValue($record, $field));
        $this->entityManager->flush();

        return $this->backTo($request, $this->generateUrl('admin_resource_index', ['resource' => $resource]));
    }

    #[Route('/export', name: 'admin_resource_export', methods: ['GET'])]
    public function export(string $resource): Response
    {
        $definition = $this->definition($resource);
        if (!$definition->exportable) {
            throw $this->createNotFoundException();
        }

        $columns = $definition->listFields();
        $query = $this->query($definition, null, '', []);

        $response = new StreamedResponse(function () use ($columns, $query): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, array_map(static fn (Field $f) => $f->label, $columns), ';', '"', '');
            foreach ($query->getQuery()->toIterable() as $record) {
                fputcsv($out, array_map(function (Field $f) use ($record): string {
                    $value = $this->accessor->getValue($record, $f->name);

                    return match (true) {
                        $value instanceof \DateTimeInterface => $value->format('Y-m-d H:i'),
                        \is_array($value) => implode(', ', $value),
                        default => (string) $value,
                    };
                }, $columns), ';', '"', '');
            }
            fclose($out);
        });
        $response->headers->set('Content-Type', 'text/csv; charset=UTF-8');
        $response->headers->set('Content-Disposition', HeaderUtils::makeDisposition(
            HeaderUtils::DISPOSITION_ATTACHMENT,
            $definition->key.'-'.date('Y-m-d').'.csv',
        ));

        return $response;
    }

    private function handleForm(Request $request, ResourceDefinition $definition, object $record, string $page): Response
    {
        $form = $this->createForm(ResourceFormType::class, $record, [
            'definition' => $definition,
            'page' => $page,
            'data_class' => $definition->entityClass,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid() && $definition->saveGuard && $refusal = ($definition->saveGuard)($record)) {
            [$name, $reason] = $refusal;
            $form->get($name)->addError(new FormError($reason));
            // Drop the refused values: the record may be the signed-in user, kept in the session.
            if ('edit' === $page) {
                $this->entityManager->refresh($record);
            }
        }

        if ($form->isSubmitted() && $form->isValid()) {
            foreach ($definition->formFields($page) as $field) {
                if (!\in_array($field->type, ['image', 'file'], true)) {
                    continue;
                }
                $remove = $form->has($field->name.'__remove') && (bool) $form->get($field->name.'__remove')->getData();
                $this->uploads->handle($record, $field, $form->get($field->name)->getData(), $remove);
            }

            // Read before flushing: it is replaced by the new values afterwards.
            $former = 'edit' === $page ? $this->entityManager->getUnitOfWork()->getOriginalEntityData($record) : [];

            if ('new' === $page) {
                $this->entityManager->persist($record);
            }
            $this->entityManager->flush();

            $this->addFlash('success', $definition->singleton ? 'Paramètres enregistrés.' : ucfirst($definition->singular).('new' === $page ? ' créé(e).' : ' enregistré(e).'));
            if ('edit' === $page && $definition->afterSave && $flash = ($definition->afterSave)($record, $former)) {
                $this->addFlash(...$flash);
            }

            return $definition->singleton
                ? $this->redirectToRoute('admin_resource_edit', ['resource' => $definition->key, 'id' => $record->getId()])
                : $this->redirectToRoute('admin_resource_index', ['resource' => $definition->key]);
        }

        return $this->render('admin/resource/form.html.twig', [
            'def' => $definition,
            'form' => $form,
            'record' => $record,
            'page' => $page,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }

    /** @param array<string, string> $filters */
    private function query(ResourceDefinition $definition, ?string $view, string $terms, array $filters): QueryBuilder
    {
        $qb = $this->entityManager->createQueryBuilder()->select('e')->from($definition->entityClass, 'e');

        foreach ($definition->scope as $property => $value) {
            $qb->andWhere('e.'.$property.' = :scope_'.$property)->setParameter('scope_'.$property, $value);
        }

        $criteria = null !== $view ? ($definition->views[$view] ?? null) : null;
        if ($criteria instanceof \Closure) {
            $criteria($qb);
        } elseif (\is_array($criteria)) {
            foreach ($criteria as $property => $value) {
                $qb->andWhere('e.'.$property.' = :view_'.$property)->setParameter('view_'.$property, $value);
            }
        }

        foreach ($filters as $property => $value) {
            if ('' !== $value) {
                $qb->andWhere('e.'.$property.' = :filter_'.$property)->setParameter('filter_'.$property, $value);
            }
        }

        if ('' !== $terms && $definition->searchFields) {
            $or = $qb->expr()->orX();
            foreach ($definition->searchFields as $property) {
                $or->add('e.'.$property.' LIKE :terms');
            }
            $qb->andWhere($or)->setParameter('terms', '%'.addcslashes($terms, '%_').'%');
        }

        foreach ($definition->sort as $property => $direction) {
            $qb->addOrderBy('e.'.$property, $direction);
        }

        return $qb;
    }

    private function definition(string $resource): ResourceDefinition
    {
        $definition = $this->registry->get($resource) ?? throw $this->createNotFoundException();
        $this->denyAccessUnlessGranted($definition->role);

        return $definition;
    }

    private function record(ResourceDefinition $definition, int $id): object
    {
        $qb = $this->entityManager->createQueryBuilder()->select('e')->from($definition->entityClass, 'e')
            ->where('e.id = :id')->setParameter('id', $id);
        foreach ($definition->scope as $property => $value) {
            $qb->andWhere('e.'.$property.' = :scope_'.$property)->setParameter('scope_'.$property, $value);
        }

        return $qb->getQuery()->getOneOrNullResult() ?? throw $this->createNotFoundException();
    }

    private function checkToken(Request $request): void
    {
        if (!$this->isCsrfTokenValid(self::CSRF, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }
    }

    /** Back to the page the action came from, if it is a page of this site. */
    private function backTo(Request $request, string $fallback): RedirectResponse
    {
        $referer = (string) $request->headers->get('referer');

        return $this->redirect(str_starts_with($referer, $request->getSchemeAndHttpHost().'/') ? $referer : $fallback);
    }
}
