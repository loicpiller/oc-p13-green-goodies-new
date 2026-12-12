# GreenGoodies - Spécifications fonctionnelles

Le site doit comprendre :

- une partie accessible à tous : affichage des articles vendus, possibilité de s’inscrire ou de se connecter.
- une partie accessible aux utilisateurs authentifiés : faire une commande, suivre les commandes passées.
- une partie API accessible aux utilisateurs authentifiés l’ayant activée : récupérer la liste des produits de la boutique (voir [Spécifications de l'API](specifications-api.md)).

Le site devra vérifier l’ensemble des données saisies dans les formulaires avec Symfony (une vérification en JS peut être faite en plus, mais ce n’est pas obligatoire).

## Pages accessibles à tous

### Menu de navigation

Le menu de navigation apparaîtra sur toutes les pages, en conformité avec les maquettes. Ce menu contient :

- à gauche, le logo de GreenGoodies avec un lien vers la page d’accueil
- à droite :
    - les liens Connexion et Inscription, lorsque l’utilisateur n’est pas authentifié
    - les liens Nos produits, Mon panier, Mon compte et Déconnexion, lorsque l’utilisateur est authentifié.

### Page d’accueil

Sous le menu de navigation, un Hero header est présent.
Ensuite, la page d’accueil affiche la liste des produits vendus.
Pour cette première version, il faudra créer des fixtures pour afficher a minima 3 produits.
Étant donné que nous n’avons pas beaucoup de produits, aucune pagination, filtre ou tri n’est prévu pour cette version.
Enfin, on retrouve le pied de page (présent sur toutes les pages du site) qui ne contient que le texte suivant : « © GreenGoodies - » suivi de l’année en cours.

### Page d’un produit

Cette page permet d’avoir les détails d’un produit à savoir :

- une photo
- son prix
- une description longue (différente de la description de la page d’accueil)

Ensuite, un formulaire pour ajouter le produit au panier :

- Si l’utilisateur n’est pas connecté, seul un bouton permettant d’accéder à la page de connexion est présent.
- Si l’utilisateur est connecté :
    - Un champ « Quantité » est présent. Si le produit est déjà dans le panier de l’utilisateur, le champ est pré-rempli par la quantité courante.
    - Un bouton est présent. Si le produit est déjà dans le panier, le libellé est « Mettre à jour », sinon le libellé est « Ajouter au panier ».

Si la quantité est à 0 lors de la validation, le produit n’est pas/plus dans le panier.

### Page de connexion

La page connexion comprend un champ « Email » et « Mot de passe » ainsi qu’un bouton de connexion.
Si les identifiants sont incorrects, un message d’erreur apparaît « Identifiants incorrects ».
Sous le formulaire, un lien « Pas encore de compte ? S’inscrire » est présent et pointe vers la page d’inscription.

### Page d’inscription

La page d’inscription comprend les champs suivants :

- prénom
- nom
- email
- mot de passe
- confirmation du mot de passe
- une case à cocher « J’accepte les CGU de GreenGoodies »

Tous les champs sont obligatoires.

Les messages d’erreurs s’affichent si :

- l’un des champs n’est pas rempli
- l’adresse email n’est pas valide
- les mots de passe ne correspondent pas

Les messages doivent s’afficher sous chaque champ concerné.
Il ne doit pas être possible de s’inscrire avec une adresse email déjà utilisée.
S’il n’y a aucune erreur, alors l’utilisateur est inscrit, automatiquement connecté et est redirigé vers la page d’accueil.
Sous le formulaire, un lien « Déjà un compte ? Se connecter » est présent et pointe vers la page de connexion.

## Pages accessibles aux utilisateurs connectés

### Panier

Le panier comprend la liste des produits ayant été ajoutés au panier. Pour chaque produit, on retrouve :

- le nom du produit
- sa photo
- la quantité
- le prix unitaire
- le prix total

Dans cette version, il n’est pas possible de modifier la quantité des produits depuis cette page, ni de supprimer une ligne en particulier.
Toutefois, un bouton « Vider le panier » est disponible et permet d’annuler la commande en cours.
Un bouton « Valider la commande » est présent. Dans cette version, il n’y a pas de gestion du paiement en ligne. À la validation, un message de confirmation apparaît.

### Mon compte

La page reprend la liste des dernières commandes passées, avec pour chacune d’entre elles le numéro de commande, la date de validation, et le prix total.
La page contient également un bouton « Supprimer mon compte » permettant de supprimer le compte de l’utilisateur connecté ainsi que toutes les commandes associées.
Enfin, la page permet d’activer ou de désactiver l’accès API. Si l’utilisateur n’a pas accès à l’API, un bouton « Activer mon accès API » est présent ; sinon le bouton est « Désactiver mon accès API ».
Un utilisateur pourra utiliser l’API uniquement s’il a activé son accès.

## API

L’API contient deux routes :

- une route de connexion, permettant d’obtenir un token JWT pour se connecter à l’API. L’utilisateur doit avoir activé son accès depuis son profil pour s’y connecter.
- une route permettant de récupérer la liste des produits.
