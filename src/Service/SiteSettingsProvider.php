<?php

namespace App\Service;

use App\Entity\SiteSettings;
use App\Repository\SiteSettingsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\Service\ResetInterface;

/**
 * Loads the single SiteSettings row once per request.
 */
class SiteSettingsProvider implements ResetInterface
{
    private ?SiteSettings $settings = null;

    public function __construct(
        private readonly SiteSettingsRepository $repository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function get(): SiteSettings
    {
        if (null === $this->settings) {
            try {
                $this->settings = $this->repository->findOneBy([], ['id' => 'ASC']);
            } catch (\Throwable) {
                // Database unavailable (fresh install, error page): fall back to defaults.
            }
            $this->settings ??= new SiteSettings();
        }

        return $this->settings;
    }

    /**
     * Returns the persisted settings row, creating it with default values if needed.
     */
    public function getOrCreate(): SiteSettings
    {
        $settings = $this->get();
        if (null === $settings->getId()) {
            $this->entityManager->persist($settings);
            $this->entityManager->flush();
        }

        return $settings;
    }

    public function reset(): void
    {
        $this->settings = null;
    }
}
