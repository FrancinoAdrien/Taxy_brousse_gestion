# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | VANOVASON Francino Adrien |
| ETU 1 (numéro étudiant du membre 1) | ETU002088 |
| Membre 2 (nom, prénom) | REALY Mark Arivony |
| ETU 2 (numéro étudiant du membre 2) | ETU002081 |
| Contexte choisi (gargote, papeterie, autre) | Autre : gestion d'une compagnie de taxi-brousse (clients, trajets, réservations) |
| Nom du projet | Taxi-Brousse Gestion |
| Adresse du dépôt Git | https://github.com/FrancinoAdrien/Taxy_brousse_gestion.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [x] Vérification de l'adresse e-mail fonctionnelle
- [x] Journal des actions sensibles consultable par l'administrateur
- [x] Historique des changements de statut visible dans le détail d'une commande
- [x] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** aucun point
bloquant. Reste du niveau 2 : tri par colonne cliquable et délai de déclenchement de la
recherche non faits. Voir
[`Avancement_binome_niveau3_partie1.md`](Avancement_binome_niveau3_partie1.md).

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | Terminé | 11.12.2026 |
| 2 | Alertes du tableau de bord | Terminé | 11.12.2026 |
| 3 | Préférences de l'utilisateur | Terminé | 11.12.2026 |
| 4 | Gestion de la perte de connexion | Terminé | 11.12.2026 |
| 5 | Contrôle qualité final | En cours | … |
| 6 | Jalon final du niveau 3 et démonstration | Terminé | 11.12.2026 |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [x] | 11.12.2026 | ETU 1 |
| Restauration d'un élément | [x] | 11.12.2026 | ETU 1 |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [x] | 11.12.2026 | ETU 2 |
| Restauration et suppression définitive écrites dans le journal | [x] | 11.12.2026 | ETU 2 |
| Règle appliquée aux données liées lors d'une restauration | [x] | 11.12.2026 | ETU 1 |

Implémentation : colonne `deleted_at` ajoutée à `customers`, `categories`, `products` et
`orders`. Le bouton « Supprimer » remplit `deleted_at` (méthodes `delete()` des modèles)
et toutes les listes, recherches, fiches et totaux du tableau de bord ignorent ces lignes.
Écran `/corbeille` (`app/controllers/TrashController.php`, `app/views/trash/index.php`) :
consultation et restauration pour le gestionnaire et l'administrateur, suppression
définitive pour l'administrateur seul (403 pour le gestionnaire). Les comptes utilisateurs
restent en suppression définitive (administrateur), journalisée.

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Restaurer un élément ne restaure que lui-même. On ne peut pas mettre à la corbeille un
client, un trajet ou une compagnie encore utilisé par des données actives (réservation ou
trajet). Une réservation ne peut être restaurée que si son client et ses trajets sont
actifs, et un trajet que si sa compagnie est active ; sinon un message demande de
restaurer d'abord l'élément parent. La suppression définitive d'un client, d'un trajet ou
d'une compagnie est refusée tant que des données liées existent, même dans la corbeille.
Justification : on ne crée jamais de réservation « orpheline », et la règle reprend le
`ON DELETE RESTRICT` déjà utilisé par les clés étrangères.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

Non : la corbeille n'est vidée que manuellement par l'administrateur. Les réservations
servent de trace financière (chiffre d'affaires) et une suppression automatique effacerait
des données sans action humaine identifiable dans le journal. Une purge automatique (par
exemple après 90 jours) pourrait être ajoutée plus tard si le volume devenait gênant.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | 11.12.2026 | ETU 2 |
| Alerte de commandes en retard | [x] | 11.12.2026 | ETU 2 |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [x] | 11.12.2026 | ETU 1 |
| Lien de chaque alerte vers la liste filtrée correspondante | [x] | 11.12.2026 | ETU 1 |
| Calcul des alertes réalisé côté base de données | [x] | 11.12.2026 | ETU 2 |

Implémentation : `Product::lowSeatAlerts()`, `Order::countLate()`, section « Alertes » de
`app/views/dashboard/index.php`. Chaque alerte a une icône, un intitulé en toutes lettres
(« Retard : », « Places basses : ») et un bouton « Voir la liste ». Les liens ouvrent
`/reservations?retard=1` ou `/reservations?trajet=…&date=…` ; ces filtres (et un filtre par
date) ont été ajoutés à la liste des réservations, avec un bandeau « Filtre actif ».

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : valeur fixe,
  `Product::LOW_SEATS_THRESHOLD = 3`. Le « stock » d'un trajet est le nombre de places du
  véhicule (`seats_available`) ; l'alerte porte sur les places restantes pour une date de
  départ à venir (capacité moins les places réservées, hors annulations et corbeille).
- Critère d'une commande en retard : réservation hors corbeille dont la date de voyage
  (`travel_date`) est passée alors que son statut est encore `en_attente` ou `confirmee`.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT p.id, p.name, p.seats_available, o.travel_date,
       p.seats_available - COALESCE(SUM(ol.quantity), 0) AS places_restantes
FROM products p
JOIN order_lines ol ON ol.product_id = p.id
JOIN orders o ON o.id = ol.order_id
WHERE o.status != 'annulee'
  AND o.deleted_at IS NULL
  AND o.travel_date >= date('now')
  AND p.is_active = 1
  AND p.deleted_at IS NULL
GROUP BY p.id, p.name, p.seats_available, o.travel_date
HAVING places_restantes <= :threshold
ORDER BY o.travel_date, places_restantes;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 11.12.2026 | ETU 1 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [x] | 11.12.2026 | ETU 1 |
| Activation et désactivation des notifications | [x] | 11.12.2026 | ETU 2 |
| Préférences enregistrées côté serveur | [x] | 11.12.2026 | ETU 2 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [x] | 11.12.2026 | ETU 1 |

Implémentation : plutôt qu'une table `UserPreference`, deux colonnes ont été ajoutées à la
table existante `users` : `locale` (`fr` ou `en`) et `notifications_enabled`. Il n'y a
qu'une valeur par utilisateur, donc une table séparée n'apportait rien (règle du projet :
réutiliser une table existante). Formulaire « Préférences » dans le profil
(`POST /profil/preferences`). La langue est rechargée depuis la base à chaque connexion
(`Auth::login()`). Les notifications : l'agent qui a créé une réservation reçoit un
e-mail quand quelqu'un d'autre en change le statut.

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Un fichier PHP par langue (`app/lang/fr.php`, `app/lang/en.php`) qui renvoie un tableau
`clé => texte`, et une fonction `__('cle')` ajoutée dans `app/core/helpers.php`, à côté des
fonctions déjà présentes (`field_error()`, `status_badge()`). Si une clé manque en
anglais, le texte français est utilisé. Sont traduits : le menu, le titre, le pied de
page, le tableau de bord et ses alertes, le profil, la corbeille, le journal et les
messages hors ligne. Justification : pas de dépendance supplémentaire, textes regroupés
au même endroit, ajout d'une langue = un fichier de plus.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 11.12.2026 | ETU 2 |
| Saisie du formulaire conservée après l'échec | [x] | 11.12.2026 | ETU 2 |
| Bouton pour réessayer | [x] | 11.12.2026 | ETU 1 |
| Détection de l'état en ligne ou hors ligne | [x] | 11.12.2026 | ETU 1 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [x] | 11.12.2026 | ETU 2 |

Implémentation (`public/assets/js/app.js`, `app/core/Idempotency.php`, route `GET /ping`) :
- bandeau « Vous êtes hors ligne » piloté par les événements `online` / `offline` ;
- avant chaque envoi d'un formulaire POST, le navigateur interroge `/ping` (5 s au plus) ;
  en cas d'échec, la page n'est pas quittée (saisie conservée) et un message avec un
  bouton « Réessayer » s'affiche dans le formulaire ;
- chaque formulaire POST reçoit un identifiant unique caché (`_idempotency`) ; la création
  d'un client, d'une compagnie, d'un trajet ou d'une réservation mémorise cet identifiant
  en session, et un nouvel envoi avec le même identifiant renvoie vers l'élément déjà créé.

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Formulaire « Nouveau client » rempli dans le navigateur, puis serveur arrêté
(`docker stop`) pour simuler la coupure, et clic sur « Enregistrer ». Résultat : message
« Envoi impossible : la connexion au serveur a échoué. Votre saisie est conservée. » avec
le bouton « Réessayer », et les champs toujours remplis. Serveur relancé, clic sur
« Réessayer » : un seul client créé, fiche affichée avec « Client créé avec succès ».
Doublon : le même formulaire de réservation envoyé deux fois avec le même identifiant a
donné une seule réservation (les deux envois redirigent vers `/reservations/3`) ; un
nouvel identifiant crée bien une nouvelle réservation. Bandeau hors ligne : il apparaît
quand le navigateur passe hors ligne et disparaît au retour de la connexion.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Si la connexion tombe après que le serveur a enregistré la réservation mais avant que la
réponse n'arrive, l'utilisateur croit à un échec et renvoie le même formulaire : le
serveur en crée une deuxième. Chaque formulaire porte donc un identifiant unique ; le
serveur le mémorise à la première création et redirige vers l'élément existant si le même
identifiant revient.

---

## Étape 5 : Contrôle qualité final

- [x] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [x] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [x] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [x] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Tests automatisés sur les parcours critiques

Détails : `.env`, `database/*.sqlite` et les fichiers `*.log` (dont
`storage/logs/mail.log`) sont ignorés par `.gitignore` ; `.env.example` ne contient que
des valeurs d'exemple ; `seed.sql` ne contient que des mots de passe hachés. Droits
vérifiés : `/corbeille` en 403 pour un utilisateur, suppression définitive en 403 pour un
gestionnaire, `/admin/journal` en 403 pour utilisateur et gestionnaire, `/profil/preferences`
réservé aux comptes connectés. `php database/migrate.php` recrée la base sans erreur
(PHP 8.3 et 8.5), et `database/migrations/niveau3.sql` a été testé sur une base du
niveau 2. Toutes les pages principales répondent sans avertissement PHP. La relecture sur
téléphone par le binôme reste à faire.

**Faiblesses connues du projet, expliquées honnêtement :** pas de tri par colonne cliquable
ni de recherche à déclenchement différé (niveau 2) ; traduction anglaise limitée aux
libellés principaux (formulaires et messages de validation en français) ; la protection
anti-doublon est gardée en session (elle ne couvre pas un renvoi depuis une autre
session) ; pas de limite du nombre de tentatives de connexion (seulement journalisées) ;
réservations partagées entre tous les agents ; tests automatisés limités à l'API des
réservations (`tests/v1.sh`, `tests/v2.sh`, ajoutés pendant le TP webservice), aucun test
des pages web.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [x] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [x] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [x] Vérifier une adresse e-mail à l'inscription
- [x] Changer le statut d'une commande et consulter son historique
- [x] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [x] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [x] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [x] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [x] Simuler une perte de connexion pendant un envoi de formulaire

Chaque point a été rejoué sans erreur le 11.12.2026 (voir étape 5 de la partie 1 et
étapes 1 à 4 ci-dessus). `seed.sql` contient deux réservations qui déclenchent les
alertes (une en retard, un départ presque complet). La répétition devant l'enseignant
reste à faire par le binôme.

**Adresse du dernier commit : https://github.com/FrancinoAdrien/Taxy_brousse_gestion/commit/5fdc476** (« Complet: niveau 3 »)

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Niveau 2 | Copilot SDK dans VS Code | Analyser le code, vérifier les fonctionnalités présentes et mettre à jour le suivi d'avancement | Comparaison des contrôleurs, modèles, vues, SQL, README et historique Git | Noms remplacés par les numéros ETU, état fidèle des fonctions faites ou restantes |
| 1 à 4 | Claude Code (Claude Opus 5.5) | Réaliser la corbeille, les alertes, les préférences et la gestion de la perte de connexion en réutilisant les tables et mécanismes existants | Requêtes SQL testées sur SQLite ; scénarios rejoués par requêtes HTTP et dans le navigateur (coupure du serveur, double envoi, changement de langue) | Préférences en colonnes de `users` au lieu d'une table `UserPreference` ; seuil de stock adapté aux places d'un trajet |
| 5 | Claude Code (Claude Opus 5.5) | Contrôle qualité : syntaxe PHP, recréation de la base, droits sur les nouvelles routes, PHP 8.3 | Code HTTP de chaque route avec chaque rôle ; script de migration testé sur une base du niveau 2 | `README` corrigé (comptes de démonstration, envoi des e-mails, fonctions non terminées) |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Le `README` rédigé avec l'aide de l'IA au niveau 2 annonçait trois comptes de
démonstration et une démonstration avec `guichet@taxibrousse.mg`, alors que `seed.sql` ne
créait que le compte administrateur. Repéré en comparant le `README` avec `seed.sql`, puis
corrigé : les comptes gestionnaire et guichet sont maintenant créés par `seed.sql`.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

L'idempotence d'un envoi de formulaire : désactiver le bouton empêche un double clic, mais
ne protège pas contre un nouvel essai après une coupure réseau. Seul le serveur peut
garantir l'absence de doublon, en reconnaissant qu'un même formulaire (même identifiant
unique) a déjà été traité.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11.12.2026 | Non mesurée | Suppression logique et corbeille, alertes et filtres, préférences (langue, notifications), gestion hors ligne et anti-doublon, contrôle qualité, `README` | Relecture sur téléphone, commit et envoi sur le dépôt, répétition de la démonstration | PHP absent de la machine : tests faits avec Docker |

---

## Répartition du travail pour la partie 2

Répartition équilibrée : 10 tâches pour chaque membre sur les étapes 1 à 4.

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Écran de la corbeille, restauration et règle des données liées ; affichage des alertes (texte et icône) et liens vers les listes filtrées ; colonnes de préférences, choix de la langue et fichiers de traduction, préférences retrouvées après reconnexion ; bouton « Réessayer » et détection en ligne / hors ligne |
| Membre 2 (ETU 2) | Suppression définitive réservée à l'administrateur et journalisation de la corbeille ; requêtes SQL des alertes (places basses, retards) ; notifications par e-mail et enregistrement des préférences ; message d'échec réseau, saisie conservée et protection anti-doublon côté serveur |

---

## Bilan final du projet

**Points réussis :** base SQLite recréable par script, authentification et rôles contrôlés
côté serveur, CRUD des clients, compagnies et trajets, réservations à plusieurs lignes,
tableau de bord avec graphique et alertes, et tout le niveau 3 : mot de passe oublié
sécurisé, vérification d'e-mail, journal, historique des statuts, corbeille, préférences
en deux langues et gestion de la perte de connexion sans doublon.

**Difficultés principales du projet :** conversion initiale de MySQL vers SQLite,
adaptation des entités génériques au métier du taxi-brousse (stock → places restantes par
départ), travail sur une seule machine, et ajout de la suppression logique sur toutes les
requêtes existantes sans casser les totaux du tableau de bord.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :**
routage FlightPHP vers des contrôleurs, séparation MVC, requêtes PDO préparées,
paramètres GET pour les filtres et POST pour les actions, sessions et contrôle des rôles
à chaque route, jeton CSRF, Post/Redirect/Get, clés étrangères `RESTRICT`/`CASCADE`,
suppression logique, transactions, jetons hachés et expirants, codes HTTP (403, 404),
requête `fetch` de test et idempotence.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** au
niveau 1, l'IA a surtout servi à produire du code et de la documentation. Au niveau 3,
chaque fonction a été vérifiée par des tests réels (codes HTTP, contenu de la base,
navigateur), ce qui a permis de repérer des erreurs passées : page 404 renvoyée avec le
code 200, comptes de démonstration absents du `seed.sql`.

**Points à reprendre avec l'enseignant :** règle des données liées dans la corbeille ;
définition du « stock bas » pour des trajets (3 places restantes par départ) ; choix de
colonnes dans `users` au lieu d'une table `UserPreference` ; portée de la traduction
anglaise ; tri par colonne du niveau 2 restant à faire.
