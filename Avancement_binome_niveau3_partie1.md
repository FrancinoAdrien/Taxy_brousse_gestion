# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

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
| Contexte choisi (gargote, papeterie, autre) | Autre : gestion d'une compagnie de taxi-brousse (clients, trajets, réservations) |
| Nom du projet | Taxi-Brousse Gestion |
| Adresse du dépôt Git | https://github.com/FrancinoAdrien/Taxy_brousse_gestion.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [ ] Tri, recherche et filtres fonctionnent côté serveur
- [x] La suppression logique (`deleted_at`) fonctionne
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** la recherche
textuelle et les filtres (statut, compagnie, et désormais date de voyage et trajet) sont
faits côté serveur, mais il manque toujours le tri par colonne cliquable (`ORDER BY` fixe)
et le délai de déclenchement (debounce) de la recherche. La suppression logique
(`deleted_at`) a été ajoutée pendant ce niveau (voir partie 2, corbeille). Correction faite
au passage : la page 404 était renvoyée avec le code HTTP 200 ; elle renvoie maintenant
bien 404 (`public/index.php`).

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé | 11.12.2026 |
| 2 | Vérification de l'adresse e-mail | Terminé | 11.12.2026 |
| 3 | Journal des actions sensibles | Terminé | 11.12.2026 |
| 4 | Historique des changements de statut des commandes | Terminé | 11.12.2026 |
| 5 | Tests de sécurité de la partie 1 | Terminé | 11.12.2026 |
| 6 | Jalon de la partie 1 | En cours | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 10.12.2026 | ETU 1 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 10.12.2026 | ETU 1 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 11.12.2026 | ETU 2 |
| Page de saisie du nouveau mot de passe | [x] | 10.12.2026 | ETU 2 |
| Jeton à usage unique, invalidé après emploi | [x] | 10.12.2026 | ETU 1 |
| Message identique que le compte existe ou non | [x] | 11.12.2026 | ETU 2 |
| Limite du nombre de demandes par adresse ou par période | [x] | 11.12.2026 | ETU 1 |

Implémentation : routes `GET/POST /mot-de-passe-oublie` et
`GET/POST /reinitialiser-mot-de-passe/@token` (`public/index.php`), méthodes
`forgotPassword()`, `resetPasswordForm()` et `resetPassword()` de
`app/controllers/AuthController.php`, méthodes `setResetToken()`,
`findByValidResetTokenHash()` et `clearResetToken()` de `app/models/User.php`.

Ajouts du niveau 3 :
- **Limite** : au plus 3 demandes par compte et 10 demandes par adresse IP sur 15 minutes,
  comptées dans le journal (`AuditLog::countRecent()`). Au-delà, aucun e-mail n'est envoyé.
- **Message identique** : le lien n'est plus affiché à l'écran en mode debug (il révélait
  l'existence du compte). Le message est le même que le compte existe ou non, et aussi
  quand la limite est atteinte.

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 1 heure
  (`datetime('now', '+1 hour')` dans `User::setResetToken()`). C'est assez long pour
  ouvrir sa boîte mail, et assez court pour limiter le temps pendant lequel un lien
  intercepté ou oublié peut servir.
- Jeton stocké en clair ou haché, avec la raison : haché. Le jeton (64 caractères
  hexadécimaux, `bin2hex(random_bytes(32))`) n'est envoyé qu'à l'utilisateur ; la base
  ne garde que son empreinte SHA-256 (`reset_token_hash`). Si la base fuit, les jetons en
  cours ne sont pas réutilisables. Un hachage rapide suffit ici car le jeton est aléatoire
  et long, contrairement à un mot de passe (bcrypt).
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : les deux. Envoi
  réel par SMTP avec PHPMailer (`app/core/Mailer.php`, variables `MAIL_*` du `.env`). En
  local (`APP_DEBUG=true`), chaque e-mail est aussi écrit dans `storage/logs/mail.log`
  (ignoré par Git) ; si `MAIL_USERNAME` est vide, seul ce fichier est utilisé.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le lien de réinitialisation vaut autant que le mot de passe : quiconque le possède peut
prendre le compte. S'il expire (1 h) et est effacé dès qu'il a servi
(`User::clearResetToken()`), un lien retrouvé plus tard dans une boîte mail, un
historique ou un log ne permet plus de changer le mot de passe une seconde fois.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11.12.2026 | ETU 2 |
| Lien de vérification envoyé à l'inscription | [x] | 11.12.2026 | ETU 2 |
| Renvoi possible du lien | [x] | 11.12.2026 | ETU 1 |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11.12.2026 | ETU 1 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11.12.2026 | ETU 2 |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11.12.2026 | ETU 2 |

Implémentation : colonnes `email_verified_at`, `pending_email`, `email_token_hash` et
`email_token_expires_at` ajoutées à la table `users` (pas de nouvelle table). Le lien
`/verifier-email/@token` est valable 24 h, stocké haché et à usage unique
(`AuthController::verifyEmail()`). Le renvoi se fait depuis le profil
(`POST /verifier-email/renvoyer`, 3 envois au plus par 15 minutes). Lors d'un
changement d'adresse, la nouvelle adresse est mise dans `pending_email` et le lien est
envoyé à cette nouvelle adresse ; `email` ne change qu'au clic (`User::confirmEmail()`).
Les comptes de démonstration sont déjà vérifiés dans `seed.sql`.

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Un compte non vérifié peut se connecter, voir son profil, renvoyer le lien et se
déconnecter. Toutes les autres pages (clients, trajets, compagnies, réservations, tableau
de bord) le renvoient vers le profil avec un message (`Middleware::requireRole()` vérifie
`Auth::isVerified()`). Justification : sans adresse prouvée, la réinitialisation du mot de
passe pourrait envoyer le lien à une adresse qui n'appartient pas à l'utilisateur ; on ne
donne donc pas accès aux données métier, mais on laisse le moyen de régler le problème.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [x] | 11.12.2026 | ETU 1 |
| Connexions échouées enregistrées | [x] | 11.12.2026 | ETU 1 |
| Suppressions (logiques et définitives) enregistrées | [x] | 11.12.2026 | ETU 2 |
| Changements de rôle enregistrés | [x] | 11.12.2026 | ETU 2 |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11.12.2026 | ETU 1 |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11.12.2026 | ETU 1 |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11.12.2026 | ETU 2 |

Implémentation : table `audit_logs` (utilisateur, action, élément concerné, détails,
adresse IP, date), modèle `app/models/AuditLog.php`, contrôleur
`app/controllers/AuditLogController.php`, vue `app/views/audit/index.php` (20 lignes par
page, filtres action / utilisateur / du / au). Vérifié : aucune ligne du journal ne
contient un mot de passe saisi ni un jeton (recherche dans la table après les tests).

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| Connexion échouée (`login_failed`) | Repérer les tentatives de deviner un mot de passe (adresse saisie et IP gardées, jamais le mot de passe) |
| Demande de réinitialisation (`password_reset_requested`) | Savoir qui demande des liens et servir de compteur pour la limite des demandes |
| Mot de passe réinitialisé (`password_reset_completed`) | Un mot de passe changé hors connexion doit pouvoir être retrouvé en cas de vol de compte |
| Lien de vérification envoyé / adresse vérifiée (`email_verification_sent`, `email_verified`) | Suivre les changements d'adresse, qui servent ensuite à réinitialiser le mot de passe |
| Changement de rôle (`role_changed`) | Une élévation de droits doit toujours pouvoir être attribuée à un administrateur précis |
| Compte supprimé (`user_deleted`) | Action irréversible sur un compte |
| Mise à la corbeille, restauration, suppression définitive (`record_trashed`, `record_restored`, `record_purged`) | Savoir qui a supprimé ou remis quoi ; la suppression définitive est irréversible |
| Changement de statut d'une réservation (`order_status_changed`) | Une annulation a un impact sur le chiffre d'affaires |
| Préférences modifiées (`preferences_updated`) | Trace simple des réglages du compte (langue, notifications) |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [x] | 11.12.2026 | ETU 2 |
| Enregistrement automatique à chaque changement de statut | [x] | 11.12.2026 | ETU 2 |
| Affichage chronologique dans le détail d'une commande | [x] | 11.12.2026 | ETU 1 |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 11.12.2026 | ETU 1 |

Implémentation : table `order_status_history`. Une ligne est ajoutée à la création de la
réservation (ancien statut vide) puis à chaque changement, dans la même transaction que
la mise à jour (`Order::createWithLines()`, `Order::updateStatus()`). Les transitions sont
dans `Order::TRANSITIONS` et vérifiées dans `OrderController::updateStatus()` ; la liste
déroulante du détail ne propose que les statuts permis pour le rôle connecté.

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| `en_attente` | `confirmee`, `annulee` | utilisateur, gestionnaire, administrateur |
| `confirmee` | `terminee` | utilisateur, gestionnaire, administrateur |
| `confirmee` | `annulee` | gestionnaire, administrateur |
| `annulee` | aucun (état final) | — |
| `terminee` | aucun (état final) | — |

---

## Étape 5 : Tests de sécurité de la partie 1

Tests rejoués le 11.12.2026 sur le serveur PHP intégré (Docker, PHP 8.5 puis PHP 8.3),
avec des requêtes HTTP conservant les cookies et dans le navigateur.

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Conforme : date d'expiration passée dans la base, le lien renvoie vers `/mot-de-passe-oublie` avec « Ce lien de réinitialisation est invalide ou a expiré. » |
| Jeton de réinitialisation déjà utilisé | Refusé | Conforme : après le changement de mot de passe, le même lien affiche le même message de refus |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Conforme : même message, mot pour mot, pour `inconnu@x.mg` et pour `guichet@taxibrousse.mg` ; aucun lien à l'écran |
| Plusieurs demandes rapprochées | Limite appliquée | Conforme : 5 demandes en moins de 15 min pour le même compte, seulement 3 e-mails envoyés ; les suivantes sont notées « Limite atteinte » dans le journal, avec le même message à l'écran |
| Accès au journal avec un compte non administrateur | Refus (403) | Conforme : `/admin/journal` renvoie 403 pour `guichet@…` (utilisateur) et pour `gestionnaire@…` |
| Changement de statut non autorisé par un utilisateur | Refus | Conforme : un utilisateur qui envoie `confirmee` → `annulee` reçoit « Changement de statut non autorisé… » et le statut ne change pas ; `annulee` → `confirmee` est refusé même pour le gestionnaire |

**Autres tests réalisés :**
- Inscription : l'accès à `/clients` renvoie vers `/profil` tant que l'adresse n'est pas
  vérifiée ; il fonctionne (200) après le clic sur le lien ; le lien réutilisé est refusé.
- Changement d'adresse : après la demande, `email` reste l'ancienne adresse et
  `pending_email` contient la nouvelle ; après le clic, la nouvelle adresse remplace
  l'ancienne.
- L'historique d'une réservation affiche bien création, confirmation puis annulation, avec
  la date et l'auteur.
- Le journal ne contient aucun mot de passe ni jeton (recherche dans `audit_logs`).
- Les tests du niveau 2 restent valables (accès 403 par URL, champ `role` ignoré dans le
  profil).

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [x] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

Remarques : le `README` liste maintenant les trois comptes de démonstration créés par
`seed.sql` (administrateur, gestionnaire, agent de guichet) et explique l'envoi réel ou
simulé des e-mails. Pour une base déjà existante, le script séparé
`database/migrations/niveau3.sql` ajoute les colonnes et tables du niveau 3. Le commit et
l'envoi sur le dépôt restent à faire par le binôme.

**Adresse du dernier commit : À préciser après l'envoi du niveau 3** (dernier commit connu,
niveau 2 : https://github.com/FrancinoAdrien/Taxy_brousse_gestion/commit/44e258b)

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| 1 à 4 | Claude Code (Claude Opus 5.5) | Compléter le mot de passe oublié (limite, message identique) et réaliser la vérification d'e-mail, le journal et l'historique des statuts en réutilisant l'existant | Relecture du code ; schéma et requêtes testés avec SQLite ; syntaxe PHP vérifiée ; scénarios rejoués par requêtes HTTP et dans le navigateur | Colonnes ajoutées à `users` plutôt qu'une nouvelle table ; lien de debug retiré de l'écran (il révélait les comptes) et remplacé par `storage/logs/mail.log` |
| 5 | Claude Code (Claude Opus 5.5) | Rejouer les tests de sécurité et corriger les erreurs trouvées | Comparaison des codes HTTP, des messages et du contenu de la base avant et après chaque action | Correction du code HTTP de la page 404 (200 → 404) |
| Suivi | Claude Code (Claude Opus 5.5) | Remplir ce fichier à partir du code et des résultats des tests | Chaque case cochée correspond à un fichier et à un test cités ci-dessus | Répartition des tâches équilibrée entre ETU 1 et ETU 2 |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Au niveau 2, le code produit avec l'aide de l'IA appelait `http_response_code(404)` pour
la page introuvable, et le suivi affirmait que `/clients/9999` renvoyait une page 404. En
vérifiant le code HTTP réel avec `curl` pendant les tests du niveau 3, on a vu que la page
« 404 » était envoyée avec le code 200 : Flight remplaçait le code. Corrigé avec
`Flight::response()->status(404)` et revérifié (404 pour `/clients/9999` et pour une
adresse inconnue).

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 10.12.2026 | Non mesurée | Mot de passe oublié : jeton haché à usage unique valable 1 h, envoi SMTP (PHPMailer) | Limite des demandes, vérification de l'e-mail, journal, historique des statuts | Une seule machine disponible pour le binôme |
| 11.12.2026 | Non mesurée | Limite des demandes et message identique, vérification de l'e-mail, journal `/admin/journal`, historique et transitions de statut, tests de sécurité, correction du code 404 | Commit et envoi sur le dépôt, tri par colonne du niveau 2 | PHP absent de la machine : tests faits avec Docker |

---

## Répartition du travail pour la partie 1

Répartition équilibrée : 12 tâches pour chaque membre sur les étapes 1 à 4.

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Page de demande, jeton expirant à usage unique et limite des demandes (mot de passe oublié) ; renvoi du lien et blocage de l'accès avant vérification ; table `audit_logs`, journalisation des connexions échouées, écran `/admin/journal` avec pagination et filtres ; affichage de l'historique et contrôle des transitions de statut |
| Membre 2 (ETU 2) | Envoi des e-mails (SMTP et fichier de log), page du nouveau mot de passe et message identique ; colonnes de vérification, lien envoyé à l'inscription, changement d'adresse avec confirmation ; journalisation des suppressions et des rôles, absence de données sensibles dans le journal ; table d'historique et enregistrement automatique des statuts |

---

## Bilan de la partie 1

**Points réussis :** les trois fonctions de sécurité du compte sont en place et testées :
mot de passe oublié complet (jeton haché, expirant, à usage unique, message neutre,
limite des demandes), vérification de l'adresse avec changement d'adresse sécurisé, journal
des actions sensibles consultable et filtrable par l'administrateur, historique et
transitions de statut contrôlées côté serveur.

**Difficultés principales :** travailler sur une seule machine sans PHP installé (tests
faits avec Docker) ; choisir où stocker les nouvelles données en réutilisant la base
existante (colonnes dans `users` plutôt que nouvelles tables) ; garder un message
identique même quand la limite des demandes est atteinte.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :**
un lien envoyé par e-mail est un « mot de passe temporaire » : on ne garde que son
empreinte en base, il a une durée de vie courte et il ne sert qu'une fois. La réponse du
site ne doit pas permettre de savoir si une adresse possède un compte, même en mode debug
ou quand une limite est atteinte.

**Points à reprendre avec l'enseignant :** limite des demandes par compte et par adresse IP
(valeurs 3 et 10 sur 15 minutes) ; règle d'accès avant vérification de l'e-mail ;
transitions de statut retenues (l'utilisateur ne peut pas annuler une réservation
confirmée) ; journalisation de l'adresse saisie lors d'une connexion échouée.
