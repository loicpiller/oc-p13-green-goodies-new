# GreenGoodies - Stack technique

| Élément | Choix |
|---|---|
| Framework | Symfony 8.2.* |
| PHP | 8.5 minimum |
| Serveur | FrankenPHP / Caddy, via le template [dunglas/symfony-docker](https://github.com/dunglas/symfony-docker) |
| Base de données | PostgreSQL 18 |

## Dépendances

Applicatives : `symfony/orm-pack` (Doctrine), `security-bundle`, `form`, `validator`, `twig-bundle`, `asset-mapper`, `symfonycasts/sass-bundle`, `translation`, `serializer`, `rate-limiter`, `lexik/jwt-authentication-bundle`.

Développement : `phpstan/phpstan` (+ `phpstan-symfony`, `phpstan-doctrine`), `squizlabs/php_codesniffer` (+ `escapestudios/symfony2-coding-standard`), `phpunit/phpunit`, `symfony/browser-kit`, `symfony/css-selector`, `zenstruck/foundry`, `dama/doctrine-test-bundle`, `doctrine/doctrine-fixtures-bundle`, `symfony/maker-bundle`.

## Front

- SCSS maison compilé par `sass-bundle` via AssetMapper, CSS minifié (`style: compressed`). Responsive.
- Convention **BEM** pour les classes CSS : `block__element--modifier`.
- Aucun JavaScript : menu mobile en CSS pur, validation uniquement par Symfony.
- Images en WebP, à leur taille d'affichage (×1).
- Polices Inter et Playfair Display hébergées localement.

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
