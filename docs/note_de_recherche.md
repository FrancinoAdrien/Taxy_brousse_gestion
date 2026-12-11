# Note de recherche — Application de gestion de taxi-brousse

Ce document répond, piste par piste, aux questions posées par le cahier des charges (sections 4 et 6). Chaque réponse tient en 3 à 5 lignes, s'appuie sur au moins une source fiable, et précise quand nécessaire le choix retenu pour **ce projet** (gestion de compagnies de taxi-brousse, trajets, clients/passagers, réservations) en FlightPHP + MySQL.

## 1. Authentification et sécurité

### 1.1 Comment stocker un mot de passe en sécurité ?

Un mot de passe ne doit jamais être stocké en clair ni avec un simple hachage rapide (MD5, SHA-1) : il faut un algorithme de hachage lent et salé, conçu pour résister au brute-force. L'OWASP classe aujourd'hui Argon2id en première recommandation, puis scrypt, puis bcrypt (coût ≥ 10) en option historique quand les deux premiers ne sont pas disponibles. **Choix du projet** : PHP fournit nativement `password_hash()`/`password_verify()`, qui utilisent bcrypt par défaut (et gèrent le sel automatiquement) ; c'est l'approche retenue pour la table `users`, car elle évite toute implémentation manuelle de hachage.

Sources : [OWASP Password Storage Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Password_Storage_Cheat_Sheet.html), [PHP Manual — password_hash](https://www.php.net/manual/fr/function.password-hash.php).

### 1.2 Session ou jeton (token) : quelle différence ?

Une session est **stateful** : le serveur conserve les données de connexion et ne transmet au client qu'un identifiant (cookie), ce qui permet de révoquer l'accès instantanément en détruisant la session côté serveur. Un jeton (JWT) est **stateless** : il contient lui-même les informations signées et peut être vérifié sans aller interroger une base, ce qui facilite la montée en charge sur plusieurs serveurs, mais rend la révocation immédiate difficile (le jeton reste valide jusqu'à expiration). **Choix du projet** : sessions PHP natives (`session_start()`), car l'application est un monolithe rendu côté serveur sans API séparée ; les cookies de session doivent porter les attributs `Secure` et `HttpOnly` et être servis en HTTPS.

Sources : [Auth0 — Session Tokens vs JWTs](https://auth0.com/intro-to-iam/session-tokens-vs-jwts), [OWASP Session Management Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html).

### 1.3 Authentification et autorisation : quelle différence ? Où vérifier les droits ?

L'authentification répond à « qui êtes-vous ? » (vérifier l'identité, ex. email + mot de passe) ; l'autorisation répond à « qu'avez-vous le droit de faire ? » (vérifier qu'un rôle donné peut accéder à une ressource ou une action). Les deux doivent être vérifiées **côté serveur**, jamais seulement en masquant un bouton côté client, car un utilisateur peut toujours appeler directement une URL. **Choix du projet** : un middleware exécuté avant chaque contrôleur vérifie d'abord la session (authentification), puis compare le rôle de l'utilisateur à la liste des rôles autorisés pour la route demandée (autorisation), avant d'exécuter l'action.

Sources : [OWASP Access Control Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Access_Control_Cheat_Sheet.html).

### 1.4 Quelles modifications de profil demandent une vérification supplémentaire ?

Les modifications sensibles — changement de mot de passe, changement d'adresse e-mail, changement de rôle — doivent exiger la ressaisie du mot de passe actuel, même si l'utilisateur est déjà connecté, car une session active peut avoir été détournée (poste partagé, vol de cookie). L'OWASP recommande explicitement de vérifier le mot de passe courant avant tout changement de mot de passe, et de notifier l'utilisateur par un autre canal après un changement réussi. **Choix du projet** : le formulaire « Profil » redemande le mot de passe actuel pour changer le mot de passe ou l'e-mail ; le changement de rôle reste réservé à l'administrateur, jamais à l'utilisateur lui-même.

Sources : [OWASP Authentication Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Authentication_Cheat_Sheet.html), [OWASP Forgot Password Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Forgot_Password_Cheat_Sheet).

## 2. Navigation et architecture web

### 2.1 Que désigne une route ? Comment traiter une adresse inexistante ?

Une route associe un couple (méthode HTTP, chemin d'URL) à un traitement précis ; c'est le mécanisme qui dirige une requête entrante vers le bon contrôleur. Quand aucune route ne correspond à l'adresse demandée, le serveur doit répondre avec le code **404 Not Found**, accompagné d'une page lisible expliquant que la ressource n'existe pas (plutôt qu'une erreur technique brute). **Choix du projet** : FlightPHP expose `Flight::route()` pour déclarer chaque route et un callback `Flight::map('notFound', ...)` pour personnaliser la page 404 — utilisée ici pour toute URL ou identifiant de trajet/client/réservation inconnu.

Sources : [MDN — 404 Not Found](https://developer.mozilla.org/en/docs/Web/HTTP/Reference/Status/404), [FlightPHP — Routing](https://docs.flightphp.com/learn/routing).

### 2.2 Pagination côté client ou côté serveur ? Comment trier et filtrer sans tout charger ?

La pagination côté client (tout charger puis découper dans le navigateur) convient à de petits volumes (quelques milliers de lignes au plus) mais gaspille de la bande passante et de la mémoire dès que les données grandissent. La pagination côté serveur renvoie une page à la fois via `LIMIT`/`OFFSET` (ou pagination par curseur pour de très gros volumes) et doit alors gérer le tri et le filtre **au même endroit** : si le serveur pagine, un tri ou un filtre appliqué seulement côté client ne porterait que sur la page affichée et donnerait des résultats faux. **Choix du projet** : tri, recherche et filtres sont traduits en clauses SQL (`WHERE`, `ORDER BY`, `LIMIT`) exécutées par le serveur pour les listes clients/trajets/réservations, qui peuvent grossir avec l'activité.

Sources : [TanStack Table — Client-Side vs Server-Side](https://tanstack.com/table/latest/docs/guide/client-side-vs-server-side).

### 2.3 En quoi consiste le problème N+1 ? Comment réagir à un identifiant inexistant ?

Le problème N+1 survient quand on exécute une requête pour récupérer une liste de N éléments, puis une requête supplémentaire par élément pour ses données liées, soit N+1 requêtes au lieu d'une ou deux. La solution standard est le chargement anticipé (« eager loading ») : une jointure SQL ou une requête groupée (`IN (...)`) qui récupère les données liées en une seule fois. **Choix du projet** : la liste des réservations récupère client et trajet via `JOIN` en une requête plutôt qu'une requête par ligne. Pour un identifiant inexistant (ex. `/clients/9999`), le contrôleur vérifie que la ligne existe avant d'afficher la fiche et renvoie une page 404 sinon, plutôt qu'une erreur SQL brute.

Sources : [Baeldung — ORM N+1 Select Problem](https://www.baeldung.com/cs/orm-n-plus-one-select-problem), [MDN — 404 Not Found](https://developer.mozilla.org/en/docs/Web/HTTP/Reference/Status/404).

### 2.4 Où valider les données ? Comment éviter le double envoi ?

La validation doit toujours avoir lieu **côté serveur**, dans le contrôleur, avant toute écriture en base : une validation uniquement en JavaScript peut être contournée (formulaire désactivé, requête rejouée). Une validation côté client reste utile en complément pour le confort (retour immédiat), mais jamais comme seule protection. Pour éviter le double envoi (double-clic, retour arrière du navigateur), le pattern **Post/Redirect/Get** redirige vers une page de confirmation en GET après un POST réussi, complété par un jeton anti-CSRF à usage unique qui invalide toute resoumission du même formulaire. **Choix du projet** : chaque formulaire de création/modification embarque un jeton CSRF de session, vérifié et régénéré côté serveur à chaque soumission.

Sources : [OWASP CSRF Prevention Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html).

### 2.5 Suppression logique ou définitive ? Que devient une donnée liée ?

La suppression logique (marquer une ligne `deleted_at` sans l'effacer, avec une « corbeille » pour restaurer) protège contre les erreurs humaines et conserve l'historique, mais ajoute de la complexité (filtrer partout les lignes supprimées). La suppression définitive est plus simple mais irréversible. Le cahier des charges range explicitement la corbeille en niveau 3 avancé : ce projet (niveau 2) retient donc la **suppression définitive avec confirmation explicite** (boîte de dialogue), tout en protégeant l'intégrité référentielle : un client ou un trajet encore référencé par une réservation ne peut pas être supprimé tant que ses réservations existent (contrainte de clé étrangère `RESTRICT`), ce qui évite de laisser des commandes orphelines.

Source : cahier des charges du projet (section 7, niveaux de réalisation) ; [OWASP Access Control Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Access_Control_Cheat_Sheet.html) pour la nécessité de confirmer les actions destructrices.

### 2.6 Quels indicateurs pour ce métier (taxi-brousse) ? Quel graphique pour quelle donnée ?

Les tableaux de bord utilisés par des opérateurs de transport routier de voyageurs suivent typiquement : le taux d'occupation/remplissage par trajet, le chiffre d'affaires par trajet ou par compagnie, et le nombre de réservations dans le temps. Un graphique en courbes ou en barres convient à une évolution temporelle (réservations par mois), tandis qu'un graphique en barres horizontales ou un classement convient à une comparaison entre trajets ou compagnies. **Choix du projet** : le tableau de bord affiche 4 indicateurs clés (réservations du mois, chiffre d'affaires du mois, nombre de clients, nombre de trajets actifs) et un graphique en barres (Chart.js) du nombre de réservations par mois sur les 6 derniers mois.

Sources : [Aptean — Transportation KPIs](https://www.aptean.com/en-NZ/insights/blog/transportation-kpis-you-should-track), [Baeldung/Metro Magazine — Using Metrics to Manage Motorcoach Operations](https://www.metro-magazine.com/articles/using-metrics-to-manage-motorcoach-operations). Il n'existe pas de liste d'indicateurs normalisée unique pour ce secteur ; le choix ci-dessus reste une adaptation raisonnable plutôt qu'un standard reconnu.

### 2.7 Quels états prévoir pour chaque écran ? Comment présenter une erreur sans détail technique ?

Chaque écran qui dépend de données doit prévoir au moins quatre états : chargement (indicateur d'attente), succès (données affichées), vide (liste sans résultat, avec un message expliquant pourquoi et quoi faire ensuite plutôt qu'un simple silence), et erreur. Nielsen Norman Group souligne qu'un panneau totalement vide laisse l'utilisateur incertain sur le bon fonctionnement du système. Un message d'erreur destiné à l'utilisateur doit rester compréhensible (« Cet e-mail est déjà utilisé ») et ne jamais exposer de trace technique (requête SQL, chemin de fichier), qui est une fuite d'information exploitable. **Choix du projet** : messages flash génériques (succès/erreur) affichés après chaque action, et un message dédié « Aucun résultat pour ces filtres » sur les listes vides.

Sources : [NN/g — Empty State Interface Design](https://www.nngroup.com/articles/empty-state-interface-design), [OWASP Error Handling Cheat Sheet](https://cheatsheetseries.owasp.org/cheatsheets/Error_Handling_Cheat_Sheet.html).

## 3. Design d'interface

### 3.1 Que désigne un persona ? Que désigne un parcours utilisateur ?

Un persona est un profil archétypal représentant un groupe d'utilisateurs réels (objectifs, contraintes, niveau technique), construit à partir d'une recherche utilisateur et non d'une simple invention ; un parcours utilisateur (« user journey ») décrit les étapes concrètes qu'une personne traverse pour atteindre un objectif, souvent du point de vue d'un persona donné. Pour ce projet : un persona « agent de guichet » (peu à l'aise avec l'informatique, doit créer une réservation en moins d'une minute entre deux clients) et un parcours « réserver une place » (choisir un trajet → saisir le client → confirmer → imprimer/afficher le billet) guident les choix d'interface.

Sources : [Nielsen Norman Group — personas (via User Interviews UX Research Field Guide)](https://www.userinterviews.com/ux-research-field-guide-chapter/personas), [Yale Usability — User Journey Maps](https://usability.yale.edu/understanding-your-user/user-journey-maps).

### 3.2 Comment organiser un menu ? Que montre un tri par cartes (card sorting) ?

Un menu doit regrouper les actions selon la façon dont les utilisateurs pensent leur tâche, pas selon la structure technique de la base de données ; le tri par cartes (card sorting) est une méthode de recherche UX où des participants regroupent eux-mêmes des cartes représentant des contenus/fonctions, afin de révéler leur modèle mental et d'en déduire une architecture de l'information. **Choix du projet** : le menu est organisé par activité métier (Clients, Trajets, Réservations, Tableau de bord, Compagnies) plutôt que par nom technique d'entité, les libellés techniques (Category/Product/Order) étant traduits en français métier (Compagnie/Trajet/Réservation).

Sources : [NN/g — Card Sorting Definition](https://www.nngroup.com/articles/card-sorting-definition/).

### 3.3 Que contient une charte graphique ? Que désigne un design system ?

Une charte graphique définit l'identité visuelle statique d'un produit (palette de couleurs, typographies, logo, iconographie) sans nécessairement fournir de code ; un design system est plus large : il inclut la charte graphique, une bibliothèque de composants réutilisables codés, des règles d'usage et une documentation, dans le but de garantir la cohérence à travers toute l'application. **Choix du projet** : Bootstrap 5 est utilisé comme design system de base (composants, grille, accessibilité documentée), sur lequel une charte graphique minimale est appliquée (deux couleurs principales issues de l'identité « taxi-brousse », une police système).

Sources : [NN/g — Design Systems 101](https://www.nngroup.com/articles/design-systems-vs-style-guides/).

### 3.4 Grille, échelle d'espacement, hiérarchie typographique : quelles pratiques courantes ?

Une pratique courante consiste à construire les espacements (marges, paddings) sur des multiples de 8 pixels (système dit « 8pt grid »), ce qui simplifie les échanges entre conception et développement et s'aligne avec les grilles de frameworks comme Material Design. Pour la typographie, une hiérarchie simple (par exemple corps de texte 16px, sous-titres 24px, titres 32-48px) suffit à structurer la lecture sans multiplier les tailles. **Choix du projet** : grille et espacements Bootstrap 5 (basés sur des multiples de 0,25 rem), complétés par une échelle typographique à 3 niveaux (titre, sous-titre, corps de texte).

Sources : [UX Planet — 8 Point Grid System](https://uxplanet.org/everything-you-should-know-about-8-point-grid-system-in-ux-design-b69cb945b18d), [spec.fm — 8pt Grid](https://spec.fm/specifics/8-pt-grid).

### 3.5 Quel contraste minimal recommandé ? Quelle taille pour une zone tactile ?

Le WCAG 2.2 (critère 1.4.3, niveau AA) impose un contraste d'au moins **4,5:1** entre texte et fond pour le texte normal (3:1 pour le texte large, ≥ 18 pt ou ≥ 14 pt en gras). Le critère 2.5.8 (niveau AA) impose une zone cible d'au moins **24×24 pixels CSS** pour les éléments cliquables au pointeur, sauf exceptions (texte en ligne, espacement suffisant entre cibles). **Choix du projet** : la palette de couleurs du thème Bootstrap est vérifiée pour respecter 4,5:1 sur le texte des boutons et libellés, et les boutons d'action (modifier/supprimer) ont une hauteur minimale de 44px pour rester confortables au doigt comme à la souris.

Sources : [W3C — Understanding SC 1.4.3 Contrast (Minimum)](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html), [W3C — Understanding SC 2.5.8 Target Size (Minimum)](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum).

### 3.6 Quels états faut-il dessiner pour un composant ?

Un composant interactif (bouton, champ de formulaire, ligne de liste) doit être dessiné dans tous ses états fonctionnels : normal, survol (hover), focus clavier (indispensable pour l'accessibilité), actif/pressé, désactivé, et le cas échéant erreur/validation. Omettre l'état focus, par exemple, rend l'application inutilisable au clavier et échoue aux critères d'accessibilité de base. **Choix du projet** : les boutons et champs du projet utilisent les états déjà fournis par Bootstrap 5 (`:hover`, `:focus-visible`, `:disabled`, classes `.is-invalid`), complétés par un état de chargement (spinner) sur les boutons de soumission.

Sources : [NN/g — Empty State Interface Design](https://www.nngroup.com/articles/empty-state-interface-design) (principe général des états d'interface), [W3C — Understanding SC 2.5.8](https://www.w3.org/WAI/WCAG22/Understanding/target-size-minimum) (focus et cibles).

### 3.7 Quels outils de maquette existent ? Comment mener un test avec peu d'utilisateurs ?

Balsamiq est un outil de maquettage **basse fidélité** (rendu façon croquis à la main), adapté à la phase de réflexion rapide ; Figma couvre aussi bien le basse fidélité que le haut fidélité et la livraison aux développeurs dans un seul outil collaboratif. Nielsen Norman Group recommande de tester avec **5 utilisateurs** par étude qualitative : ce nombre suffit à détecter la grande majorité des problèmes d'utilisabilité, et il est plus efficace de faire plusieurs petits tours de test successifs qu'un seul test avec un grand nombre de participants. **Choix du projet** : maquettes basse fidélité réalisées en HTML/CSS statique (`docs/maquettes/`) pour rester dans l'écosystème du projet sans dépendance à un outil externe.

Sources : [Balsamiq — Balsamiq vs Figma](https://balsamiq.com/balsamiq-vs-figma/), [NN/g — Why You Only Need to Test with 5 Users](https://www.nngroup.com/articles/how-many-test-users/).

## Points ouverts

- **Session vs jeton à long terme** : si l'application devait un jour exposer une API mobile séparée, le choix « sessions uniquement » devrait être revu (jeton d'API en plus, pas forcément à la place).
- **KPI métier taxi-brousse** : aucune source consultée ne donne un référentiel d'indicateurs standardisé et spécifique au taxi-brousse malgache ; les indicateurs retenus (occupation, chiffre d'affaires, réservations) sont une adaptation raisonnée de pratiques de transport de voyageurs en général, pas une norme du secteur.
- **Suppression définitive vs corbeille** : le cahier des charges range la corbeille en niveau 3 ; si le projet évolue vers ce niveau, les suppressions niveau 2 (définitives) devront être remplacées par une suppression logique, ce qui impactera les requêtes de liste existantes (ajout d'un filtre `WHERE deleted_at IS NULL` partout).
- **Nombre de testeurs pour la maquette** : la règle des « 5 utilisateurs » de NN/g fait l'objet de critiques académiques (le nombre idéal dépendrait du risque produit et de la diversité des profils) ; elle est retenue ici comme repère pratique, pas comme vérité absolue.
- **Argon2id vs bcrypt** : OWASP recommande désormais Argon2id en premier choix ; ce projet reste sur bcrypt (`password_hash()` par défaut en PHP) par simplicité de déploiement, ce qui est un compromis explicitement accepté plutôt qu'un oubli.
