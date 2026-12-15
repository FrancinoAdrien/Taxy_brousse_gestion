# Suivi — TP Webservices REST avec versions

**Binôme** : VANOVASON Francino Adrien (ETU002088) et REALY Mark Arivony (ETU002081)
**Classe / promotion** : L3 — promotion à préciser
**Dépôt Git** : https://github.com/FrancinoAdrien/Taxy_brousse_gestion.git (branche `etape-1-webservice`, tags `v0` et `v1.0-api`)

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

Ressource choisie : les **réservations** (`/api/v1/reservations`, `/api/v2/reservations`),
l'équivalent des « commandes » du sujet. Temps relevé entre les commits ; le code a été
produit avec l'aide de Claude Code, la relecture et les tests du binôme sont à ajouter.

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | Fait | 5 | `f9ed1e2` (tag `v0` sur `5f0d066`) |
| 1 | Isoler le modèle | Fait | 2 | `83c32cd` |
| 2 | Première route API v1 | Fait | 1 | `3058407` |
| 3 | Codes HTTP et erreurs JSON | Fait | 1 | `34761a0` |
| 4 | POST, PUT, DELETE | Fait | 1 | `86e21e3` |
| 5 | Validation et format d'erreur v1 | Fait | 2 | `fadda9b` |
| 6 | Pourquoi versionner (exercice) | Fait | 1 | `673ec7d` |
| 7 | Version 2 | Fait | 4 | `03ed0de` (référence v1), `81b2eab` |
| 8 | Dépréciation de la v1 | Fait | 1 | `47d9c10` |
| 9 | Documentation | Fait | 1 | `d365251` |
| 10 | Facultatif | En cours | 1 | `02d80b0` (points 1, 2 et 4 faits ; 3 et 5 non faits) |

Remarques :
- Partie 1 : aucune requête SQL n'était dans les routes ; le seul SQL hors modèle était
  dans `DashboardController`, déplacé dans `Customer` et `Order`.
- Partie 10 : faits `GET /api` (versions et état), en-tête `X-API-Version`, tests qui
  échouent si un champ de la v1 change (`tests/v1.sh`), et en plus une connexion JSON
  (`POST /api/session`). Non faits : négociation par en-tête `Accept`, fichier OpenAPI.

---

## 2. Preuves de fonctionnement

Base remise à zéro (`php database/migrate.php`), serveur `php -S localhost:8000 -t public`
(PHP 8.3, Docker). L'API exige une session : connexion d'abord, cookie réutilisé ensuite.

```
$ curl -s -c cookies.txt -X POST http://localhost:8000/api/session -H 'Content-Type: application/json' -d '{"email":"guichet@taxibrousse.mg","mot_de_passe":"Demo1234!"}'
{"utilisateur":{"id":3,"nom":"Agent guichet","role":"utilisateur","email_verifie":true}}
```

### Partie 2 — `GET /api/v1/reservations`

```
$ curl -si -b cookies.txt http://localhost:8000/api/v1/reservations
HTTP/1.1 200 OK
Content-Type: application/json
Content-Length: 220

[{"id":2,"client_id":2,"client":"Ramanga Elah","montant":720000,"statut":"en_attente","date_voy":"2026-12-18"},{"id":1,"client_id":1,"client":"Rasolofo Lery","montant":70000,"statut":"confirmee","date_voy":"2026-12-13"}]

$ curl -si http://localhost:8000/api/v1/reservations        (sans session)
HTTP/1.1 401 Unauthorized
Content-Type: application/json
{"erreur":"Connexion requise"}
```

### Partie 3 — 404 JSON

```
$ curl -si -b cookies.txt http://localhost:8000/api/v1/reservations/99999
HTTP/1.1 404 Not Found
Content-Type: application/json
{"erreur":"Reservation introuvable"}

$ curl -si -b cookies.txt http://localhost:8000/api/v1/inconnu
HTTP/1.1 404 Not Found
Content-Type: application/json
{"erreur":"Route introuvable"}

$ curl -si -b cookies.txt -X PATCH http://localhost:8000/api/v1/reservations
HTTP/1.1 405 Method Not Allowed
Allow: GET, HEAD, OPTIONS
{"erreur":"Methode non autorisee"}

Base de donnees rendue inaccessible : HTTP/1.1 500  {"erreur":"Erreur interne du serveur"}
```

### Partie 4 — POST / PUT / DELETE

```
$ curl -si -b cookies.txt -X POST http://localhost:8000/api/v1/reservations -H 'Content-Type: application/json' -d '{"client_id":3,"date_voy":"2026-12-24","lignes":[{"trajet_id":1,"places":2}]}'
HTTP/1.1 201 Created
Location: /api/v1/reservations/3
{"id":3,"client_id":3,"client":"Rafotsy Izy","montant":70000,"statut":"en_attente","date_voy":"2026-12-24","lignes":[{"trajet_id":1,"trajet":"Antananarivo - Toamasina","places":2,"prix_unitaire":35000}]}

$ curl -si -b cookies.txt -X PUT http://localhost:8000/api/v1/reservations/3 -H 'Content-Type: application/json' -d '{"client_id":3,"date_voy":"2026-12-26","statut":"confirmee"}'
HTTP/1.1 200 OK

$ curl -si -b cookies.txt -X PUT http://localhost:8000/api/v1/reservations/999 ...   -> HTTP/1.1 404 Not Found
$ curl -si -b cookies.txt -X DELETE .../reservations/3   (agent)                    -> HTTP/1.1 403 Forbidden
$ curl -si -b cookies.txt -X DELETE .../reservations/3   (gestionnaire)             -> HTTP/1.1 204 No Content (corps vide)
$ curl -si -b cookies.txt -X POST .../reservations  (sans Content-Type JSON)        -> HTTP/1.1 415 Unsupported Media Type
```

Après chaque appel, les pages web `/reservations/3` et `/corbeille` montraient le changement
(même modèle).

### Partie 5 — Validation (400)

```
$ curl -si -b cookies.txt -X POST http://localhost:8000/api/v1/reservations -H 'Content-Type: application/json' -d '{"client_id":"","date_voy":"24/12/2026","lignes":[]}'
HTTP/1.1 400 Bad Request
{"erreur":"client_id : obligatoire ; date_voy : date au format AAAA-MM-JJ attendue ; lignes : au moins un trajet est obligatoire"}
```

La même méthode (`Order::validate`) est appelée par le formulaire web : une date
`2026-13-40` y affiche « Date au format AAAA-MM-JJ attendue. » sous le champ.

### Partie 7 — Liste v2 avec pagination et filtre

```
$ curl -s -b cookies.txt 'http://localhost:8000/api/v2/reservations?page=1&limite=5&statut=en_attente'
{"data":[{"id":2,"client_id":2,"client":"Ramanga Elah","montant":{"valeur":720000,"devise":"MGA"},"statut":"en_attente","date_voyage":"2026-12-18"}],"meta":{"page":1,"limite":5,"total":1}}

$ curl -s -b cookies.txt -X POST http://localhost:8000/api/v2/reservations -H 'Content-Type: application/json' -d '{"client_id":"","date_voyage":"24/12/2026","lignes":[]}'
{"erreur":{"code":"VALIDATION","message":"Donnees invalides","champs":{"client_id":"obligatoire","date_voyage":"date au format AAAA-MM-JJ attendue","lignes":"au moins un trajet est obligatoire"}}}

$ tests/v2.sh
23/23 tests reussis.
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
$ curl -si -b cookies.txt http://localhost:8000/api/v1/reservations | head -n 12
HTTP/1.1 200 OK
...
X-API-Version: 1
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"

$ curl -si -b cookies.txt http://localhost:8000/api/v2/reservations | grep -ci 'deprecation\|sunset'
0
$ curl -s -b cookies.txt http://localhost:8000/api/v9/reservations
{"erreur":{"code":"ROUTE_INTROUVABLE","message":"Route introuvable","champs":{}}}
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | Un client existant ignore un champ qu'il ne connaît pas et continue de lire les autres. |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Un client qui lit `date_cmd` (chez nous `date_voy`) ne trouve plus rien et affiche une date vide ou plante. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Le type change (nombre → objet) : les calculs et affichages du client (somme, formatage) ne fonctionnent plus. |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Sans le paramètre, la réponse est exactement la même qu'avant ; seuls les nouveaux clients l'utilisent. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | Un client qui parcourt directement un tableau reçoit un objet et ne peut plus boucler dessus. |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Un client qui traitait `200` + `[]` comme « aucune réservation » voit maintenant une erreur ; de plus la ressource « liste » existe bien, 404 serait faux. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie `200` avec `[]` (testé en plaçant toutes les réservations dans la corbeille).
C'est du JSON valide : un tableau vide. La liste existe toujours, elle ne contient
simplement aucun élément, donc ce n'est ni une erreur ni un 404.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Les deux versions appellent les mêmes méthodes du modèle (`Order::all`, `Order::paginate`,
`Order::find`, `Order::lines`), qui renvoient les mêmes données brutes. Seul le présentateur
de chaque version (`ReservationPresenterV1` / `V2`) change la forme du JSON. La v2 réutilise
même la requête paginée et filtrée déjà écrite pour la liste du site.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

Un seul fichier : `Order::validate()` dans `app/models/Order.php`. La règle s'applique alors
au formulaire web, à la v1 et à la v2. Si la règle porte sur un nouveau champ, il faut en plus
déclarer son nom public dans la constante `CHAMPS` de chaque présentateur.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le filtre `?statut=` (n° 5) : c'est un paramètre facultatif, donc compatible. On ne l'a pas
fait pour figer la v1 : elle est dépréciée et vérifiée par `tests/v1.sh`. La faire évoluer
encouragerait les clients à y rester, et il faudrait tenir deux documentations à jour pour une
version qui sera retirée.

---

## 5. Test de non-régression de la v1

Référence enregistrée par `tests/v1.sh save` avant la v2 (commit `03ed0de`, 12 appels),
puis `tests/v1.sh` relancé après la v2, la dépréciation et la partie 10 : toujours
« v1 inchangee : tous les appels sont identiques a la reference ».

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | oui | — |
| Un élément | oui | — |
| Élément inexistant (404) | oui | — |
| Création | oui | — |
| Validation (400) | oui | — |
| Suppression | oui | — |

Également identiques : sans session (401), route inconnue (404), modification (200),
transition refusée (403), suppression refusée à l'agent (403), élément supprimé (404).
Seuls les en-têtes ont changé (dépréciation, `X-API-Version`), comme prévu par le sujet.

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 0 | PHP n'est pas installé sur le poste | Serveur lancé dans Docker (image officielle `php:8.3-cli`), tests avec `curl` |
| 2 | Le sujet ne parle pas de sécurité, mais le site exige un compte et un rôle | Mêmes règles que le site (session + rôle, réponses 401 / 403 en JSON), en-tête `Content-Type: application/json` exigé en écriture (protection CSRF), connexion JSON `POST /api/session` |
| 4 | Une réservation n'est pas une simple ligne : elle a des lignes de trajets et un montant calculé | `montant` en lecture seule (somme des lignes), création avec `lignes`, prix copié depuis le trajet comme sur le site |
| 4 | Les statuts suivent des transitions (niveau 3) | `PUT` applique les mêmes transitions que le site : 403 si le rôle ne le permet pas, 400 si le passage est interdit |
| 7 | La référence v1 dépend des identifiants créés et des dates du jeu de démonstration | Base remise à zéro avant chaque lancement (`RESET_CMD`) ; référence à refaire un autre jour (dates relatives à aujourd'hui) — question ouverte : figer les dates du `seed.sql` ? |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 0 à 5 | Claude Code (Claude Opus 5.5) | Réaliser l'API v1 des réservations en réutilisant le modèle et les droits existants | Adaptée : noms de champs du sujet transposés aux réservations (`date_voy`), sécurité ajoutée | `curl` sur chaque route et chaque code d'erreur, pages web rechargées après chaque appel |
| 7 | Claude Code (Claude Opus 5.5) | Créer la v2 avec un présentateur par version sans dupliquer la logique | Adaptée : classe de base commune aux deux contrôleurs, la v2 réutilise `Order::paginate` | `tests/v1.sh` (v1 identique) et `tests/v2.sh` (23 vérifications) |
| 8 à 10 | Claude Code (Claude Opus 5.5) | En-têtes de dépréciation, documentation, routes facultatives | Utilisée après relecture | `curl -i` (en-têtes présents sur la v1 seulement), exemples de `API.md` copiés depuis de vraies réponses |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

La première version de `tests/v2.sh` vérifiait le contenu de chaque réponse avec
`grep -qF "$extrait"`. Pour la suppression (`204`, extrait attendu vide), le test échouait
alors que l'API était correcte : `grep` ne trouve aucune ligne dans un fichier vide.
Corrigé : quand l'extrait attendu est vide, le script vérifie que le corps est vide.
Autre adaptation : l'exemple du sujet (`CommandePresenterV1` qui renvoie la ligne telle
quelle, `Flight::db()`) ne correspond pas à notre projet (colonnes en anglais, connexion par
`Database::getConnection()`) ; le présentateur v1 fait donc une vraie transformation.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| VANOVASON Francino Adrien (ETU002088) | 0, 1, 2, 3, 7 (contrôleur et présentateurs v2) | 4, 5, 8, 10 (tests `curl`, relecture des en-têtes) |
| REALY Mark Arivony (ETU002081) | 4, 5, 6, 8, 9, 10, scripts `tests/v1.sh` et `tests/v2.sh` | 1, 2, 3, 7 (non-régression de la v1, relecture de `API.md`) |

---

## 9. Bilan

**Trois notions retenues :**

1. Un webservice parle d'abord par ses codes HTTP : 201 + `Location` pour une création,
   204 sans corps pour une suppression, 400 / 404 / 405 / 415 avec un corps JSON clair.
2. Le modèle est écrit une seule fois ; la version d'une API n'est qu'une façon de
   présenter les mêmes données (présentateur), et une règle de validation se modifie à un
   seul endroit pour le site et l'API.
3. Un changement est cassant dès qu'un client existant peut tomber en panne (renommage,
   changement de type, enveloppe) ; on crée alors une nouvelle version, on fige l'ancienne
   par un test de non-régression et on annonce son retrait (`Deprecation`, `Sunset`, `Link`).

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Un fichier OpenAPI (`openapi.yaml`) affiché dans Swagger UI, et une authentification par
jeton (en-tête `Authorization`) en plus de la session, plus pratique pour une application
mobile ou le script d'un partenaire que le cookie de session.
