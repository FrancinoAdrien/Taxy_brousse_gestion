# Roles et droits — Taxi-Brousse Gestion

Quatre roles sont definis par le cahier des charges. Le role **Visiteur** designe un
internaute non connecte (il n'a pas de ligne dans la table `users`) ; les trois autres
correspondent a des comptes internes a l'entreprise de transport.

| Action / page                                   | Visiteur | Utilisateur (agent de guichet) | Gestionnaire | Administrateur |
|--------------------------------------------------|:--------:|:-------------------------------:|:------------:|:---------------:|
| Pages publiques (connexion, inscription)         | ✅        | ✅ (redirige si deja connecte)   | ✅            | ✅               |
| Consulter / rechercher les clients               | ❌        | ✅                               | ✅            | ✅               |
| Creer / modifier / supprimer un client           | ❌        | ✅                               | ✅            | ✅               |
| Consulter les compagnies et les trajets          | ❌        | ✅ (lecture)                     | ✅            | ✅               |
| Creer / modifier / supprimer compagnies & trajets| ❌        | ❌                               | ✅            | ✅               |
| Creer une reservation                            | ❌        | ✅                               | ✅            | ✅               |
| Changer le statut d'une reservation               | ❌        | ✅                               | ✅            | ✅               |
| Supprimer une reservation                         | ❌        | ❌                               | ✅            | ✅               |
| Voir le tableau de bord (indicateurs globaux)     | ❌        | ❌                               | ✅            | ✅               |
| Gerer les comptes utilisateurs et les roles       | ❌        | ❌                               | ❌            | ✅               |
| Modifier son propre profil et mot de passe        | ❌        | ✅                               | ✅            | ✅               |

## Justification des choix

- **Utilisateur** reprend la definition du cahier des charges ("employe qui saisit les
  commandes") : il gere les clients et les reservations au quotidien, mais ne modifie pas
  le catalogue de trajets/compagnies ni ne voit les indicateurs globaux de l'activite.
- **Gestionnaire** ("responsable de l'activite") a tous les droits metier, y compris la
  gestion du catalogue et le tableau de bord, mais ne gere pas les comptes/droits.
- **Administrateur** ("responsable des comptes et des droits") a tous les droits, avec en
  plus la gestion exclusive des comptes utilisateurs et de leurs roles.
- L'auto-inscription publique (`/inscription`) ne cree que des comptes **Utilisateur** :
  les roles Gestionnaire et Administrateur sont attribues ensuite par un administrateur
  via `/comptes`, pour eviter qu'un visiteur s'auto-attribue des droits eleves.

## Implementation technique

L'authentification (qui est connecte) et l'autorisation (a-t-il le droit) sont verifiees
separement dans `app/core/Middleware.php` :

- `Middleware::requireAuth()` bloque les visiteurs non connectes (redirection vers
  `/connexion`).
- `Middleware::requireRole([...])` est appelee en tete de chaque methode de controleur
  protegee et verifie le role de l'utilisateur connecte (reponse 403 sinon).

Voir la note de recherche (`docs/note_de_recherche.md`) pour la justification sourcee de
cette approche (piste "Authentification et autorisation : quelle difference ? Ou
verifier les droits ?").
