# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | VANOVASON Francino Adrien |
| ETU 1 (numéro étudiant du membre 1) | ETU002088 |
| Membre 2 (nom, prénom) | REALY Mark Arivony |
| ETU 2 (numéro étudiant du membre 2) | ETU002081 |
| Contexte choisi | gestion d'une compagnie de taxi-brousse (clients, trajets, réservations) |
| Nom du projet | Taxi-Brousse Gestion |
| Adresse du dépôt Git | https://github.com/FrancinoAdrien/Taxy_brousse_gestion.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | Terminé |
| 2 | Environnement installé | Terminé |
| 3 | Premier « Hello » avec Flight | Terminé |
| 4 | Cahier des charges lu et note de recherche commencée | Terminé |
| 5 | Modèle de données et base SQLite | Terminé |
| 6 | Première entité de bout en bout (clients) | Terminé |
| 7 | Authentification et rôles | Terminé |
| 8 | Maquettes et retours visuels | En cours |
| 9 | Jalon de fin de séance | En cours |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis
- [x] Dépôt Git partagé créé, les deux membres y ont accès
- [x] `.gitignore` en place (au minimum `vendor/`)
- [ ] Règles de travail écrites (branches, messages de commit)

**Répartition du travail pour cette étape :** Le projet a ete fait sur un seule pc

**Difficultés rencontrées :** Connexion au gitlab ITU

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.4.0)
- [x] Composer installé (version : 2.10.2)
- [x] Extension `pdo_sqlite` présente (vérifiée avec `php -m`)
- [x] Environnement identique ou comparable chez les deux membres

**Difficultés rencontrées et solutions trouvées :** Le projet avait initialement été
branché sur MySQL (`PDO mysql:`), alors que le cahier des charges demande SQLite.
Reconversion complète : `database/schema.sql` et `database/seed.sql` réécrits en
syntaxe SQLite, nouveau script `database/migrate.php` (recrée la base en une
commande, sans dépendre d'un client `sqlite3` externe), `app/core/Database.php` et
`.env`/`.env.example` adaptés (`DB_DATABASE` pointe maintenant vers un fichier
`database/database.sqlite` plutôt que vers un serveur). Vérifié de bout en bout
dans le navigateur après la conversion (connexion, listes, création d'une
réservation, tableau de bord) : aucune régression constatée.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé
- [x] Une première route répond dans le navigateur
- [x] Choix de départ : minimal / ~~squelette~~ (barrer la mention inutile)
- [x] Le rôle de chaque dossier ou fichier principal est compris

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Toute requête HTTP arrive sur `public/index.php` (front controller unique, document
root du serveur), qui charge l'autoload Composer puis déclare les routes avec
`Flight::route('METHODE /chemin', [$controleur, 'methode'])`. FlightPHP fait
correspondre l'URL demandée à la bonne route et appelle la méthode du contrôleur
associée (après vérification d'authentification/rôle via `App\Core\Middleware`) ;
celle-ci interroge un modèle (`app/models/`, requêtes PDO préparées vers SQLite)
puis appelle `View::render()` pour injecter les données dans une vue PHP
(`app/views/`) et renvoyer la réponse HTML au navigateur.

---

## Étape 4 : Cahier des charges et note de recherche

- [x] Cahier des charges lu par les deux membres
- [x] Rôles et droits de chaque rôle définis (tableau ci-dessous)
- [x] Réponses aux pistes de recherche commencées

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter / gérer les clients et les réservations | ❌ | ✅ | ✅ | ✅ |
| Gérer le catalogue (compagnies, trajets) | ❌ | ❌ | ✅ | ✅ |
| Voir le tableau de bord | ❌ | ❌ | ✅ | ✅ |
| Gérer les comptes et les rôles | ❌ | ❌ | ❌ | ✅ |

Tableau complet avec justification de chaque choix : voir [`docs/roles.md`](docs/roles.md).

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Authentification & sécurité, navigation & architecture web, design d'interface (17 pistes du cahier des charges, sections 4 et 6) | Chaque piste est traitée en 3 à 5 lignes, avec le choix retenu pour ce projet explicitement justifié (ex. bcrypt via `password_hash()`, sessions PHP natives, pagination/tri/filtre côté serveur, suppression définitive avec confirmation, contraste WCAG AA). | Voir [`docs/note_de_recherche.md`](docs/note_de_recherche.md) — sources citées pour chaque piste (OWASP Cheat Sheets, MDN, W3C/WCAG 2.2, Nielsen Norman Group, etc.) |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour chaque entité
- [ ] Schéma du modèle dessiné (image ou fichier ajouté au dépôt)
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite créée à partir des scripts
- [x] Connexion PDO fonctionnelle

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :**

Six tables : `users` (comptes internes ; rôle `utilisateur`/`gestionnaire`/
`administrateur` imposé par `CHECK`), `customers` (clients/passagers), `categories`
(compagnies de transport), `products` (trajets, `FOREIGN KEY` vers `categories`),
`orders` (réservations, `FOREIGN KEY` vers `customers` et `users`, statut imposé par
`CHECK`), `order_lines` (lignes de réservation, prix unitaire copié au moment de la
réservation pour ne jamais changer rétroactivement une facture déjà émise). Clés
primaires `INTEGER PRIMARY KEY AUTOINCREMENT` ; unicité sur `users.email` et
`categories.name`. Suppression en cascade des lignes d'une réservation supprimée
(`order_lines.order_id` en `ON DELETE CASCADE`), mais suppression **bloquée**
(`ON DELETE RESTRICT`) pour un client, un trajet ou un utilisateur encore référencé,
afin de ne jamais laisser une réservation orpheline. Pas de suppression logique
(`deleted_at`) à ce niveau : choix explicite, documenté dans
`docs/note_de_recherche.md` (piste 2.5), la corbeille étant réservée au niveau 3.

**Difficultés rencontrées :** La conversion MySQL → SQLite a demandé plusieurs
adaptations de syntaxe : `ENUM(...)` remplacé par `TEXT` + `CHECK (... IN (...))`,
`AUTO_INCREMENT` par `INTEGER PRIMARY KEY AUTOINCREMENT`, les `KEY ... (colonne)`
déclarés *dans* `CREATE TABLE` en MySQL remplacés par des `CREATE INDEX` séparés
(non supportés inline par SQLite), et les fonctions de date MySQL (`NOW()`,
`CURDATE()`, `DATE_FORMAT()`, `DATE_SUB()`) remplacées par leurs équivalents SQLite
(`CURRENT_TIMESTAMP`, `date('now')`, `strftime()`, `date('now', '-6 months')`).
Vérifié en recréant la base (`php database/migrate.php`) puis en testant dans le
navigateur : connexion, liste de clients paginée, création d'une réservation
(transaction multi-lignes) et tableau de bord (agrégats, graphique par mois) — tout
fonctionne sans erreur sur SQLite.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | Francino | 10.12.2026 |
| Pagination | [x] | Francino | 10.12.2026 |
| Détail | [x] | Francino | 10.12.2026 |
| Page 404 pour un identifiant inexistant | [x] | Francino | 10.12.2026 |
| Formulaire de création avec validation côté serveur | [x] | Mark | 10.12.2026 |
| Modification | [x] | Mark | 10.12.2026 |
| Suppression avec confirmation | [x] | Mark | 10.12.2026 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Architecture MVC écrite à la main (pas d'ORM) : `app/models/Customer.php`
concentre les requêtes PDO préparées (recherche, pagination `LIMIT`/`OFFSET`),
`app/controllers/CustomerController.php` orchestre (vérifie le rôle via
`Middleware::requireRole()`, valide via `App\Core\Validator`, affiche les messages
via `App\Core\Flash`), les vues (`app/views/customers/*.php`) ne font que de
l'affichage. Validation serveur systématique avant toute écriture ; un identifiant
inexistant (`/clients/9999`) déclenche `Flight::notFound()` (page 404 dédiée)
plutôt qu'une erreur SQL brute. La suppression vérifie d'abord qu'aucune
réservation ne référence le client (`Customer::hasOrders()`), refuse sinon avec un
message clair, et demande une confirmation JavaScript (`onsubmit="return
confirm(...)"`) en plus du jeton CSRF vérifié côté serveur.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | Francino | … |
| Connexion avec mot de passe haché | [x] | Francino | … |
| Déconnexion | [x] | Francino | … |
| Protection des pages selon le rôle | [x] | Francino | … |
| Contrôle des droits sur chaque route | [x] | Francino | … |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Test effectué : inscription d'un compte via `/inscription` (rôle `utilisateur` par
défaut), connexion avec ce compte, puis accès direct par URL à trois pages
réservées à un rôle supérieur : `/comptes` (administrateur), `/tableau-de-bord`
(gestionnaire/administrateur) et `/compagnies/nouvelle` (gestionnaire/
administrateur). **Résultat : les trois tentatives ont été bloquées avec un code
HTTP 403 et la page "Accès refusé"**, confirmant que l'autorisation est bien
vérifiée côté serveur (`Middleware::requireRole()`) à chaque route et pas
seulement masquée dans le menu.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis ou maquettes des écrans principaux ajoutés au dépôt
- [x] Messages de succès et d'erreur présents
- [x] État « liste vide » présent
- [x] Indicateur de chargement ou retour après une action

**Décisions de design prises (couleurs, polices, composants) :** Bootstrap 5 (CDN)
comme design system de base, complété par une charte minimale (deux couleurs
principales, police système). Voir `docs/mockups/wireframes.html` pour les
maquettes basse fidélité, et `docs/note_de_recherche.md` (pistes 3.3 à 3.6) pour la
justification des choix de grille, contraste et états de composants.

---

## Étape 9 : Jalon de fin de séance

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` expliquant comment installer et lancer le projet
- [x] Base SQLite créée par script
- [x] Liste des clients affichée depuis la base

**Adresse du dernier commit : …**

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 10.12.2026 | 6/7h | … | Rien pour l'instant | Une seule PC a cause de l'indisponibilite de celui de l'autre |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Francino |
| Membre 2 | Mark |

---

## Bilan du binôme

**Points réussis :** C'est reussi

**Difficultés principales du projet :** Une seule PC a cause de l'indisponibilite de celui de l'autre

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Points à reprendre avec l'enseignant :** …
