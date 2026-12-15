# Taxi-Brousse Gestion

Application web de gestion pour une compagnie de taxi-brousse (clients/passagers,
compagnies de transport, trajets, reservations), realisee pour le cahier des charges
ITUniversity "Application de gestion" (travail en binome, niveaux 1 a 3).

Stack : **PHP 8 + [FlightPHP](https://flightphp.com/)** (micro-framework, routeur +
rendu de vues), **SQLite** (PDO), **Bootstrap 5** (CDN) pour l'interface,
**Chart.js** (CDN) pour le graphique du tableau de bord. Aucune dependance JS a
installer : tout est charge via CDN.

## Contexte metier

Le sujet choisi est le **taxi-brousse** (transport collectif inter-urbain, courant a
Madagascar). Les entites generiques du cahier des charges sont adaptees ainsi :

| Entite (cahier des charges) | Role dans ce projet                                   |
|------------------------------|--------------------------------------------------------|
| `User`                       | Compte interne (agent de guichet, gestionnaire, admin) |
| `Customer`                   | Client / passager                                       |
| `Category`                   | Compagnie de transport (ex: Kofmad Transport)           |
| `Product`                    | Trajet propose (ex: Antananarivo &rarr; Toamasina)      |
| `Order`                      | Reservation faite par un client                         |
| `OrderLine`                  | Places reservees sur un trajet, pour une reservation    |

## Prerequis

- PHP >= 8.1 (extensions `pdo_sqlite`, `mbstring`)
- Composer

## Installation

```powershell
composer install
Copy-Item .env.example .env
```

`.env` pointe par defaut vers `database/database.sqlite` (ignore par Git, voir
`.gitignore`). Creer le fichier et les tables avec le script de migration fourni :

```powershell
php database/migrate.php
```

Ce script recree `database/database.sqlite` a partir de `database/schema.sql`
(structure) puis `database/seed.sql` (jeu de donnees de demonstration). A relancer
a chaque fois qu'on veut repartir d'une base propre.

Base existante creee avant le niveau 3 : au lieu de tout recreer, on peut appliquer le
script separe `database/migrations/niveau3.sql` (ajout des colonnes et tables du niveau 3).

### Envoi des e-mails (mot de passe oublie, verification d'adresse, notifications)

- **Envoi reel** : renseigner dans `.env` les variables `MAIL_*` avec un compte SMTP (ex :
  Gmail + un [mot de passe d'application a 16 caracteres](https://myaccount.google.com/apppasswords),
  a ne jamais utiliser avec le mot de passe principal du compte).
- **Envoi simule** : en local (`APP_DEBUG=true`), chaque e-mail est aussi ecrit dans
  `storage/logs/mail.log` (ignore par Git). On y copie le lien de reinitialisation ou de
  verification pour tester sans boite mail. Si `MAIL_USERNAME` est vide, seul ce fichier est
  utilise. Le lien n'est jamais affiche a l'ecran, pour que le message soit identique que le
  compte existe ou non.

Lancer le serveur de developpement PHP (document root = `public/`) :

```powershell
php -S localhost:8000 -t public
```

Ouvrir http://localhost:8000 — vous serez redirige vers la page de connexion.

## Comptes de demonstration

Le jeu de donnees (`database/seed.sql`) cree trois comptes (adresses deja verifiees),
mot de passe **`Demo1234!`** pour les trois :

| E-mail                        | Role            | mdp |
|--------------------------------|-----------------|-----------|
| admin@taxibrousse.mg           | administrateur  | Demo1234! |
| gestionnaire@taxibrousse.mg    | gestionnaire    | Demo1234! |
| guichet@taxibrousse.mg         | utilisateur     | Demo1234! |

Il cree aussi deux reservations de demonstration qui declenchent les alertes du tableau
de bord (une reservation en retard, un depart presque complet).


Vous pouvez aussi creer un nouveau compte via `/inscription` (cree automatiquement un
compte role "utilisateur").

## Structure du projet

```
public/            Front controller (index.php) + assets CSS/JS
app/
  config/          Configuration (lecture des variables d'environnement)
  core/            Classes transverses : Database (PDO), Auth, Middleware (role/droits),
                   Csrf, Validator, Flash (messages), View (rendu + layout), helpers.php
  controllers/     Un controleur par entite + Auth/Profile/Dashboard
  models/          Acces aux donnees (requetes SQL preparees, une classe par table)
  views/           Vues PHP (layouts, formulaires, listes, details)
database/
  schema.sql       Script de creation des tables (SQLite)
  seed.sql         Jeu de donnees de demonstration
  migrate.php      Recree database.sqlite a partir de schema.sql + seed.sql
docs/
  roles.md             Tableau des droits par role
  note_de_recherche.md Reponses sourcees a chaque piste de recherche du cahier des charges
  mockups/wireframes.html  Maquettes basse fidelite des ecrans principaux
```

## Fonctionnalites (niveau 2 "complet")

- Authentification : inscription, connexion, deconnexion, changement de mot de passe
  (depuis le profil, avec verification du mot de passe actuel), et reinitialisation du
  mot de passe par e-mail en cas d'oubli (lien a usage unique, valable 1 heure).
- Autorisation : 4 roles (visiteur, utilisateur, gestionnaire, administrateur) — voir
  [`docs/roles.md`](docs/roles.md) pour le detail des droits.
- Navigation : menu adapte au role, page 404 personnalisee pour toute adresse inconnue.
- Listes avec pagination (cote serveur), recherche et filtres : clients, compagnies,
  trajets, reservations.
- Fiches detail avec donnees liees (ex : reservations d'un client) chargees par
  jointure SQL (pas de requetes en boucle / probleme N+1).
- Formulaires de creation/modification avec validation serveur et protection contre le
  double envoi (jeton CSRF + pattern Post/Redirect/Get).
- Suppression avec confirmation (definitive pour ce niveau ; bloquee si des donnees
  liees existent, par exemple un client ayant des reservations).
- Tableau de bord (gestionnaire/administrateur) : indicateurs cles + graphique du
  chiffre d'affaires des 6 derniers mois (Chart.js) + trajets les plus vendus.
- Messages de succes/erreur, etat de chargement (bouton desactive pendant l'envoi),
  etats vides explicites sur chaque liste.
- Gestion des comptes et des roles reservee a l'administrateur (`/comptes`).

## Fonctionnalites (niveau 3)

- Mot de passe oublie : jeton aleatoire stocke hache, valable 1 h, a usage unique ; message
  identique que le compte existe ou non ; limite de 3 demandes par compte et 10 par adresse IP
  sur 15 minutes.
- Verification de l'adresse e-mail : lien envoye a l'inscription (valable 24 h), renvoi
  depuis le profil, acces aux donnees bloque tant que l'adresse n'est pas verifiee ; un
  changement d'adresse n'est applique qu'apres confirmation de la nouvelle adresse.
- Journal des actions sensibles (`/admin/journal`, administrateur) : connexions echouees,
  reinitialisations, verifications, changements de role, suppressions, restaurations,
  changements de statut ; filtres par action, utilisateur et dates ; pagination.
- Historique des statuts de chaque reservation (affiche dans le detail) et transitions
  controlees cote serveur : `en_attente` -> `confirmee`/`annulee` ; `confirmee` -> `terminee`
  (tous) ou `annulee` (gestionnaire, administrateur) ; `annulee` et `terminee` sont finaux.
- Corbeille (`/corbeille`, gestionnaire et administrateur) : suppression logique
  (`deleted_at`) des clients, compagnies, trajets et reservations, restauration, suppression
  definitive reservee a l'administrateur.
- Alertes du tableau de bord : places presque epuisees (3 places restantes ou moins pour un
  depart a venir) et reservations en retard, avec lien vers la liste filtree.
- Preferences enregistrees en base : langue (francais / anglais pour les libelles principaux)
  et notifications par e-mail des changements de statut.
- Perte de connexion : bandeau hors ligne, test du serveur avant chaque envoi, message et
  bouton "Reessayer" sans perdre la saisie, identifiant unique par formulaire pour eviter les
  doublons.

### Fonctions non terminees ou limitees

- Tri par colonne cliquable et recherche avec delai de declenchement (niveau 2) : non faits.
- Traduction anglaise limitee aux libelles principaux (menu, tableau de bord, profil,
  messages hors ligne) ; les formulaires et messages de validation restent en francais.
- Tests automatises limites a l'API (`tests/v1.sh`, `tests/v2.sh`) ; aucun test des pages web.

## API REST (TP webservice)

Les reservations sont aussi accessibles en JSON, avec les memes droits que le site
(session + role). Deux versions : `/api/v2` (stable) et `/api/v1` (depreciee, retrait
prevu le 30 juin 2027). Le code est dans `app/api/` ; le modele (`app/models/Order.php`)
est partage avec les pages web.

- Documentation complete : [`docs/API.md`](docs/API.md)
- Tests (serveur lance, base remise a zero avec `php database/migrate.php`) :
  `tests/v1.sh` (non-regression de la v1) et `tests/v2.sh`.

## Demonstration suggeree

1. Se connecter avec `guichet@taxibrousse.mg` / `Demo1234!`.
2. Creer un nouveau client, puis une reservation pour ce client.
3. Filtrer la liste des trajets par compagnie.
4. Essayer d'acceder a `/comptes` (action interdite &rarr; page 403).
5. Se connecter avec `gestionnaire@taxibrousse.mg`, consulter le tableau de bord.
6. Supprimer un client sans reservation (il part dans la corbeille), puis le restaurer depuis `/corbeille`.
7. Se connecter avec `admin@taxibrousse.mg` et consulter `/admin/journal`.

## Documentation complementaire

- [`docs/roles.md`](docs/roles.md) — tableau des droits par role et justification.
- [`docs/note_de_recherche.md`](docs/note_de_recherche.md) — reponse sourcee a chaque
  piste de recherche du cahier des charges (securite, architecture web, UX/UI).
- [`docs/mockups/wireframes.html`](docs/mockups/wireframes.html) — maquettes basse
  fidelite des ecrans principaux (ouvrir dans un navigateur).
