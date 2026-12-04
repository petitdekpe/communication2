<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    public function boot(): void
    {
        // Un APP_SECRET vide rend prévisibles les cookies « se souvenir de moi » et les jetons CSRF.
        if ('prod' === $this->environment && '' === trim((string) ($_SERVER['APP_SECRET'] ?? $_ENV['APP_SECRET'] ?? ''))) {
            throw new \LogicException("APP_SECRET est vide : définissez une valeur aléatoire d'au moins 32 caractères dans l'environnement du serveur (ex. : php -r \"echo bin2hex(random_bytes(32));\").");
        }

        parent::boot();
    }
}
