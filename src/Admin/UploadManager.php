<?php

namespace App\Admin;

use App\Admin\Definition\Field;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * Stores files sent from the admin in public/uploads/<folder>/ under a random name and keeps the entity in sync.
 * Files that are replaced or removed are moved out of the public folder by UploadStorage.
 */
final class UploadManager
{
    /** Extensions that must never end up in the uploads folder, whatever the detected type. */
    private const FORBIDDEN = ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'php8', 'pl', 'py', 'cgi', 'sh', 'exe', 'js', 'html', 'htm', 'svg', 'htaccess'];

    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
        private readonly PropertyAccessorInterface $accessor,
    ) {
    }

    public function handle(object $entity, Field $field, ?UploadedFile $file, bool $remove): void
    {
        $current = $this->accessor->getValue($entity, $field->name);

        if ($file instanceof UploadedFile) {
            $extension = strtolower((string) $file->guessExtension());
            if ('' === $extension || \in_array($extension, self::FORBIDDEN, true)) {
                throw new \RuntimeException('Type de fichier refusé.');
            }

            $base = (new AsciiSlugger('fr'))->slug(pathinfo($file->getClientOriginalName(), \PATHINFO_FILENAME))->lower()->truncate(60, '', false)->toString() ?: 'fichier';
            $name = $base.'-'.bin2hex(random_bytes(6)).'.'.$extension;
            $size = $file->getSize();
            $file->move($this->directory($field->folder), $name);

            $this->accessor->setValue($entity, $field->name, $name);
            if ($field->sizeProperty) {
                $this->accessor->setValue($entity, $field->sizeProperty, $size ?: null);
            }

            return;
        }

        if ($remove && $current) {
            $this->accessor->setValue($entity, $field->name, null);
            if ($field->sizeProperty) {
                $this->accessor->setValue($entity, $field->sizeProperty, null);
            }
        }
    }

    private function directory(?string $folder): string
    {
        $directory = $this->projectDir.'/public/uploads/'.$folder;
        if (!is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        return $directory;
    }
}
