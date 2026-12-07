# Portail du Ministère de la Communication (Bénin)

Site institutionnel en Symfony 7.4 + MySQL, avec une administration sur mesure (Symfony + Twig, sans EasyAdmin).

## Installation

```bash
composer install
# Base MySQL : adapter DATABASE_URL dans .env.local
#   DATABASE_URL="mysql://utilisateur:mot_de_passe@127.0.0.1:3306/ministere_communication?serverVersion=9.1.0&charset=utf8mb4"
# Définir aussi APP_SECRET (32 caractères aléatoires) dans .env.local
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
- Compte créé par les fixtures : `admin@communication.gouv.bj`, avec un mot de passe aléatoire inconnu.
  Définissez le vôtre : `php bin/console app:create-user admin@communication.gouv.bj "Administrateur"`
  (ou `FIXTURES_ADMIN_PASSWORD=...` avant `doctrine:fixtures:load`, 10 caractères minimum).
  Ne chargez jamais les fixtures en production.

## Administration

| Menu | Contenu |
|---|---|
| Actualités | Actualités, communiqués, dossiers ; « À la une » alimente le grand visuel de l'accueil |
| Textes et documents | Lois, décrets, rapports… (fichiers PDF téléchargeables, filtres par type et année) |
| Agenda, Médiathèque, Programmes et projets | Contenus des rubriques correspondantes |
| Pages | Le ministère, La ministre, mentions légales, données personnelles, accessibilité |
| Missions, Structures, Secteur des médias, Chiffres clés | Blocs institutionnels |
| Messages, Accréditations, Abonnés newsletter | Demandes reçues via le site (export CSV des abonnés) |
| Apparence et couleurs | Les 6 couleurs du site, palette de la charte du ministère avec aperçu, textes de l'accueil, portrait de la ministre, coordonnées (réservé aux administrateurs) |
| Utilisateurs | Comptes administrateurs et éditeurs (réservé aux administrateurs) |

Le mode d'emploi destiné aux éditeurs et administrateurs est dans [MANUEL_UTILISATION.md](MANUEL_UTILISATION.md).

Les couleurs choisies sont injectées en variables CSS (`--color-primary`, `--color-accent`, …) dans
`templates/base.html.twig` et pilotent tout le thème Tailwind (`assets/styles/app.css`) ; la couleur
principale est aussi appliquée à l'interface d'administration.

### Fonctionnement de l'administration

Chaque rubrique est décrite par une définition déclarative dans `src/Admin/ResourceRegistry.php` (champs,
colonnes, filtres, étapes du formulaire). Un seul contrôleur (`src/Controller/Admin/ResourceController.php`)
fournit liste, création, modification, aperçu, suppression, bascule publié/à la une et export CSV.
Pour ajouter une rubrique : créer l'entité, puis ajouter une `ResourceDefinition` dans le registre.
Les téléversements passent par `src/Admin/UploadManager.php` (extensions dangereuses refusées).
Les scripts de l'interface sont dans `assets/admin.js`, le style dans `assets/styles/admin.css`.

### Production et tests

```bash
php bin/console asset-map:compile      # à lancer à chaque déploiement
```

Tests (base MySQL dédiée, jamais la base de développement) :

```bash
export APP_ENV=test DATABASE_URL="mysql://…/ministere_communication_test?serverVersion=9.1.0&charset=utf8mb4"
php bin/console doctrine:database:create && php bin/console doctrine:migrations:migrate -n
php vendor/bin/phpunit
```

Les fichiers `public/admin/admin.css` et `public/admin/settings.js` appartenaient à l'ancienne interface
EasyAdmin et ne sont plus utilisés : ils peuvent être supprimés.

## E-mails

La décision sur une demande d'accréditation est envoyée au demandeur. Sur le serveur, définir :

- `MAILER_DSN` : le serveur SMTP, par exemple `smtp://utilisateur:mot_de_passe@smtp.exemple.bj:587`.
  La valeur par défaut `null://null` n'envoie rien ; l'administration le signale à l'éditeur.
- `MAILER_FROM` (facultatif) : adresse d'expéditeur autorisée par ce serveur. Vide, c'est l'e-mail de contact
  des paramètres du site.

L'envoi est immédiat : aucun processus `messenger:consume` n'est nécessaire pour ces messages.

## Sécurité en production

- Variables d'environnement du serveur (jamais dans Git) : `APP_ENV=prod`, `APP_SECRET` (aléatoire, 32 caractères
  minimum : `php -r "echo bin2hex(random_bytes(32));"`), `DATABASE_URL` avec un utilisateur MySQL dédié
  aux droits limités. En `prod`, l'application refuse de démarrer si `APP_SECRET` est vide.
- Ensuite : `composer install --no-dev --optimize-autoloader` puis `composer dump-env prod`.
- Racine web = `public/` uniquement. Bloquer l'accès à `.env*` et `.git`.
- Pas d'exécution de scripts dans `public/uploads/`. Apache : le `.htaccess` fourni suffit. Nginx :

```nginx
location ^~ /uploads/ {
    location ~ \.(php\d?|phtml|phar)$ { return 403; }
    add_header X-Content-Type-Options nosniff;
    try_files $uri =404;
}
```

- Le login admin est limité à 5 essais par 15 minutes, et les formulaires publics sont limités par adresse IP
  (`config/packages/rate_limiter.yaml`). Derrière un proxy ou un CDN, déclarer `trusted_proxies`
  pour que l'IP réelle soit prise en compte.
- Les en-têtes de sécurité (CSP, HSTS, X-Frame-Options…) sont ajoutés par `SecurityHeadersSubscriber`.

## Fichiers

- Logo : `public/logo-mcm.png`, favicon : `public/favic-mcm.png`
- Fichiers envoyés depuis l'admin : `public/uploads/` (non versionné)
- Documents non publiés et fichiers retirés : `private_uploads/` (non versionné, hors de la racine web, accessible
  en écriture par PHP). À sauvegarder et à conserver d'un déploiement à l'autre, comme `public/uploads/`.
- Après la mise à jour qui introduit `private_uploads/`, ranger une fois les fichiers existants :
  `php bin/console app:uploads:sync --dry-run` (vérifier la liste), puis sans `--dry-run`.
  Vérifier que la commande vise bien la base du site : un fichier absent de la base est retiré du dossier public.
