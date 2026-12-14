# Tablas de base de datos: recuperación de cuenta y familia

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla después de cambiar el código: los cambios manuales se sobrescribirán.
>
> Fuente: `database/schema.sql` y `docs-internal/docmeta/tables.json`

## Recuperación de cuenta y familia

### account_recovery_requests

Tickets de recuperación de cuenta. Aquí están los datos que rellenó el usuario, las pruebas subidas, el resultado de la revisión del administrador y el token de recuperación de un solo uso.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de incremento automático |
| `unid` | CHAR(26) | No | — | Identificador público (ULID de 26 caracteres; es el único que se muestra en la interfaz) |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `username` | VARCHAR(64) | No | — | — |
| `account_email` | VARCHAR(255) | Sí | NULL | — |
| `birth_date_input` | DATE | Sí | NULL | — |
| `gender_input` | VARCHAR(32) | Sí | NULL | — |
| `birth_date_match` | TINYINT(1) | Sí | NULL | — |
| `gender_match` | TINYINT(1) | Sí | NULL | — |
| `description` | TEXT | Sí | — | — |
| `contact_email` | VARCHAR(255) | No | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | No | pending | Marca de estado |
| `admin_note` | TEXT | Sí | — | — |
| `skip_extra_methods` | TINYINT(1) | No | 0 | — |
| `reviewed_by` | INT | Sí | NULL | — |
| `reviewed_at` | DATETIME | Sí | NULL | Hora |
| `recovery_token_hash` | CHAR(128) | Sí | NULL | — |
| `recovery_token_expires_at` | DATETIME | Sí | NULL | Hora |
| `recovery_token_used_at` | DATETIME | Sí | NULL | Hora |
| `completed_at` | DATETIME | Sí | NULL | Hora |
| `admin_email_notify_at` | DATETIME | Sí | NULL | Hora |
| `ip_address` | VARCHAR(45) | Sí | NULL | IP del cliente |
| `user_agent` | VARCHAR(500) | Sí | NULL | Agente de usuario del cliente |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Creado el |

Índices: único `uk_unid` (unid); clave primaria `PRIMARY` (id); normal `idx_user` (user_id); normal `idx_status_created` (status, created_at); normal `idx_token` (recovery_token_hash)

### family_groups

Grupos familiares. Solo se usan cuando está activada la función opcional `guardians`; una cuenta de un menor pertenece a un grupo familiar.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de incremento automático |
| `unid` | CHAR(26) | No | — | Identificador público (ULID de 26 caracteres; es el único que se muestra en la interfaz) |
| `status` | VARCHAR(16) | No | unclaimed | Marca de estado |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Creado el |
| `claimed_at` | DATETIME | Sí | NULL | Hora |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Modificado por última vez el |

Índices: único `uk_unid` (unid); clave primaria `PRIMARY` (id)

### family_members

Miembros de la familia y relaciones de tutela. Registra quién es el tutor de quién, si se aceptó la invitación y si la relación ha terminado.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de incremento automático |
| `group_id` | INT | No | — | — |
| `kind` | VARCHAR(8) | No | — | — |
| `user_id` | INT | Sí | NULL | Cuenta propietaria (`users.id`) |
| `email` | VARCHAR(255) | Sí | NULL | — |
| `relationship` | VARCHAR(16) | Sí | NULL | — |
| `status` | VARCHAR(16) | No | — | Marca de estado |
| `consent_at` | DATETIME | Sí | NULL | Hora |
| `release_requested_at` | DATETIME | Sí | NULL | Hora |
| `independent_at` | DATETIME | Sí | NULL | Hora |
| `independent_reason` | VARCHAR(16) | Sí | NULL | — |
| `left_at` | DATETIME | Sí | NULL | Hora |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Creado el |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Modificado por última vez el |

Índices: clave primaria `PRIMARY` (id); normal `idx_group` (group_id); normal `idx_user_kind` (user_id, kind); normal `idx_guardian_email` (email)
