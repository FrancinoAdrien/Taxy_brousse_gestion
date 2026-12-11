# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | FrancinoAdrien |
| ETU 1 (numéro étudiant du membre 1) | ETU002088 |
| Membre 2 (user git) | MarkRealy |
| ETU 2 (numéro étudiant du membre 2) | ETU002081 |
| Contexte choisi | gestion d'une compagnie de taxi-brousse (clients, trajets, réservations) |
| Nom du projet | Taxi-Brousse Gestion |
| Adresse du dépôt Git | https://github.com/FrancinoAdrien/Taxy_brousse_gestion.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 1 validé

- [x] Inscription, connexion et déconnexion fonctionnent (mot de passe haché)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, détail, création, modification et suppression avec confirmation
- [x] La base SQLite se recrée à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** La base de
données était jusqu'ici en MySQL (non conforme au cahier des charges, qui demande
SQLite) ; elle vient d'être entièrement reconvertie (`database/schema.sql`,
`database/seed.sql`, `database/migrate.php`, `app/core/Database.php`, `.env`) et
revérifiée de bout en bout dans le navigateur. Voir aussi
[`Flightphp-Avancement-20260712.md`](Flightphp-Avancement-20260712.md), étape 1 :
l'accès au dépôt Git partagé pour le second membre reste à confirmer.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et catégories | Terminé |
| 2 | Commandes et lignes de commande | Terminé |
| 3 | Tri, recherche et filtres | En cours |
| 4 | Formulaires complets | Terminé |
| 5 | Suppression logique et suppression définitive | À faire |
| 6 | Tableau de bord | En cours |
| 7 | Profil et paramètres | Terminé |
| 8 | Navigation et retours à l'utilisateur | En cours |
| 9 | Design finalisé | En cours |
| 10 | Jalon final et démonstration | En cours |

---

## Étape 1 : Produits et catégories

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutées au schéma | [x] | 10.12.2026 | ETU 1 |
| Liste des produits avec leur catégorie | [x] | 10.12.2026 | ETU 1 |
| Détail d'un produit | [x] | 10.12.2026 | ETU 1 |
| Création et modification d'un produit (prix, stock, catégorie) | [x] | 10.12.2026 | ETU 2 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [x] | 10.12.2026 | ETU 2 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :**

`products` (= trajets proposés) porte une `FOREIGN KEY (category_id)` vers
`categories` (= compagnies de transport), `ON DELETE RESTRICT` pour qu'une
compagnie encore associée à des trajets ne puisse pas être supprimée
(`Category::hasProducts()` vérifié dans le contrôleur avant suppression). Le champ
« stock » du cahier des charges est adapté en `seats_available` (capacité du
véhicule, entier par défaut 18) plutôt qu'un stock d'articles, cohérent avec le
métier taxi-brousse ; `price` est en `NUMERIC(10,2)`. Droits : `ProductController`
autorise `index`/`show` aux trois rôles connectés, mais réserve `store`/`update`/
`destroy` à `gestionnaire`/`administrateur` via `Middleware::requireRole()`.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Order` et `OrderLine` ajoutées au schéma | [x] | 10.12.2026 | ETU 2 |
| Création d'une commande avec plusieurs lignes | [x] | 10.12.2026 | ETU 2 |
| Prix unitaire copié dans la ligne (`unit_price`) | [x] | 10.12.2026 | ETU 2 |
| Total de la commande recalculé à chaque modification des lignes | [x] | 10.12.2026 | ETU 2 |
| Statuts (draft, validated, delivered, cancelled) et changements de statut | [x] | 10.12.2026 | ETU 2 |
| Liste et détail d'une commande avec le client et les lignes | [x] | 10.12.2026 | ETU 1 |
| Un utilisateur ne modifie que ses propres commandes | [ ] | 10.12.2026 | ETU 2 |
| Annulation d'une commande par le gestionnaire | [ ] | 10.12.2026 | ETU 1 |

**Explication en 3 lignes : comment le total d'une commande est calculé et pourquoi le prix unitaire est copié :**

Le total n'est pas stocké : il est recalculé à chaque lecture par une sous-requête
SQL `SUM(ol.quantity * ol.unit_price)` sur `order_lines` (`Order::paginate()` et la
vue détail), ce qui garantit qu'il reste toujours exact sans synchronisation
manuelle. Le prix unitaire est copié dans `order_lines.unit_price` au moment de la
réservation (plutôt que d'être relu depuis `products.price` à chaque affichage) afin
qu'une modification ultérieure du tarif d'un trajet ne change jamais le montant
d'une réservation déjà enregistrée.

**Test réalisé pour vérifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et résultat :**

Les deux dernières lignes du tableau ci-dessus ne correspondent pas au modèle
retenu pour ce projet : `OrderController` traite les réservations comme un
**back-office partagé entre agents** (voir `docs/roles.md`) et non comme un espace
personnel par agent — n'importe quel compte `utilisateur`/`gestionnaire`/
`administrateur` connecté peut consulter, créer ou changer le statut (y compris
annuler) de n'importe quelle réservation, quel que soit l'agent qui l'a
enregistrée (`user_id`). C'est un choix assumé (plusieurs guichetiers partagent le
même registre de réservations), pas un oubli, mais il diverge du modèle générique
« chacun ne voit que ses propres commandes » du cahier des charges — à signaler à
l'enseignant si une restriction par créateur est attendue.

---

## Étape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne sur l'ensemble des données (côté serveur) | [ ] | 11.12.2026 | ETU 2 |
| Recherche textuelle avec délai de déclenchement | [ ] | 11.12.2026 | ETU 2 |
| Filtres (statut, date, catégorie) | [ ] | 11.12.2026 | ETU 2 |
| Paramètres de tri, de recherche et de filtre conservés dans l'adresse | [x] | 10.12.2026 | ETU 2 |
| Message clair quand aucun résultat ne correspond | [x] | 10.12.2026 | ETU 2 |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Chaque liste (clients, trajets, réservations) est un formulaire `GET` : les choix
de l'utilisateur (`q`, `statut`, `categorie`, `page`) partent donc dans l'URL. Le
contrôleur les lit (`Flight::request()->query`) et les transmet au modèle, qui
construit dynamiquement une clause `WHERE` (conditions ajoutées à un tableau puis
jointes par `AND`) et l'exécute en requête préparée avec `LIMIT`/`OFFSET` pour la
pagination.

**Ce qui manque pour cocher entièrement cette étape :** aucun tri par colonne
cliquable (`ORDER BY` fixe par liste), pas de filtre par date, et la recherche se
déclenche au clic du bouton plutôt qu'avec un délai (debounce) en JavaScript.

**Test avec un grand nombre de lignes (nombre utilisé, temps constaté) :** non réalisé avec un jeu de charge mesuré ; le seed contient 4 clients et 6 trajets, donc aucune mesure de performance sur un grand volume n'a encore été enregistrée.

---

## Étape 4 : Formulaires complets

- [x] Message d'erreur affiché près du champ concerné
- [x] Saisie conservée après une erreur
- [x] Protection contre le double envoi (bouton désactivé ou jeton)
- [x] Validation côté serveur au moins aussi stricte que côté client
- [x] Règles de validation de chaque formulaire listées dans le tableau ci-dessous

| Formulaire | Règles de validation | Message d'erreur affiché |
|---|---|---|
| Inscription | `name` requis ; `email` requis, format e-mail, unicité vérifiée ; `password` requis, min 8 | Près du champ concerné (`field_error()`) + message global si l'e-mail existe déjà |
| Client | `first_name`/`last_name` requis ; `phone` requis, max 30 ; `email` optionnel, format e-mail | Près du champ concerné |
| Compagnie | `name` requis ; `description` optionnelle, max 255 | Près du champ concerné |
| Trajet | `category_id` requis, entier ; `name` requis ; `departure_city`/`arrival_city` requis ; `price` requis, numérique ; `duration_minutes`/`seats_available` requis, entiers ; `departure_time` requis | Près du champ concerné |
| Réservation | `customer_id` requis, entier ; `travel_date` requis, date valide ; au moins un trajet sélectionné | Près du champ + message global si aucun trajet choisi |
| Profil | `name` requis ; `email` requis, format e-mail (mot de passe actuel exigé si l'e-mail change) | Message global (mot de passe actuel requis / e-mail déjà utilisé) |
| Changer le mot de passe | `current_password` requis et vérifié ; `new_password` requis, min 8 | Message global |
| Réinitialisation du mot de passe | `password` requis, min 8, doit correspondre à sa confirmation | Message global |

---

## Étape 5 : Suppression logique et suppression définitive

- [ ] Champ `deleted_at` présent sur les entités concernées
- [ ] La suppression normale remplit `deleted_at` au lieu d'effacer la ligne
- [ ] Les listes et les recherches ignorent les lignes supprimées
- [ ] Suppression définitive réservée à l'administrateur
- [x] Règle appliquée aux données liées (blocage, cascade ou autre) documentée

**Règle choisie pour les données liées et justification :**

Choix explicite, documenté dans `docs/note_de_recherche.md` (piste 2.5) et dans le
`README` : ce projet reste en **suppression définitive avec confirmation** pour le
niveau 2 (la corbeille/suppression logique est rangée en niveau 3 par le cahier des
charges). L'intégrité est protégée autrement : un client, un trajet ou un compte
encore référencé par une réservation ne peut pas être supprimé (contrainte
`FOREIGN KEY ... ON DELETE RESTRICT`, vérifiée aussi côté contrôleur avec un
message clair) ; seules les lignes d'une réservation supprimée suivent en cascade
(`order_lines.order_id` en `ON DELETE CASCADE`), ce qui est sans risque puisqu'une
ligne de réservation n'a pas d'existence propre en dehors de sa réservation.

---

## Étape 6 : Tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [ ] | 11.12.2026 | ETU 1 |
| Chiffre d'affaires | [x] | 10.12.2026 | ETU 1 |
| Commandes en attente | [ ] | 11.12.2026 | ETU 1 |
| Choix de la période | [ ] | 11.12.2026 | ETU 1 |
| Graphique d'évolution adaptée à la donnée | [x] | 10.12.2026 | ETU 1 |
| Totaux identiques à ceux des listes | [x] | 10.12.2026 | ETU 1 |

**Ce qui manque pour cocher entièrement cette étape :** le tableau de bord affiche
4 indicateurs (clients enregistrés, réservations totales, chiffre d'affaires hors
annulations, départs à venir) mais pas de compteur « commandes du jour » ni
« commandes en attente » dédié — ce dernier est pourtant déjà calculé côté serveur
(`Order::countByStatus()`, passé à la vue sous `statusCounts`) mais n'est pas
affiché dans `app/views/dashboard/index.php`. La période du graphique (6 derniers
mois) est fixe, sans sélecteur.

**Type de graphique choisi et justification :** Graphique en barres (Chart.js,
`type: 'bar'`) pour le chiffre d'affaires par mois : adapté à une évolution
temporelle discrète (un mois = une barre), conformément au choix justifié dans
`docs/note_de_recherche.md` (piste 2.6).

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT strftime('%Y-%m', o.travel_date) AS month,
       COALESCE(SUM(ol.quantity * ol.unit_price), 0) AS revenue
FROM orders o
LEFT JOIN order_lines ol ON ol.order_id = o.id
WHERE o.travel_date >= date('now', '-6 months')
  AND o.status != 'annulee'
GROUP BY month
ORDER BY month
```

**Vérifié :** après création d'une réservation de test (2 places, 70 000 Ar), le
tableau de bord affichait bien 1 réservation, 70 000 Ar de chiffre d'affaires et le
trajet correspondant en tête du classement — cohérent avec la liste des
réservations.

---

## Étape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail
- [x] Changement de mot de passe avec saisie de l'ancien
- [x] Aucun champ « rôle » accepté dans une requête de profil
- [x] Test réalisé pour vérifier que le rôle ne peut pas être modifié depuis le profil

**Résultat du test :** `ProfileController::updateProfile()` ne lit que `name` et
`email` depuis la requête ; `role` n'y est jamais référencé. Test effectué en
conditions réelles : inscription d'un compte `utilisateur`, puis envoi d'une
requête `POST /profil` avec un champ `role=administrateur` ajouté en plus de
`name`/`email`/`_csrf`. **Résultat : la requête a réussi (profil mis à jour) mais
le rôle du compte est resté `utilisateur`** (vérifié ensuite dans `/comptes`
connecté en administrateur) — le champ `role` injecté a bien été ignoré par le
serveur.

---

## Étape 8 : Navigation et retours à l'utilisateur

- [ ] Fil d'Ariane sur les écrans de détail et de formulaire
- [x] Retour arrière et rafraîchissement sans perte de contexte
- [x] Message de succès et d'erreur après chaque action
- [x] Indicateur de chargement ou retour visuel après une action
- [x] État « liste vide » avec consigne
- [ ] Aucune trace technique affichée à l'utilisateur
- [x] Messages accompagnés d'un texte ou d'une icône, pas seulement de la couleur

**Écrans testés avec le bouton « retour » du navigateur et le rafraîchissement :**
Les listes (clients, trajets, réservations) gardent recherche/filtre/page dans
l'URL (`?q=...&page=...`), donc retour arrière et rafraîchissement les
reconstituent à l'identique. Pas de fil d'Ariane implémenté (seul le menu principal
met en surbrillance la section active) ; pas de gestionnaire d'erreurs global
personnalisé (page 500) au-delà de la désactivation de `display_errors` hors mode
debug — à ajouter si une page d'erreur générique est attendue.

---

## Étape 9 : Design finalisé

- [x] Charte d'une page (logo, couleur principale, couleur d'accent, ton des messages)
- [x] Composants cohérents (trois niveaux de boutons au maximum, champs et tableaux homogènes)
- [ ] Contraste du texte vérifié avec un outil (valeur mesurée : non réalisée)
- [x] Affichage correct sur téléphone
- [ ] Parcours « prendre une commande » testé auprès d'au moins une personne extérieure au binôme

**Remarques de la personne qui a testé et corrections apportées :** le contraste
automatisé n'a pas encore été mesuré et aucun test externe n'a été enregistré.
L'affichage mobile a été vérifié en émulant un viewport 375×812 : menu replié en
hamburger, tableaux en défilement horizontal, mise en page à une colonne, aucun
élément coupé.

---

## Étape 10 : Jalon final et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Maquettes et charte ajoutées au dépôt
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration réalisé sans erreur :**

- [ ] S'inscrire, puis se connecter
- [ ] Créer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Créer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le détail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un élément avec confirmation et vérifier le comportement des données liées
- [ ] Consulter le tableau de bord et vérifier la cohérence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

Ce scénario est la répétition finale à faire par le binôme devant l'enseignant ;
plusieurs équivalents ont déjà été vérifiés pendant la conversion SQLite
(inscription/connexion, création d'une réservation, refus 403 sur trois routes
protégées, cohérence tableau de bord/liste — voir étapes 2, 6 et 7 ci-dessus), mais
le parcours complet reste à rejouer tel quel par vous deux.

**Adresse du dernier commit :** https://github.com/FrancinoAdrien/Taxy_brousse_gestion/commit/44e258b

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Niveau 2 | Copilot SDK dans VS Code | Analyser le code, vérifier les fonctionnalités déjà présentes et mettre à jour le suivi d'avancement | Comparaison des contrôleurs, modèles, vues, SQL, README, historique Git et résultat de la migration SQLite | Remplacement des noms par les numéros ETU et étatage fidèle des fonctions faites ou restantes |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Aucun exemple significatif n'a été identifié lors de cette mise à jour : les affirmations ont été recoupées avec les routes, les contrôleurs, les modèles, les vues, la base SQLite et l'historique Git.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

Les requêtes et les vues doivent être vérifiées ensemble : une fonctionnalité n'est pas considérée comme terminée uniquement parce qu'un bouton existe ou qu'une requête a été préparée. Le binôme vérifie la route, le contrôle des rôles, l'action en base, le message utilisateur et le comportement après rafraîchissement.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11.12.2026 | Non mesurée | Migration SQLite vérifiée, état des fonctionnalités comparé au code et suivi niveau 2 mis à jour | Tri/débounce/filtres complets, tableau de bord enrichi, tests utilisateur, nettoyage Git et répétition finale | Mesures de contraste, volume de test et historique Git du second membre à finaliser par le binôme |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Architecture générale, catégories/trajets, listes/détails des entités, réservation en lien avec les clients, vérifications SQLite et documentation | 
| Membre 2 (ETU 2) | Schéma des réservations/lignes, créations et modifications, statuts, formulaires, validation et cohérence métier |

---

## Bilan du binôme

**Points réussis :** migration complète vers SQLite, authentification et rôles, CRUD des entités principales, réservations avec plusieurs lignes, tableau de bord et protections CSRF/autorisation.

**Difficultés principales du projet :** conversion initiale MySQL vers SQLite, maintien de la cohérence des données liées, adaptation du cahier des charges au métier taxi-brousse et suivi des fonctionnalités restantes.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** routage Flight, contrôleurs et modèles MVC, requêtes PDO préparées, sessions, rôles, CSRF, formulaires GET/POST, Post/Redirect/Get, jointures et intégrité des données.

**Points à reprendre avec l'enseignant :** choix du modèle de droits partagé pour les réservations plutôt que la restriction au créateur, stratégie finale sur tri/débounce/filtres, suppression définitive niveau 2, puis mesure du contraste et du test utilisateur.
