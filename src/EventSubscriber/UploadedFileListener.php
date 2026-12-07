<?php

namespace App\EventSubscriber;

use App\Admin\UploadStorage;
use App\Entity\Document;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;

/**
 * Keeps uploaded files in step with the database, whatever the change comes from
 * (form, publish switch, deletion). Files only move once the change is committed.
 */
#[AsDoctrineListener(event: Events::onFlush)]
#[AsDoctrineListener(event: Events::postFlush)]
final class UploadedFileListener
{
    /** @var array<string, array{string, string}> files to check: key => [folder, name] */
    private array $touched = [];

    public function __construct(private readonly UploadStorage $storage)
    {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $entityManager = $args->getObjectManager();
        $unitOfWork = $entityManager->getUnitOfWork();
        $this->touched = [];

        $entities = [
            ...$unitOfWork->getScheduledEntityInsertions(),
            ...$unitOfWork->getScheduledEntityUpdates(),
            ...$unitOfWork->getScheduledEntityDeletions(),
        ];

        foreach ($entities as $entity) {
            $metadata = $entityManager->getClassMetadata($entity::class);
            $changes = $unitOfWork->getEntityChangeSet($entity);
            $publicationChanged = Document::class === $metadata->getName() && isset($changes['isPublished']);

            foreach (UploadStorage::FIELDS[$metadata->getName()] ?? [] as $property => $folder) {
                $current = $metadata->getFieldValue($entity, $property);

                if (isset($changes[$property])) {
                    $this->touch($folder, $changes[$property][0]);
                    $this->touch($folder, $changes[$property][1]);
                }
                if ($publicationChanged || $unitOfWork->isScheduledForInsert($entity) || $unitOfWork->isScheduledForDelete($entity)) {
                    $this->touch($folder, $current);
                }
            }
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        $touched = $this->touched;
        $this->touched = [];

        foreach ($touched as [$folder, $name]) {
            $this->storage->reconcile($args->getObjectManager(), $folder, $name);
        }
    }

    private function touch(string $folder, mixed $name): void
    {
        if (\is_string($name) && '' !== $name) {
            $this->touched[$folder.'/'.$name] = [$folder, $name];
        }
    }
}
