<?php

namespace App\Admin;

use App\Entity\Article;
use App\Entity\Document;
use App\Entity\MediaItem;
use App\Entity\MediaSector;
use App\Entity\Project;
use App\Entity\SiteSettings;
use App\Entity\Structure;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Decides where an uploaded file lives. public/uploads/ only holds what visitors may download:
 *  - the file of an unpublished document is kept in <private>/documents/ until it is published again;
 *  - a file no record uses any more (replaced, removed, record deleted) goes to <private>/_retires/.
 * Nothing is ever erased: the technical team can recover a file, or delete it for good.
 */
final class UploadStorage
{
    /** Entity => [property holding a file name => folder of public/uploads/]. */
    public const FIELDS = [
        Article::class => ['image' => 'articles'],
        Document::class => ['file' => 'documents'],
        MediaItem::class => ['thumbnail' => 'media'],
        MediaSector::class => ['image' => 'sectors'],
        Project::class => ['image' => 'projects'],
        SiteSettings::class => ['heroImage' => 'site', 'ministerPhoto' => 'site'],
        Structure::class => ['logo' => 'structures'],
    ];

    private const RETIRED = '_retires';

    public function __construct(
        #[Autowire('%kernel.project_dir%/public/uploads')]
        private readonly string $publicDir,
        #[Autowire('%app.private_uploads_dir%')]
        private readonly string $privateDir,
        private readonly Filesystem $filesystem,
    ) {
    }

    /**
     * Puts a file where the content of the database says it belongs.
     *
     * @return bool whether the file had to move (or would have, with $dryRun)
     */
    public function reconcile(EntityManagerInterface $entityManager, string $folder, string $name, bool $dryRun = false): bool
    {
        $from = $this->locate($folder, $name);
        if (null === $from) {
            return false;
        }

        $to = match (true) {
            !$this->isUsed($entityManager, $folder, $name) => $this->privateDir.'/'.self::RETIRED,
            'documents' === $folder && 0 === $entityManager->getRepository(Document::class)->count(['file' => $name, 'isPublished' => true]) => $this->privateDir,
            default => $this->publicDir,
        }.'/'.$folder.'/'.$name;

        if ($from === $to) {
            return false;
        }
        if (!$dryRun) {
            $this->filesystem->mkdir(\dirname($to));
            $this->filesystem->rename($from, $to, true);
        }

        return true;
    }

    private function isUsed(EntityManagerInterface $entityManager, string $folder, string $name): bool
    {
        foreach (self::FIELDS as $class => $fields) {
            foreach ($fields as $property => $fieldFolder) {
                if ($fieldFolder === $folder && $entityManager->getRepository($class)->count([$property => $name]) > 0) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Path of a file still in use, published or not. */
    public function locate(string $folder, string $name): ?string
    {
        if (!$this->isLocalName($name)) {
            return null;
        }

        foreach ([$this->publicDir, $this->privateDir] as $base) {
            $path = $base.'/'.$folder.'/'.$name;
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /** @return list<string> */
    public function filesIn(string $folder, bool $private = false): array
    {
        $directory = ($private ? $this->privateDir : $this->publicDir).'/'.$folder;
        if (!is_dir($directory)) {
            return [];
        }

        return array_values(array_filter(
            scandir($directory) ?: [],
            fn (string $name) => $this->isLocalName($name) && is_file($directory.'/'.$name),
        ));
    }

    /** A plain file name of ours: no path, no external URL, no hidden file. */
    private function isLocalName(string $name): bool
    {
        return '' !== $name && '.' !== $name[0] && !str_contains($name, '/') && !str_contains($name, '\\');
    }
}
