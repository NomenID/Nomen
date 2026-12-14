<h1>Open Platform : portail des développeurs</h1>

Un point d'entrée en libre-service pour les applications tierces : s'inscrire comme développeur, créer des applications OAuth, consulter ses applications, modifier l'URL de rappel et les scopes. Sans ce plugin, l'administrateur peut toujours créer des applications dans la page « Applications » du panneau d'administration — le noyau `OAuthClients` ne dépend pas du plugin.

## Installation

Fourni avec le paquet et activé par défaut. Si vous n'en voulez pas, retirez-le de `enabled` : `/open` disparaît immédiatement, et les applications existantes continuent d'autoriser normalement.

## Configuration

`config/plugins/open-platform.json` :

```json
{
    "base_path": "/open"
}
```

Modifiable depuis la page « Points d'accès » du panneau d'administration.

## Quelles adresses il ouvre

| Adresse | Pour qui | À quoi ça sert |
| --- | --- | --- |
| `GET /open` | Public | Page d'accueil du portail, présente ce qu'on peut faire |
| `GET /open/dashboard` | Connecté | Liste de mes applications |
| `GET /open/settings` | Connecté | Profil du développeur |
| `POST /open/register` | Connecté | S'inscrire comme développeur |
| `POST /open/profile` | Connecté | Modifier le profil du développeur |
| `GET/POST /open/apps/create` | Connecté | Créer une application |
| `GET /open/apps/{clientId}` | Connecté | Détails de l'application |
| `POST /open/apps/{clientId}/update` | Connecté | Modifier l'URL de rappel, les scopes et le nom |
| `POST /open/apps/{clientId}/reset-secret` | Connecté | Réinitialiser le secret (l'ancien devient invalide immédiatement) |
| `POST /open/apps/{clientId}/delete` | Connecté | Supprimer l'application |

Le panneau d'administration contient aussi la page « Développeurs » (`/admin/developers`), où l'administrateur peut voir tous les développeurs et activer ou désactiver n'importe quel compte.

## Données

| Table | Ce qu'elle stocke |
| --- | --- |
| `developers` | Fiches développeur : compte propriétaire, nom, icône, hachage du jeton API, statut |
| `oauth_clients` | L'application elle-même (table du noyau) ; `developer_id` pointe vers le développeur |

Les développeurs ne voient que les applications dont le `developer_id` leur appartient. **Ce contrôle d'appartenance vit dans le plugin**, le noyau ne s'en mêle pas.

## Répartition des tâches avec le noyau

| Tâche | Qui la fait |
| --- | --- |
| Créer / modifier / supprimer des applications | Le plugin (possible aussi depuis le panneau d'administration) |
| Page d'autorisation, émission du code, échange contre un token | Noyau `OAuthController` |
| Historique des autorisations de l'utilisateur | Noyau `user_authorizations` |
| Colonne « Développeur » de la liste des applications | Le plugin l'ajoute via le hook `admin.apps.list` |

Ainsi, une fois le plugin désactivé, les applications restent et peuvent toujours autoriser ; seuls les développeurs ne voient plus l'interface de gestion.

## Pièges

- **Le secret ne s'affiche qu'une seule fois**. Après la réinitialisation, l'ancien secret devient invalide immédiatement et l'intégrateur perd la connexion — prévenez l'utilisateur avant de réinitialiser.
- **L'URL de rappel doit correspondre octet par octet**. Après une modification dans le portail, prévenez l'intégrateur pour qu'il fasse de même ; sinon, `invalid_grant`.
- **Développeur ≠ administrateur**. Un développeur peut créer des applications, mais pas entrer dans le panneau d'administration ; l'administrateur peut modifier la configuration de n'importe quelle application.
- **Supprimer une application ne révoque pas les jetons déjà émis**. Même après suppression, les access\_token déjà obtenus par les utilisateurs restent valides jusqu'à leur expiration.

## Liste de contrôle

- [ ] `base_path` n'entre pas en conflit avec une autre route
- [ ] La page d'accueil du portail s'ouvre
- [ ] Avec un compte normal, parcourir « S'inscrire comme développeur → Créer une application → Obtenir le secret »
- [ ] La page d'autorisation de la nouvelle application confirme normalement
