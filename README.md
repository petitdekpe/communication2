# Portail du Ministère de la Communication (Bénin)

Site institutionnel en Symfony 7.4 + MySQL, avec une administration EasyAdmin 5.

## Installation

```bash
composer install
# Base MySQL : adapter DATABASE_URL dans .env.local
#   DATABASE_URL="mysql://root:@127.0.0.1:3306/ministere_communication?serverVersion=9.1.0&charset=utf8mb4"
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate -n
php bin/console doctrine:fixtures:load -n      # contenu de démonstration (efface la base)
php bin/console tailwind:build                  # ou tailwind:build --watch pendant le développement
symfony serve -d
```

Sans les fixtures, créez un compte avec `php bin/console app:create-user email@exemple.bj "Nom complet"`
(ajouter `--editor` pour un compte limité aux contenus).

## Accès

- Site public : `/`
- Administration : `/admin` (connexion sur `/connexion`)
- Compte créé par les fixtures : `admin@communication.gouv.bj` / `ChangezMoi2026!` (à changer immédiatement)

## Administration

| Menu | Contenu |
|---|---|
| Actualités | Actualités, communiqués, dossiers ; « À la une » alimente le grand visuel de l'accueil |
| Textes et documents | Lois, décrets, rapports… (fichiers PDF téléchargeables, filtres par type et année) |
| Agenda, Médiathèque, Programmes et projets | Contenus des rubriques correspondantes |
| Pages | Le ministère, La ministre, mentions légales, données personnelles, accessibilité |
| Missions, Structures, Secteur des médias, Chiffres clés | Blocs institutionnels |
| Messages, Accréditations, Abonnés newsletter | Demandes reçues via le site (export CSV des abonnés) |
| Apparence et couleurs | Les 6 couleurs du site, palette de la charte du ministère avec aperçu, textes de l'accueil, portrait de la ministre, coordonnées |
| Utilisateurs | Comptes administrateurs et éditeurs (réservé aux administrateurs) |

Les couleurs choisies sont injectées en variables CSS (`--color-primary`, `--color-accent`, …) dans
`templates/base.html.twig` et pilotent tout le thème Tailwind (`assets/styles/app.css`) ; la couleur
principale est aussi appliquée à l'interface d'administration.

## Fichiers

- Logo : `public/logo-mcm.png`, favicon : `public/favic-mcm.png`
- Fichiers envoyés depuis l'admin : `public/uploads/` (non versionné)
