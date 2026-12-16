# GreenGoodies - Stack technique

| Élément | Choix |
|---|---|
| Framework | Symfony 8.2.* |
| PHP | 8.5 minimum |
| Serveur | FrankenPHP / Caddy, via le template [dunglas/symfony-docker](https://github.com/dunglas/symfony-docker) |
| Base de données | PostgreSQL 18 |

## Dépendances

Applicatives : `doctrine/orm`, `doctrine/doctrine-bundle`, `doctrine/doctrine-migrations-bundle`, `security-bundle`, `form`, `validator`, `twig-bundle`, `asset-mapper`, `symfonycasts/sass-bundle`, `translation`, `rate-limiter`, `lexik/jwt-authentication-bundle`.

Développement : `phpstan/phpstan` (+ `phpstan-symfony`, `phpstan-doctrine`), `squizlabs/php_codesniffer` (+ `escapestudios/symfony2-coding-standard`), `phpunit/phpunit`, `symfony/browser-kit`, `symfony/css-selector`, `zenstruck/foundry`, `dama/doctrine-test-bundle`, `symfony/maker-bundle`.

## Front

- SCSS maison compilé par `sass-bundle` via AssetMapper, CSS minifié (`style: compressed`). Responsive.
- Convention **BEM** pour les classes CSS : `block__element--modifier`.
- Aucun JavaScript : menu mobile en CSS pur, validation uniquement par Symfony.
- Images en WebP, à leur taille d'affichage (×1).
- Polices Inter et Playfair Display hébergées localement.

## Données de développement

`docker compose exec -T php bin/console foundry:load-fixtures main` vide la base et la remplit avec les 9 produits, 7 utilisateurs et leurs commandes (`src/Story/AppStory.php`, factories dans `src/Factory/`). Mot de passe de tous les comptes : `password`.

- `user@greengoodies.test` : accès API activé, panier de 3 lignes, 4 commandes.
- `noapi@greengoodies.test` : accès API désactivé, sans panier, 1 commande.

## Qualité

`composer qa` lance PHPCS, PHPStan et PHPUnit ; tout doit passer avant un commit et en CI.

- **PHPStan** : niveau 10, sans baseline.
- **PHPCS** : standard Symfony. Les property hooks PHP 8.4 sont interdits (mal analysés par PHPCS).
- **Tests** : sur une vraie base PostgreSQL 18, jamais SQLite.

## Commits

Conventional Commits, **scope obligatoire** : `type(scope): description`. Messages de commit et commentaires dans le code en anglais.

- Types : `feat`, `fix`, `docs`, `style`, `refactor`, `perf`, `test`, `build`, `ci`, `chore`, `revert`.
- Scopes : `auth`, `catalog`, `cart`, `order`, `account`, `api`, `ui`, `db`, `fixtures`, `docker`, `config`, `deps`, `qa`, `ci`, `docs`.
- Branches : `feat/<scope>-<sujet>` depuis `develop`, retour par pull request.
