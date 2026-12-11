# Taxi-Brousse Gestion

Application web de gestion pour une compagnie de taxi-brousse (clients/passagers,
compagnies de transport, trajets, reservations), realisee pour le cahier des charges
ITUniversity "Application de gestion" (travail en binome, niveau 2 "complet").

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

Pour que "mot de passe oublie" envoie un vrai e-mail, renseigner dans `.env` les
variables `MAIL_*` avec un compte SMTP (ex : Gmail + un
[mot de passe d'application a 16 caracteres](https://myaccount.google.com/apppasswords),
a ne jamais utiliser avec le mot de passe principal du compte). Sans configuration SMTP
(ou en local, `APP_DEBUG=true`), le lien de reinitialisation est affiche directement a
l'ecran apres la demande, pour pouvoir tester le parcours sans boite mail reelle.

Lancer le serveur de developpement PHP (document root = `public/`) :

```powershell
php -S localhost:8000 -t public
```

Ouvrir http://localhost:8000 — vous serez redirige vers la page de connexion.

## Comptes de demonstration

Le jeu de donnees (`database/seed.sql`) cree trois comptes, mot de passe **`Demo1234!`**
pour les trois :

| E-mail                        | Role            | mdp |
|--------------------------------|-----------------|-----------|
| admin@taxibrousse.mg           | administrateur  | Demo1234! |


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

Non couvert (niveau 3, hors perimetre convenu) : corbeille / suppression logique,
journal des actions (AuditLog). La reinitialisation de mot de passe par e-mail (egalement
listee en niveau 3) a ete ajoutee en plus du socle niveau 2.

## Demonstration suggeree

1. Se connecter avec `guichet@taxibrousse.mg` / `Demo1234!`.
2. Creer un nouveau client, puis une reservation pour ce client.
3. Filtrer la liste des trajets par compagnie.
4. Essayer d'acceder a `/comptes` (action interdite &rarr; page 403).
5. Se connecter avec `gestionnaire@taxibrousse.mg`, consulter le tableau de bord.
6. Supprimer un client sans reservation, avec confirmation.

## Documentation complementaire

- [`docs/roles.md`](docs/roles.md) — tableau des droits par role et justification.
- [`docs/note_de_recherche.md`](docs/note_de_recherche.md) — reponse sourcee a chaque
  piste de recherche du cahier des charges (securite, architecture web, UX/UI).
- [`docs/mockups/wireframes.html`](docs/mockups/wireframes.html) — maquettes basse
  fidelite des ecrans principaux (ouvrir dans un navigateur).
