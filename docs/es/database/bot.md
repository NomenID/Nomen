# Tabla de datos: claves de Bot

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla tras cambiar el código; las ediciones manuales se sobrescribirán.
>
> Fuente: `database/schema.sql` y `docs-internal/docmeta/tables.json`

## Claves de Bot

### bot_keys

Tabla principal de BotKey. Solo almacena el hash SHA-256 de la clave original; la plataforma, los scopes, la lista blanca de recursos y la fecha de expiración están aquí. Una sola clave puede cubrir varias plataformas a la vez.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de incremento automático |
| `key_uid` | CHAR(26) | No | — | Identificador público (ULID de 26 caracteres), usado en direcciones y registros; no expone el hash |
| `token_hash` | VARCHAR(128) | No | — | Hash SHA-256 de la clave original; el texto plano solo se devuelve una vez, al crearla |
| `token_prefix` | VARCHAR(16) | No | — | Prefijo de la clave, para identificarla en las páginas; no participa en la validación |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `name` | VARCHAR(80) | No | — | — |
| `audience` | VARCHAR(32) | No | — | Plataforma principal (la primera cuando hay varias); la lista completa está en las claves de scopes |
| `scopes` | TEXT | No | — | Asignación JSON de plataforma → lista de scopes, p. ej. `{"local":["site.apps.read","own"]}`; los datos antiguos son un array de scopes, normalizados según audience al leerlos |
| `resources` | TEXT | Sí | NULL | Lista blanca de recursos agrupada por plataforma (JSON, p. ej. `{"space":{"sites":["my-site"]}}`); los datos antiguos son `{"sites":[...]}` |
| `full_access` | TINYINT(1) | No | 0 | — |
| `created_by_client_id` | VARCHAR(64) | Sí | NULL | Qué aplicación OAuth la emitió; si no está vacío, esta clave solo puede permanecer en esa plataforma |
| `expires_at` | DATETIME | No | — | Fecha |
| `last_used_at` | DATETIME | Sí | NULL | Fecha |
| `last_ip` | VARCHAR(45) | Sí | NULL | — |
| `revoked_at` | DATETIME | Sí | NULL | Fecha |
| `revoked_reason` | VARCHAR(16) | Sí | NULL | `manual` = revocada manualmente, `expired` = revocada automáticamente al expirar |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Fecha de creación |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Fecha de la última modificación |

Índices: clave primaria `PRIMARY` (id); única `uk_bot_keys_uid` (key_uid); única `uk_bot_keys_hash` (token_hash); normal `idx_bot_keys_user` (user_id); normal `idx_bot_keys_expires` (expires_at)

### bot_approvals

Eventos de aprobación de BotKey de este sitio. El payload y el hash quedan fijos al crearlos; tras la aprobación se ejecuta exactamente esta versión.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de incremento automático |
| `approval_uid` | CHAR(26) | No | — | — |
| `key_id` | INT | No | — | — |
| `key_uid` | CHAR(26) | No | — | — |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `audience` | VARCHAR(32) | No | — | — |
| `scope` | VARCHAR(96) | No | — | — |
| `action` | VARCHAR(64) | No | — | — |
| `summary` | TEXT | No | — | — |
| `payload` | TEXT | No | — | — |
| `payload_hash` | CHAR(64) | No | — | SHA-256 de la acción más el contenido de entrada; tanto la aprobación como la ejecución se basan en él |
| `status` | VARCHAR(16) | No | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | Sí | NULL | — |
| `user_agent` | VARCHAR(255) | Sí | NULL | UA del cliente |
| `expires_at` | DATETIME | No | — | Fecha |
| `decided_at` | DATETIME | Sí | NULL | Fecha |
| `decided_ip` | VARCHAR(45) | Sí | NULL | — |
| `executed_at` | DATETIME | Sí | NULL | Fecha |
| `result` | MEDIUMTEXT | Sí | NULL | — |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Fecha de creación |

Índices: clave primaria `PRIMARY` (id); única `uk_bot_approvals_uid` (approval_uid); normal `idx_bot_approvals_key` (key_id); normal `idx_bot_approvals_user_status` (user_id, status); normal `idx_bot_approvals_hash` (payload_hash); normal `idx_bot_approvals_expires` (expires_at)

### bot_events

Registro de eventos ligero de BotKey. Registra las llamadas de clave, aprobaciones, resultados de ejecución e IPs de origen; la clave original nunca se guarda en la base de datos.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | BIGINT | No | — | Clave primaria de incremento automático |
| `key_id` | INT | Sí | NULL | — |
| `key_uid` | CHAR(26) | Sí | NULL | — |
| `user_id` | INT | Sí | NULL | Cuenta propietaria (`users.id`) |
| `audience` | VARCHAR(32) | No | '' | — |
| `scope` | VARCHAR(96) | No | '' | — |
| `action` | VARCHAR(64) | No | '' | — |
| `status` | VARCHAR(16) | No | '' | Marcador de estado |
| `detail` | TEXT | Sí | NULL | — |
| `ip` | VARCHAR(45) | Sí | NULL | — |
| `user_agent` | VARCHAR(255) | Sí | NULL | UA del cliente |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Fecha de creación |

Índices: clave primaria `PRIMARY` (id); normal `idx_bot_events_user` (user_id); normal `idx_bot_events_key` (key_id); normal `idx_bot_events_created` (created_at)
