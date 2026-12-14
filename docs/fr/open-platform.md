<h1>Plateforme ouverte</h1>

Une entrée en libre-service pour les applications tierces : les développeurs s'inscrivent, créent des applications OAuth, modifient l'adresse de rappel et les scopes. **On peut créer des applications dans l'interface d'administration même sans l'installer** ;  le `OAuthClients` du cœur ne dépend d'aucun plugin.

## Où elle s'active

`config/plugins/open-platform.json` :

```json
{"base_path": "/open"}
```

Modifiable depuis la page « Point d'accès » de l'interface d'administration. Adresse par défaut `/open`.

## Ce que les développeurs peuvent faire

| Adresse | Fonction |
| --- | --- |
| `/open` | Page d'accueil du portail |
| `/open/dashboard` | Mes applications |
| `/open/apps/create` | Créer une application |
| `/open/apps/{clientId}` | Détails, modification de la configuration, réinitialisation du secret, suppression |
| `/open/settings` | Profil de développeur |

Les administrateurs voient toutes les applications dans la page « Applications » de l'interface d'administration et peuvent activer ou désactiver des comptes de développeurs dans la page « Développeurs ».

## Après la désactivation

Les applications restent et peuvent encore autoriser ; les développeurs ne voient simplement plus l'interface de gestion. Les flux d'autorisation et de jetons du cœur ne sont pas affectés du tout.

## Détails

Tables de données, liste des routes, pièges : voir [Plugin officiel / Open Platform](plugins/open-platform.nomen). Comment les intégrateurs utilisent ces applications pour obtenir l'identité : voir [OpenID Connect](oidc.nomen).
