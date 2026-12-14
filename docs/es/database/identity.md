# Tabla de datos: inicio de sesión con terceros

> Esta página se genera con `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código; los cambios manuales se sobrescribirán.
>
> Fuente: `database/schema.sql` y `docs-internal/docmeta/tables.json`

## Inicio de sesión con terceros

### identity_providers

Configuración de los proveedores de inicio de sesión con terceros. GitHub / Google / Microsoft / CaelLabID son los predefinidos; también puedes añadir tu propio proveedor OAuth2.

| Campo | Tipo | Nullable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de autoincremento |
| `slug` | VARCHAR(32) | No | — | — |
| `name` | VARCHAR(64) | No | — | — |
| `logo` | VARCHAR(255) | No | '' | — |
| `type` | VARCHAR(16) | No | oauth2 | — |
| `client_id` | VARCHAR(255) | No | '' | Aplicación a la que pertenece (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | No | '' | — |
| `authorize_url` | VARCHAR(500) | No | '' | — |
| `token_url` | VARCHAR(500) | No | '' | — |
| `userinfo_url` | VARCHAR(500) | No | '' | — |
| `emails_url` | VARCHAR(500) | No | '' | — |
| `scopes` | VARCHAR(500) | No | '' | — |
| `subject_field` | VARCHAR(64) | No | sub | — |
| `email_field` | VARCHAR(64) | No | email | — |
| `name_field` | VARCHAR(64) | No | name | — |
| `avatar_field` | VARCHAR(64) | No | picture | — |
| `email_verified_field` | VARCHAR(64) | No | '' | — |
| `token_auth` | VARCHAR(8) | No | post | — |
| `extra_authorize_params` | VARCHAR(500) | No | '' | — |
| `enabled` | TINYINT(1) | No | 1 | — |
| `sort_order` | INT | No | 0 | — |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Hora de creación |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Hora de la última modificación |

Índices: clave primaria `PRIMARY` (id); única `uk_identity_providers_slug` (slug)

### user_identities

Relación de vinculación entre el usuario y la identidad de terceros. Una cuenta puede vincularse a varios proveedores; solo las identidades con email verificado se fusionan automáticamente con la cuenta del mismo email.

| Campo | Tipo | Nullable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | BIGINT | No | — | Clave primaria de autoincremento |
| `user_id` | INT | No | — | Cuenta a la que pertenece (`users.id`) |
| `provider_id` | INT | No | — | — |
| `subject` | VARCHAR(191) | No | — | — |
| `email` | VARCHAR(255) | Sí | NULL | — |
| `display_name` | VARCHAR(191) | Sí | NULL | — |
| `avatar_url` | VARCHAR(500) | Sí | NULL | — |
| `raw` | MEDIUMTEXT | Sí | — | — |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Hora de creación |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Hora de la última modificación |

Índices: clave primaria `PRIMARY` (id); única `uk_user_identities_provider_subject` (provider_id, subject); única `uk_user_identities_user_provider` (user_id, provider_id); normal `idx_user_identities_user` (user_id)
