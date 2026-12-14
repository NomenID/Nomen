# Tables de données : OAuth et plateforme ouverte

> Cette page est générée par `code-scripts/docgen.php` ; après une modification du code, il suffit de la régénérer ; toute modification manuelle sera écrasée.
>
> Source : `database/schema.sql` et `docs-internal/docmeta/tables.json`

## OAuth et plateforme ouverte

### oauth_clients

Applications OAuth. `client_id` / `client_secret`, la liste blanche des URL de redirection, les scopes autorisés et le développeur propriétaire figurent tous dans cette table.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `client_id` | VARCHAR(64) | Non | — | Identifiant public de l'application, présent dans le lien d'autorisation |
| `client_secret` | VARCHAR(128) | Non | — | Secret de l'application, stocké uniquement sous forme de hachage ; affiché une seule fois à l'administrateur du site à la création |
| `client_type` | VARCHAR(20) | Non | confidential | — |
| `pkce_required` | TINYINT(1) | Non | 0 | — |
| `name` | VARCHAR(128) | Non | — | — |
| `icon` | VARCHAR(255) | Oui | NULL | — |
| `description` | TEXT | Oui | — | — |
| `homepage_url` | VARCHAR(512) | Oui | NULL | — |
| `logo_url` | VARCHAR(512) | Oui | NULL | — |
| `redirect_uris` | TEXT | Non | — | Liste blanche des URL de redirection ; plusieurs séparées par des sauts de ligne, doivent correspondre octet par octet |
| `scopes` | VARCHAR(512) | Non | openid profile email | — |
| `owner_id` | INT | Oui | NULL | — |
| `developer_id` | INT | Oui | NULL | Développeur propriétaire (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | Oui | NULL | Par quel BotKey il a été créé (stocké dans `bot_keys.key_uid`) ; les « contenus créés par ce BotKey » lui sont attribués |
| `status` | TINYINT(1) | Non | 1 | Marqueur d'état |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de création |
| `updated_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de dernière modification |

Index : clé primaire `PRIMARY` (id) ; unique `client_id` (client_id) ; normal `idx_client_id` (client_id) ; normal `owner_id` (owner_id) ; normal `idx_developer_id` (developer_id)

### oauth_authorization_codes

Codes d'autorisation à usage unique. Valables 10 minutes ; ils sont invalidés immédiatement lors de l'échange contre un token ; chaque code ne peut être échangé qu'une seule fois.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `code` | VARCHAR(128) | Non | — | — |
| `client_id` | VARCHAR(64) | Non | — | Application propriétaire (`oauth_clients.client_id`) |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `redirect_uri` | VARCHAR(512) | Non | — | — |
| `scopes` | VARCHAR(512) | Non | — | — |
| `code_challenge` | VARCHAR(256) | Oui | NULL | — |
| `code_challenge_method` | VARCHAR(10) | Oui | NULL | — |
| `nonce` | VARCHAR(255) | Oui | NULL | — |
| `expires_at` | DATETIME | Non | — | Date |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de création |

Index : clé primaire `PRIMARY` (id) ; unique `code` (code) ; normal `idx_code` (code) ; normal `idx_expires` (expires_at) ; normal `client_id` (client_id) ; normal `user_id` (user_id)

### oauth_access_tokens

Jetons d'accès émis. La table ne contient que le hachage ; le texte en clair n'est retourné à l'application qu'une seule fois, au moment de l'émission.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `token_hash` | VARCHAR(128) | Non | — | — |
| `client_id` | VARCHAR(64) | Non | — | Application propriétaire (`oauth_clients.client_id`) |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `scopes` | VARCHAR(512) | Non | — | — |
| `expires_at` | DATETIME | Non | — | Date |
| `revoked` | TINYINT(1) | Non | 0 | — |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de création |

Index : clé primaire `PRIMARY` (id) ; unique `token_hash` (token_hash) ; normal `idx_token_hash` (token_hash) ; normal `idx_expires` (expires_at) ; normal `client_id` (client_id) ; normal `user_id` (user_id)

### oauth_refresh_tokens

Jetons de rafraîchissement. Également stockés uniquement sous forme de hachage ; après un rafraîchissement, l'ancien est immédiatement invalidé et un nouveau est émis.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `token_hash` | VARCHAR(128) | Non | — | — |
| `access_token_id` | INT | Non | — | — |
| `client_id` | VARCHAR(64) | Non | — | Application propriétaire (`oauth_clients.client_id`) |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `scopes` | VARCHAR(512) | Non | — | — |
| `expires_at` | DATETIME | Non | — | Date |
| `revoked` | TINYINT(1) | Non | 0 | — |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de création |

Index : clé primaire `PRIMARY` (id) ; unique `token_hash` (token_hash) ; normal `idx_token_hash` (token_hash) ; normal `access_token_id` (access_token_id) ; normal `client_id` (client_id) ; normal `user_id` (user_id)

### developers

Profil du développeur d'applications. Sur la plateforme ouverte, un développeur peut posséder plusieurs applications ; l'application y renvoie via `developer_id`.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `name` | VARCHAR(128) | Non | — | — |
| `icon` | VARCHAR(255) | Oui | NULL | — |
| `api_token_hash` | VARCHAR(128) | Oui | NULL | — |
| `status` | TINYINT(1) | Non | 1 | Marqueur d'état |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de création |
| `updated_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de dernière modification |

Index : clé primaire `PRIMARY` (id) ; unique `uk_user` (user_id)

### user_authorizations

Enregistrements des autorisations accordées par les utilisateurs aux applications. Ils servent à déterminer qu'aucune nouvelle confirmation n'est nécessaire après une autorisation déjà accordée, et à laisser l'utilisateur révoquer l'autorisation depuis la page des paramètres.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `client_id` | VARCHAR(64) | Non | — | Application propriétaire (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | Non | — | — |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de création |
| `updated_at` | DATETIME | Non | CURRENT_TIMESTAMP | Date de dernière modification |

Index : clé primaire `PRIMARY` (id) ; unique `uk_user_client` (user_id, client_id) ; normal `client_id` (client_id)

### user_app_subjects

Correspondance du `sub` au niveau de l'application. Le `sub` d'OIDC est généré par application ; une même personne obtient des valeurs différentes selon l'application.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | INT | Non | — | Clé primaire auto-incrémentée |
| `user_id` | INT | Non | — | Compte propriétaire (`users.id`) |
| `client_id` | VARCHAR(64) | Non | — | Application propriétaire (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | Non | — | L'identifiant utilisateur vu par cette application ; unique à l'échelle mondiale et inchangé en cas de renommage du compte |
| `created_at` | TIMESTAMP | Oui | CURRENT_TIMESTAMP | Date de création |

Index : clé primaire `PRIMARY` (id) ; unique `uq_user_client` (user_id, client_id) ; unique `uq_subject` (subject_id) ; normal `client_id` (client_id)
