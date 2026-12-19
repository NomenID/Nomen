<h1>OpenID Connect</h1>

Nomen propose à la fois OAuth 2.0 et OpenID Connect. Ce que reçoit l'intégrateur, c'est « qui est cet utilisateur », sans aucune autre donnée du site :

- Vous n'avez besoin que de l'identité et acceptez de rappeler `/api/userinfo` vous-même : utilisez le flux de code d'autorisation OAuth 2.0.
- Clients OIDC standards : lisez le document de découverte et prenez l'identité directement dans `id_token`, sans rappeler une interface.

**Aucun interrupteur nécessaire** : c'est toujours disponible quand PHP a l'extension openssl ; sans openssl, seul OAuth classique est proposé et aucun `id_token` n'est émis.

## Créez d'abord une application

Créez-en une dans la section « Applications » du panneau d'administration, ou sur la plateforme ouverte (avec `open-platform` installé) pour que les développeurs créent la leur. Deux choses à remplir :

| Champ | Description |
| --- | --- |
| URL de rappel | Où va le code d'autorisation. **Doit correspondre octet par octet**, pas même une barre oblique de plus |
| scope | Cochez les scopes autorisés |

À la création, vous obtenez `client_id` et `client_secret`. **Le secret n'est affiché qu'une fois** ; s'il est perdu, seul un reset est possible. Les applications qui ont besoin de PKCE peuvent cocher « Forcer PKCE » sur l'application (`oauth_clients.pkce_required`).

CaelLabID est l'une de ces instances, sa plateforme ouverte est sur [https://id.caellab.com/open](https://id.caellab.com/open) ; les autres instances de Nomen remplacent le domaine des exemples par le leur.

## Scopes et risques

La page d'autorisation est organisée par niveau de risque : les scopes à faible risque sont cochés par défaut, ceux à risque moyen et élevé ne le sont pas et l'utilisateur doit les cocher ; si un risque moyen ou élevé est coché, une confirmation supplémentaire s'affiche avant l'envoi.

| scope | Risque | Ce qu'il accorde |
| --- | --- | --- |
| `openid` | faible | Toujours accordé, seulement `sub` |
| `profile` | faible | Nom d'utilisateur, nom affiché, avatar |
| `email` | moyen | L'e-mail vérifié |
| `gender` | moyen | Sexe |
| `birthdate` | moyen | Date de naissance, `YYYY-MM-DD` |
| `country` | moyen | Pays / Région (`ISO 3166-1 alpha-2`) |
| `bot.keys` | élevé | Émet des clés Bot au nom de l'utilisateur ; les clés peuvent écrire en son nom |

Les niveaux se modifient dans `scope_risks` de `config/app.php` et n'acceptent que `low` / `medium` / `high` ; les scopes ajoutés par les plugins comptent comme `high` s'ils ne déclarent pas de risque. Si après un changement la liste des scopes du document de découverte ne suit pas, c'est ici qu'il manque quelque chose.

Sur les sites avec `quick-central-login` installé, les applications first-party sautent entièrement la confirmation — c'est conçu selon le principe « cette application appartient au site lui-même » ; il ne reste à l'utilisateur que l'indice `spicallogin` dans le rappel.

## Points de terminaison

| Adresse | Usage |
| --- | --- |
| `/.well-known/openid-configuration` | Document de découverte : points de terminaison, scopes, algorithmes de signature ; les clients standards ne lisent généralement que celui-ci |
| `/oidc/jwks.json` | Clés publiques de signature de l'`id_token` (RS256), avec `kid` |
| `/oauth/authorize` | La page d'autorisation (partagée entre OAuth et OIDC) |
| `/oauth/token` | Échanger le code d'autorisation contre des jetons, actualiser les jetons |
| `/api/userinfo` | Lire les informations de l'utilisateur (Bearer) |
| `/api/token-info` | Vérifier si un jeton est valide |
| `/oauth/revoke` | Révoguer un jeton |

L'`issuer` du document de découverte provient de `base_url` ; l'intégrateur valide `iss` par rapport à lui.

**nginx doit laisser passer `/.well-known/`** :

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Le symptôme de ce manque : « le document de découverte renvoie 404, tous les autres points de terminaison fonctionnent » — facile à confondre avec un OIDC non implémenté.

## Flux de code d'autorisation

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

Après confirmation de l'utilisateur, redirection de retour :

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **`state` doit être validé**, sinon c'est du CSRF.
- **`spicallogin` n'est qu'un marqueur de « connexion rapide »** ; ne comparez pas sa valeur (elle varie entre les sites), considérez-la comme un indice quand vous la voyez.
- `code` est valable **10 minutes** et est invalidé immédiatement après un seul usage.

Échange contre un jeton :

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

Vous pouvez aussi mettre `client_id` / `client_secret` dans le formulaire ; les deux sont acceptés. Réponse :

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## Jetons

| Type | Validité |
| --- | --- |
| Code d'autorisation | 10 minutes |
| access\_token | 1 heure |
| refresh\_token | 180 jours ; **un rafraîchissement invalide immédiatement l'ancien** |

Les jetons ne sont stockés que sous forme de hash ; une fois émis, même le site ne peut pas retrouver le texte en clair. La révocation se fait avec `POST /oauth/revoke` (`token` + éventuellement `token_type_hint=access_token|refresh_token`) et renvoie toujours 200. Authentification du client : `client_id` + `client_secret` (clients confidentiels) ou `client_id` seul (clients publics), ou via Basic.

Au rafraîchissement, la validité du nouveau `refresh_token` repart de 180 jours.

## id\_token

L'`id_token` est un JWT signé en RS256 dont le `kid` correspond au JWKS.

| claim | Quand il existe | Description |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | toujours | `aud` est le client\_id ; `exp` suit `access_token_ttl` |
| `nonce` | quand la demande d'autorisation portait un `nonce` | Réécrit tel quel ; le client le compare lui-même |
| `preferred_username` / `name` / `picture` | quand le scope contient `profile` | `picture` est une adresse absolue |
| `email` / `email_verified` | quand le scope contient `email` |  |
| `gender` | quand le scope contient `gender` | Les valeurs sont décidées par `config/genders.php` |
| `birthdate` | quand le scope contient `birthdate` | `YYYY-MM-DD` ; ce claim n'apparaît pas s'il n'est pas rempli |
| `country` | quand le scope contient `country` | `ISO 3166-1 alpha-2` |

**L'`sub` est au niveau de l'application** : la même personne obtient des `sub` différents selon les applications, et c'est la même valeur que renvoie `/api/userinfo`. Pour relier entre applications, il faut d'autres moyens.

Au rafraîchissement du jeton, l'`id_token` est aussi réémis, mais le `nonce` n'est plus réécrit (la spécification ne le demande qu'au pas du code d'autorisation).

## Clés de signature

Une RSA 2048 est générée à la première utilisation et stockée dans `data/oidc-key.json` (0600, pas dans le dépôt, pas dans le paquet de version).

- **Supprimer ce fichier équivaut à changer de clé** : les intégrateurs qui ont mis le JWKS en cache doivent le récupérer à nouveau, et chaque id\_token déjà émis échoue à la validation.
- Partager la clé entre plusieurs machines impose de partager `data/`.
- Sans openssl, `jwks.json` renvoie une liste vide et `/oauth/token` n'émet pas d'`id_token` ; le reste se déroule normalement.

## Valider id\_token

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**Ne vous contentez pas de lire le payload sans vérifier la signature** : l'`id_token` est un JWT, le payload est en base64 — n'importe qui peut le modifier.

## Informations utilisateur

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

Les champs sont accordés selon le scope : `openid` donne `sub` ; `profile` donne `username` / `display_name` / `avatar` ; `email` donne `email` / `email_verified` ; `gender` donne `gender` ; `birthdate` donne `birthdate` (`YYYY-MM-DD`). Quand les deux derniers ne sont pas remplis, `null` est renvoyé et l'intégrateur peut en profiter pour nettoyer les anciennes valeurs. `country`: `country` (`ISO 3166-1 alpha-2`).

- **`avatar` peut être un chemin relatif au site** ; préfixez-le avec l'adresse du site avant de l'utiliser.
- **L'`sub` est au niveau de l'application** ; ne vous en servez pas pour reconnaître la même personne entre applications.

|  | id\_token | userinfo |
| --- | --- | --- |
| Forme | Jeton signé à usage unique | Doit être appelé avec Bearer à chaque fois |
| `picture` | Adresse absolue | `avatar` est un chemin relatif au site |
| Personnalisation des claims | Hook `oidc.claims` | Hook `userinfo.claims` |

Les deux hooks ne communiquent pas : `oidc.claims` n'affecte que l'id\_token.

## Limitation de débit

| Point de terminaison | Limite (par IP requérante) |
| --- | --- |
| `/oauth/token` | 30 par minute |
| `/api/userinfo` | 60 par minute |
| `/api/token-info` | 30 par minute |

Au-delà, 429 est renvoyé avec un en-tête `Retry-After`. **Pour les appels entre serveurs, n'échangez pas un jeton par utilisateur** ; gardez l'access\_token en cache jusqu'à expiration.

## Erreurs

Format unifié :

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | Causes courantes |
| --- | --- |
| `invalid_client` | client\_id / secret erroné, ou mauvaise méthode d'authentification |
| `invalid_grant` | Code expiré, déjà utilisé, ou redirect\_uri non conforme |
| `invalid_request` | Paramètres manquants ou `response_type` incorrect |
| `invalid_scope` | Un scope non coché a été demandé |
| `rate_limited` | Limitation de débit déclenchée |

Les `redirect_uri` non conformes sont le cas le plus courant. Au débogage, imprimez les deux adresses et comparez-les caractère par caractère, en prêtant attention à la barre finale, à http/https et au numéro de port.

## Tests

Sans compte réel, on peut vérifier une grande partie :

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

Si la structure est bonne et que `kid` correspond à la clé publique, la chaîne de signature est valide. Faire un vrai login demande toujours que l'utilisateur approuve l'autorisation (peut-être plus une vérification en deux étapes).

## Pièges

- **Le proxy inverse ne laisse passer que `/oauth/*`** : le document de découverte donne 404.
- **Cloudflare a mis en cache `/.well-known/*`** : après rotation de clé, l'intégrateur reçoit encore l'ancien. Donnez un cache court à ce chemin.
- **`iss` et `base_url` ne concordent pas** : le domaine a changé mais pas `base_url`, donc la validation de `iss` de tous les intégrateurs échoue.
- **Permissions du fichier de clé privée** : `data/oidc-key.json` doit être en 0600 et appartenir à `www`.
- **Une barre oblique de plus dans `redirect_uri`** : l'échange du code d'autorisation contre un jeton échoue immédiatement avec `invalid_grant`.

## Liste de contrôle

- [ ] Le document de découverte renvoie 200 et `issuer` est la bonne adresse
- [ ] `jwks.json` contient un `kid`
- [ ] nginx laisse passer `/.well-known/`
- [ ] `data/oidc-key.json` est dans les sauvegardes
- [ ] `state` a été validé
- [ ] La signature est vérifiée et `iss` / `aud` / `exp` / `nonce` sont validés
- [ ] `sub` sert de clé primaire de l'utilisateur, pas l'e-mail
- [ ] `refresh_token` est stocké et « l'ancien invalidé » est géré
- [ ] Les jetons sont cachés jusqu'à expiration, pas échangés à chaque requête
