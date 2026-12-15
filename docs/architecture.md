# GreenGoodies - Architecture

Un seul projet Symfony : pages Twig + API JSON. Contrôleurs minces, logique dans des services (`CartManager`, `OrderPlacer`, `AccountDeleter`). L'API n'expose jamais les entités, elle passe par un DTO `ProductResource`. Code et commentaires en anglais, interface en français.

```mermaid
flowchart LR
    visiteur([Navigateur]) -->|session| web[Contrôleurs Web]
    client([Client API]) -->|JWT| api[Contrôleurs API]
    web --> services[Services]
    api --> services
    services --> db[(PostgreSQL 18)]
```

## Modèle de données

```mermaid
erDiagram
    USER ||--o| CART : owns
    USER ||--o{ CUSTOMER_ORDER : places
    CART ||--o{ CART_ITEM : contains
    CUSTOMER_ORDER ||--|{ ORDER_ITEM : contains
    PRODUCT ||--o{ CART_ITEM : "is in"
    PRODUCT ||--o{ ORDER_ITEM : "is in"

    USER {
        int id PK
        string email UK
        string first_name
        string last_name
        string password
        json roles
        boolean api_access_enabled
        timestamptz created_at
    }
    PRODUCT {
        int id PK
        string name
        string short_description
        text full_description
        int price_cents
        string picture
    }
    CART {
        int id PK
        int user_id FK,UK
    }
    CART_ITEM {
        int id PK
        int cart_id FK
        int product_id FK
        int quantity
    }
    CUSTOMER_ORDER {
        int id PK
        int user_id FK
        string number UK
        timestamptz validated_at
        int total_cents
    }
    ORDER_ITEM {
        int id PK
        int order_id FK
        int product_id FK
        int unit_price_cents
        int quantity
    }
```

- Tables `app_user` et `customer_order` : `user` et `order` sont des mots réservés.
- Prix en centimes ; l'API renvoie un `float` en euros (`price_cents / 100`).
- Panier (`Cart`) et commande (`Order`) sont séparés. À la validation, le panier est copié dans une commande (prix unitaire figé à la validation) puis vidé, dans une transaction. Le numéro de commande (`number`) est distinct de l'`id` : 8 caractères aléatoires (base32 Crockford, tirage `random_int`), tirés à nouveau tant que le numéro existe déjà. Un index unique en base garantit l'absence de doublon.
- Un panier par utilisateur (`cart.user_id` unique), un article par produit (`(cart_id, product_id)` unique).
- Suppression du compte : `ON DELETE CASCADE` vers le panier et les commandes.
- Contraintes `CHECK (quantity > 0)` et `CHECK (price_cents >= 0)` en base.

## Routes

| Méthode | Chemin | Nom | Accès |
|---|---|---|---|
| GET | `/` | `app_home` | public |
| GET, POST | `/produits/{id}` | `product_show` | public (formulaire panier si connecté) |
| GET, POST | `/connexion` | `app_login` | public |
| GET, POST | `/inscription` | `app_register` | public |
| GET | `/deconnexion` | `app_logout` | connecté |
| GET | `/panier` | `cart_show` | connecté |
| POST | `/panier/vider` | `cart_clear` | connecté, CSRF |
| POST | `/panier/valider` | `cart_validate` | connecté, CSRF |
| GET | `/mon-compte` | `account_show` | connecté |
| POST | `/mon-compte/acces-api` | `account_api_toggle` | connecté, CSRF |
| GET, POST | `/mon-compte/supprimer` | `account_delete` | connecté, CSRF (GET = page de confirmation, sans JS) |
| POST | `/api/login` | `api_login` | public |
| GET | `/api/products` | `api_products` | JWT + accès API activé |

## Sécurité

- **`main`** : `form_login` (email), `logout`, `login_throttling`, CSRF sur tous les POST. Inscription : validation Symfony puis connexion automatique.
- **`api_login`** : `json_login` sur `/api/login`, corps `{"username","password"}` (`username` = email), stateless, `login_throttling`, jeton via LexikJWT (3600 s).
- **`api`** : authentificateur `jwt`, stateless.
- **`ApiUserChecker`** sur les deux pare-feux API : refuse si `api_access_enabled` est faux, **après** la vérification du mot de passe. Appliqué aussi à chaque requête JWT : désactiver l'accès invalide les jetons déjà émis.
- **`/api/login`** : 200 (jeton), 401 (identifiants incorrects), 403 (accès API désactivé), 429 (trop de tentatives). `ApiAuthenticationFailureListener` produit le 403, aussi sur les requêtes JWT, et le 429. À couvrir par des tests dès le début.
- Clés JWT dans `config/jwt/` (hors Git et hors image), générées au démarrage du conteneur hors prod. Passphrase par défaut dans `.env` pour le dev, les tests et la CI ; en prod, vraie passphrase dans `.env.local` ou une variable d'environnement, et clés fournies.

```mermaid
sequenceDiagram
    actor C as Client API
    participant L as api_login
    participant K as ApiUserChecker

    C->>L: POST /api/login
    alt identifiants incorrects
        L-->>C: 401
    else mot de passe correct
        L->>K: checkPostAuth
        alt accès API désactivé
            L-->>C: 403
        else accès API activé
            L-->>C: 200 token
        end
    end
    C->>L: GET /api/products (Bearer)
    L-->>C: 200 [Product]
```

## Flux métier

```mermaid
flowchart TD
    A[POST /produits/id] --> B{Connecté ?}
    B -->|non| C[Redirection /connexion]
    B -->|oui| D{Quantité valide ?}
    D -->|non| E[Erreur sous le champ]
    D -->|oui| F{Quantité = 0 ?}
    F -->|oui| G[Retire le produit du panier]
    F -->|non| H[Crée ou met à jour la ligne]
```

```mermaid
sequenceDiagram
    actor U as Utilisateur
    participant OP as OrderPlacer
    participant DB as PostgreSQL

    U->>OP: POST /panier/valider
    OP->>DB: BEGIN
    OP->>DB: INSERT customer_order + order_item
    OP->>DB: DELETE lignes du panier
    OP->>DB: COMMIT
    OP-->>U: message de confirmation
```
