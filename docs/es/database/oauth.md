# Tablas de datos: OAuth y plataforma abierta

> Esta página la genera `code-scripts/docgen.php`; tras cambiar el código, solo hay que regenerarla; las ediciones manuales se sobrescriben.
>
> Fuente: `database/schema.sql` y `docs-internal/docmeta/tables.json`

## OAuth y plataforma abierta

### oauth_clients

Aplicaciones OAuth. `client_id` / `client_secret`, la lista blanca de URLs de redirección, los scopes permitidos y el desarrollador propietario están todos en esta tabla.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de autoincremento |
| `client_id` | VARCHAR(64) | No | — | Identificador público de la aplicación, que aparece en el enlace de autorización |
| `client_secret` | VARCHAR(128) | No | — | Secreto de la aplicación; solo se almacena un hash; se muestra una vez al administrador del sitio al crearla |
| `client_type` | VARCHAR(20) | No | confidential | — |
| `pkce_required` | TINYINT(1) | No | 0 | — |
| `name` | VARCHAR(128) | No | — | — |
| `icon` | VARCHAR(255) | Sí | NULL | — |
| `description` | TEXT | Sí | — | — |
| `homepage_url` | VARCHAR(512) | Sí | NULL | — |
| `logo_url` | VARCHAR(512) | Sí | NULL | — |
| `redirect_uris` | TEXT | No | — | Lista blanca de direcciones de redirección; varias separadas por saltos de línea, deben coincidir byte a byte |
| `scopes` | VARCHAR(512) | No | openid profile email | — |
| `owner_id` | INT | Sí | NULL | — |
| `developer_id` | INT | Sí | NULL | Desarrollador propietario (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | Sí | NULL | Por qué BotKey fue creado (se guarda `bot_keys.key_uid`); los «contenidos creados por este BotKey» se atribuyen según él |
| `status` | TINYINT(1) | No | 1 | Marcador de estado |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Fecha de creación |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Fecha de última modificación |

Índices: clave primaria `PRIMARY` (id); única `client_id` (client_id); normal `idx_client_id` (client_id); normal `owner_id` (owner_id); normal `idx_developer_id` (developer_id)

### oauth_authorization_codes

Códigos de autorización de un solo uso. Válidos durante 10 minutos; se invalidan inmediatamente al canjearlos por un token; cada código solo puede canjearse una vez.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de autoincremento |
| `code` | VARCHAR(128) | No | — | — |
| `client_id` | VARCHAR(64) | No | — | Aplicación propietaria (`oauth_clients.client_id`) |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `redirect_uri` | VARCHAR(512) | No | — | — |
| `scopes` | VARCHAR(512) | No | — | — |
| `code_challenge` | VARCHAR(256) | Sí | NULL | — |
| `code_challenge_method` | VARCHAR(10) | Sí | NULL | — |
| `nonce` | VARCHAR(255) | Sí | NULL | — |
| `expires_at` | DATETIME | No | — | Fecha |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Fecha de creación |

Índices: clave primaria `PRIMARY` (id); única `code` (code); normal `idx_code` (code); normal `idx_expires` (expires_at); normal `client_id` (client_id); normal `user_id` (user_id)

### oauth_access_tokens

Tokens de acceso emitidos. La tabla solo contiene el hash; el texto en claro solo se devuelve a la aplicación una vez, en el momento de la emisión.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de autoincremento |
| `token_hash` | VARCHAR(128) | No | — | — |
| `client_id` | VARCHAR(64) | No | — | Aplicación propietaria (`oauth_clients.client_id`) |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `scopes` | VARCHAR(512) | No | — | — |
| `expires_at` | DATETIME | No | — | Fecha |
| `revoked` | TINYINT(1) | No | 0 | — |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Fecha de creación |

Índices: clave primaria `PRIMARY` (id); única `token_hash` (token_hash); normal `idx_token_hash` (token_hash); normal `idx_expires` (expires_at); normal `client_id` (client_id); normal `user_id` (user_id)

### oauth_refresh_tokens

Tokens de actualización. También solo se almacena el hash; al renovarlos, el anterior se invalida al instante y se emite uno nuevo.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de autoincremento |
| `token_hash` | VARCHAR(128) | No | — | — |
| `access_token_id` | INT | No | — | — |
| `client_id` | VARCHAR(64) | No | — | Aplicación propietaria (`oauth_clients.client_id`) |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `scopes` | VARCHAR(512) | No | — | — |
| `expires_at` | DATETIME | No | — | Fecha |
| `revoked` | TINYINT(1) | No | 0 | — |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Fecha de creación |

Índices: clave primaria `PRIMARY` (id); única `token_hash` (token_hash); normal `idx_token_hash` (token_hash); normal `access_token_id` (access_token_id); normal `client_id` (client_id); normal `user_id` (user_id)

### developers

Perfil del desarrollador de aplicaciones. En la plataforma abierta, un desarrollador puede tener varias aplicaciones; la aplicación apunta de vuelta a él mediante `developer_id`.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de autoincremento |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `name` | VARCHAR(128) | No | — | — |
| `icon` | VARCHAR(255) | Sí | NULL | — |
| `api_token_hash` | VARCHAR(128) | Sí | NULL | — |
| `status` | TINYINT(1) | No | 1 | Marcador de estado |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Fecha de creación |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Fecha de última modificación |

Índices: clave primaria `PRIMARY` (id); única `uk_user` (user_id)

### user_authorizations

Registros de autorización de los usuarios a las aplicaciones. Sirven para saber que, si ya se autorizó, no hace falta volver a confirmar, y para que el usuario pueda revocar la autorización desde la página de configuración.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de autoincremento |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `client_id` | VARCHAR(64) | No | — | Aplicación propietaria (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | No | — | — |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Fecha de creación |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Fecha de última modificación |

Índices: clave primaria `PRIMARY` (id); única `uk_user_client` (user_id, client_id); normal `client_id` (client_id)

### user_app_subjects

Mapeo del `sub` a nivel de aplicación. El `sub` de OIDC se genera por aplicación; la misma persona obtiene valores distintos en aplicaciones distintas.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de autoincremento |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `client_id` | VARCHAR(64) | No | — | Aplicación propietaria (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | No | — | El identificador de usuario que ve esta aplicación; único a nivel global y no cambia al renombrar la cuenta |
| `created_at` | TIMESTAMP | Sí | CURRENT_TIMESTAMP | Fecha de creación |

Índices: clave primaria `PRIMARY` (id); única `uq_user_client` (user_id, client_id); única `uq_subject` (subject_id); normal `client_id` (client_id)
