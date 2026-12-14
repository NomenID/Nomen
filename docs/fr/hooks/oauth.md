# Hook : OAuth et OIDC

> Cette page est générée par `code-scripts/docgen.php` ; après une modification du code, régénérez-la simplement : toute modification manuelle sera écrasée.
>
> Source : `docs-internal/docmeta/hooks.json` et les points d'appel de `Hooks::filter` / `Hooks::emit` dans le code

## Hooks de ce groupe

| Hook | Type | Paramètres | Quand |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | Après l'émission du code d'autorisation ; `silent` signifie que cette fois aucune page de confirmation n'a été affichée (déjà autorisé, `prompt=none` ou un plugin a approuvé la voie rapide) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | Au stade de la décision de la demande d'autorisation ; un retour non vide = la demande obtient le code directement sans confirmation, et le callback inclut `spicallogin=<valeur de retour>` (renvoyer `null` suit le flux de confirmation normal). Les applications déjà autorisées sont redirigées directement ; celles qui ne le sont pas encore passent par une page intermédiaire (animation de case cochée + envoi automatique). C'est un hook de stratégie produit : le plugin décide lui-même d'omettre ou non la confirmation |
| `oauth.authorize.quick.settings` | filter | '', userId, client | Se déclenche lorsqu'un plugin a approuvé la connexion rapide mais que l'application n'est pas encore autorisée et qu'il faut afficher la page intermédiaire ; renvoie un chemin interne au site (commençant par /) comme lien indiquant où désactiver la connexion rapide ; s'il renvoie une chaîne vide, aucun lien n'est affiché (seuls les chemins internes au site sont acceptés, les adresses externes sont ignorées) |
| `oauth.scopes` | filter | scopes | À la lecture de la table des scopes OAuth accordables (page d'autorisation, enregistrement des applications, document de découverte OIDC) ; les plugins ajoutent leurs propres entrées sous la forme «scope => description», et les données correspondantes doivent être ajoutées par eux-mêmes dans `userinfo.claims` / `oidc.claims` |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | Après l'émission de l'access token (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | Une fois que le point de terminaison de révocation a terminé le traitement |
| `oidc.claims` | filter | claims, user, scopes | Une fois les claims de l'id_token assemblés ; `/api/userinfo` ne passe pas par ce hook |
| `userinfo.claims` | filter | claims, user, scopes | Après que `/api/userinfo` a assemblé les claims |

## Points de déclenchement

### oauth.authorize.approved

- Type : run
- Paramètres : userId, clientId, scope, silent
- Quand : Après l'émission du code d'autorisation ; `silent` signifie que cette fois aucune page de confirmation n'a été affichée (déjà autorisé, `prompt=none` ou un plugin a approuvé la voie rapide)
- Points de déclenchement :
  - `controllers/OAuthController.php` (run, 2 endroits)

### oauth.authorize.quick

- Type : filter
- Paramètres : null, userId, client, scopes
- Quand : Au stade de la décision de la demande d'autorisation ; un retour non vide = la demande obtient le code directement sans confirmation, et le callback inclut `spicallogin=<valeur de retour>` (renvoyer `null` suit le flux de confirmation normal). Les applications déjà autorisées sont redirigées directement ; celles qui ne le sont pas encore passent par une page intermédiaire (animation de case cochée + envoi automatique). C'est un hook de stratégie produit : le plugin décide lui-même d'omettre ou non la confirmation
- Points de déclenchement :
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- Type : filter
- Paramètres : '', userId, client
- Quand : Se déclenche lorsqu'un plugin a approuvé la connexion rapide mais que l'application n'est pas encore autorisée et qu'il faut afficher la page intermédiaire ; renvoie un chemin interne au site (commençant par /) comme lien indiquant où désactiver la connexion rapide ; s'il renvoie une chaîne vide, aucun lien n'est affiché (seuls les chemins internes au site sont acceptés, les adresses externes sont ignorées)
- Points de déclenchement :
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- Type : filter
- Paramètres : scopes
- Quand : À la lecture de la table des scopes OAuth accordables (page d'autorisation, enregistrement des applications, document de découverte OIDC) ; les plugins ajoutent leurs propres entrées sous la forme «scope => description», et les données correspondantes doivent être ajoutées par eux-mêmes dans `userinfo.claims` / `oidc.claims`
- Points de déclenchement :
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- Type : run
- Paramètres : userId, clientId, scopes, grantType
- Quand : Après l'émission de l'access token (`authorization_code` / `refresh_token`)
- Points de déclenchement :
  - `controllers/OAuthController.php` (run, 2 endroits)

### oauth.token.revoked

- Type : run
- Paramètres : tokenTypeHint
- Quand : Une fois que le point de terminaison de révocation a terminé le traitement
- Points de déclenchement :
  - `controllers/OAuthController.php` (run)

### oidc.claims

- Type : filter
- Paramètres : claims, user, scopes
- Quand : Une fois les claims de l'id_token assemblés ; `/api/userinfo` ne passe pas par ce hook
- Points de déclenchement :
  - `src/Oidc.php` (filter)

### userinfo.claims

- Type : filter
- Paramètres : claims, user, scopes
- Quand : Après que `/api/userinfo` a assemblé les claims
- Points de déclenchement :
  - `controllers/ApiController.php` (filter)
