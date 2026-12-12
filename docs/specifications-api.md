# GreenGoodies - Spécifications techniques de l'API

L’API doit inclure les routes suivantes :

| Route | Requête | Réponse |
|---|---|---|
| POST /api/login | **Body :**<br>`{`<br>&nbsp;&nbsp;`"username": "...",`<br>&nbsp;&nbsp;`"password": "..."`<br>`}` | **Identifiants corrects**<br>**Statut :** 200<br>**Body :**<br>`{`<br>&nbsp;&nbsp;`"token": "..."`<br>`}`<br><br>**Identifiants incorrects**<br>**Statut :** 401<br><br>**Accès API non activé**<br>**Statut :** 403 |
| GET /api/products | - | **Statut :** 200<br>**Body :** Tableau de *Product* |

## Schéma Product

| Champ | Type |
|---|---|
| id | Integer |
| name | String |
| shortDescription | String |
| fullDescription | String |
| price | Float |
| picture | String |
