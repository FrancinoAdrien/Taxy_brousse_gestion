# API REST — Taxi-Brousse Gestion

API JSON des **réservations** de l'application (l'équivalent des « commandes » du sujet du
TP). Les pages web et l'API utilisent le même modèle (`app/models/Order.php`) : une
réservation créée par l'API apparaît tout de suite sur le site, et inversement.

- Adresse de base en local : `http://localhost:8000`
- Format : JSON en UTF-8, dans les deux sens
- Versions : **v2** (stable, à utiliser) et **v1** (dépréciée, retrait le 30 juin 2027)

---

## 1. Authentification

L'API applique les mêmes droits que le site : il faut un compte, avec une adresse e-mail
vérifiée. La session est gardée dans un cookie.

| Verbe | Adresse | Corps | Succès | Échecs |
|---|---|---|---|---|
| POST | `/api/session` | `{"email": "...", "mot_de_passe": "..."}` | 200 + cookie de session | 400, 401, 415 |
| DELETE | `/api/session` | aucun | 204 | — |

```bash
curl -s -c cookies.txt -X POST http://localhost:8000/api/session \
  -H "Content-Type: application/json" \
  -d '{"email":"guichet@taxibrousse.mg","mot_de_passe":"Demo1234!"}'
```
```json
{"utilisateur":{"id":3,"nom":"Agent guichet","role":"utilisateur","email_verifie":true}}
```

Ajouter ensuite `-b cookies.txt` à chaque appel. Comptes de démonstration (mot de passe
`Demo1234!`) : `guichet@taxibrousse.mg` (utilisateur), `gestionnaire@taxibrousse.mg`,
`admin@taxibrousse.mg`.

**Droits** : lecture, création et modification pour tous les rôles connectés ;
suppression réservée au gestionnaire et à l'administrateur.

**Écriture** : `POST` et `PUT` exigent l'en-tête `Content-Type: application/json`
(sinon `415`). Cela empêche un autre site d'envoyer une requête avec le cookie de
l'utilisateur au moyen d'un simple formulaire.

---

## 2. Routes communes

| Verbe | Adresse | Description | Codes |
|---|---|---|---|
| GET | `/api` | Liste des versions et de leur état | 200 |

```bash
curl -s http://localhost:8000/api
```
```json
{"versions":[{"version":"v1","url":"/api/v1","etat":"depreciee","retrait":"Wed, 30 Jun 2027 23:59:59 GMT"},{"version":"v2","url":"/api/v2","etat":"stable"}],"documentation":"docs/API.md"}
```

Chaque réponse d'une version porte l'en-tête `X-API-Version` (`1` ou `2`).

---

## 3. Version 2 (stable)

### Routes

| Verbe | Adresse | Description | Succès | Échecs |
|---|---|---|---|---|
| GET | `/api/v2/reservations` | Liste paginée, filtre facultatif | 200 | 400, 401 |
| GET | `/api/v2/reservations/{id}` | Une réservation avec ses lignes | 200 | 401, 404 |
| POST | `/api/v2/reservations` | Crée une réservation (statut `en_attente`) | 201 + `Location` | 400, 401, 415 |
| PUT | `/api/v2/reservations/{id}` | Modifie client, date et statut | 200 | 400, 401, 403, 404, 415 |
| DELETE | `/api/v2/reservations/{id}` | Met la réservation dans la corbeille | 204 | 401, 403, 404 |

Paramètres de la liste : `page` (défaut 1), `limite` (1 à 100, défaut 10), `statut`
(`en_attente`, `confirmee`, `annulee`, `terminee`).

### Objet réservation

| Champ | Type | Description |
|---|---|---|
| `id` | entier | Identifiant |
| `client_id` | entier | Identifiant du client |
| `client` | texte | Nom et prénom du client |
| `montant` | objet | `{"valeur": entier, "devise": "MGA"}` : total des lignes |
| `statut` | texte | `en_attente`, `confirmee`, `annulee` ou `terminee` |
| `date_voyage` | texte | Date du voyage, `AAAA-MM-JJ` |
| `lignes` | tableau | Détail seulement : `trajet_id`, `trajet`, `places`, `prix_unitaire` (objet montant) |

### Exemples

**Liste paginée et filtrée**
```bash
curl -s -b cookies.txt "http://localhost:8000/api/v2/reservations?page=1&limite=5&statut=en_attente"
```
```json
{"data":[{"id":2,"client_id":2,"client":"Ramanga Elah","montant":{"valeur":720000,"devise":"MGA"},"statut":"en_attente","date_voyage":"2026-12-18"}],"meta":{"page":1,"limite":5,"total":1}}
```

**Une réservation**
```bash
curl -s -b cookies.txt http://localhost:8000/api/v2/reservations/1
```
```json
{"id":1,"client_id":1,"client":"Rasolofo Lery","montant":{"valeur":70000,"devise":"MGA"},"statut":"confirmee","date_voyage":"2026-12-13","lignes":[{"trajet_id":1,"trajet":"Antananarivo - Toamasina","places":2,"prix_unitaire":{"valeur":35000,"devise":"MGA"}}]}
```

**Création** (le prix de chaque ligne est copié depuis le trajet)
```bash
curl -si -b cookies.txt -X POST http://localhost:8000/api/v2/reservations \
  -H "Content-Type: application/json" \
  -d '{"client_id":3,"date_voyage":"2026-12-24","lignes":[{"trajet_id":1,"places":2}]}'
```
```
HTTP/1.1 201 Created
Location: /api/v2/reservations/3
{"id":3,"client_id":3,"client":"Rafotsy Izy","montant":{"valeur":70000,"devise":"MGA"},"statut":"en_attente","date_voyage":"2026-12-24","lignes":[...]}
```

**Modification** (tous les champs sont obligatoires ; les lignes ne se modifient pas)
```bash
curl -s -b cookies.txt -X PUT http://localhost:8000/api/v2/reservations/3 \
  -H "Content-Type: application/json" \
  -d '{"client_id":3,"date_voyage":"2026-12-26","statut":"confirmee"}'
```
Réponse `200` avec la réservation modifiée. Changements de statut permis :

| Statut actuel | Statut suivant | Rôles |
|---|---|---|
| `en_attente` | `confirmee`, `annulee` | tous |
| `confirmee` | `terminee` | tous |
| `confirmee` | `annulee` | gestionnaire, administrateur (sinon `403`) |
| `annulee`, `terminee` | aucun (`400 TRANSITION_INTERDITE`) | — |

**Suppression**
```bash
curl -si -b cookies.txt -X DELETE http://localhost:8000/api/v2/reservations/3
```
```
HTTP/1.1 204 No Content
```

### Erreurs v2

```json
{"erreur":{"code":"VALIDATION","message":"Donnees invalides","champs":{"client_id":"obligatoire","date_voyage":"date au format AAAA-MM-JJ attendue","lignes":"au moins un trajet est obligatoire"}}}
```

| Code HTTP | `code` | Cas |
|---|---|---|
| 400 | `VALIDATION` | Données ou paramètres invalides (détail dans `champs`) |
| 400 | `JSON_INVALIDE` | Corps qui n'est pas du JSON |
| 400 | `TRANSITION_INTERDITE` | Changement de statut impossible |
| 401 | `NON_AUTHENTIFIE`, `IDENTIFIANTS_INCORRECTS` | Pas de session, ou mauvais identifiants |
| 403 | `ACCES_REFUSE`, `EMAIL_NON_VERIFIE` | Rôle insuffisant, ou adresse non vérifiée |
| 404 | `NON_TROUVE`, `ROUTE_INTROUVABLE` | Réservation ou adresse inexistante (aussi une version inconnue comme `/api/v9`) |
| 405 | `METHODE_NON_AUTORISEE` | Verbe non permis sur l'adresse (en-tête `Allow`) |
| 415 | `TYPE_CONTENU` | En-tête `Content-Type: application/json` manquant |
| 500 | `ERREUR_INTERNE` | Erreur du serveur (sans détail technique) |

---

## 4. Version 1 (dépréciée)

Mêmes routes, sous `/api/v1/reservations`, avec les mêmes codes HTTP. Différences :

- liste : tableau simple, toutes les réservations, sans pagination ni filtre ;
- date : champ `date_voy` (au lieu de `date_voyage`), aussi dans le corps de `POST` et `PUT` ;
- montants : nombres entiers (`"montant": 70000`) ;
- erreurs : un simple message, ex. `{"erreur":"client_id : obligatoire ; date_voy : date au format AAAA-MM-JJ attendue"}`.

```bash
curl -si -b cookies.txt http://localhost:8000/api/v1/reservations
```
```
HTTP/1.1 200 OK
X-API-Version: 1
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2>; rel="successor-version"
Content-Type: application/json

[{"id":2,"client_id":2,"client":"Ramanga Elah","montant":720000,"statut":"en_attente","date_voy":"2026-12-18"},{"id":1,"client_id":1,"client":"Rasolofo Lery","montant":70000,"statut":"confirmee","date_voy":"2026-12-13"}]
```

---

## 5. Différences entre v1 et v2

| # | Changement | v1 | v2 |
|---|---|---|---|
| 1 | Enveloppe de la liste | `[ {...}, {...} ]` | `{ "data": [...], "meta": {...} }` |
| 2 | Nom du champ date | `date_voy` | `date_voyage` |
| 3 | Forme des montants | `70000` | `{ "valeur": 70000, "devise": "MGA" }` |
| 4 | Pagination | aucune | `?page=1&limite=10` + `meta` |
| 5 | Filtre | aucun | `?statut=confirmee` |
| 6 | Format d'erreur | `{ "erreur": "..." }` | `{ "erreur": { "code", "message", "champs" } }` |

## 6. Calendrier

| Date | Événement |
|---|---|
| 15 décembre 2026 | Publication de la v2 ; la v1 est dépréciée (en-têtes `Deprecation`, `Sunset`, `Link`) |
| 30 juin 2027 | Retrait prévu de la v1 (`Sunset: Wed, 30 Jun 2027 23:59:59 GMT`) ; elle répondra alors `404` |

## 7. Migrer un client de la v1 vers la v2

1. Remplacer `/api/v1/` par `/api/v2/` dans les adresses.
2. Lire la liste dans `data` et utiliser `meta.total` / `?page=` pour parcourir les pages.
3. Renommer `date_voy` en `date_voyage` (en lecture et dans les corps envoyés).
4. Lire les montants dans `montant.valeur` (et `prix_unitaire.valeur`).
5. Lire les erreurs dans `erreur.message` et `erreur.champs`.

## 8. Tests

Avec le serveur lancé et une base remise à zéro (`php database/migrate.php`) :

```bash
tests/v1.sh    # la v1 doit rester identique a la reference (tests/reference/v1)
tests/v2.sh    # 23 verifications de la v2
```
