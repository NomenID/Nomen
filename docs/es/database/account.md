# Tablas de base de datos: cuentas e identidad

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla después de cambiar el código: las ediciones manuales se sobrescriben.
>
> Fuente: `database/schema.sql` y `docs-internal/docmeta/tables.json`

## Cuentas e identidad

### users

Tabla principal de cuentas. Una fila por cuenta; el hash de contraseña, el estado, el rol y el interruptor de TOTP están todos aquí.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de autoincremento |
| `unid` | CHAR(26) | No | — | Identificador público (ULID de 26 caracteres; es el único que se muestra en la interfaz) |
| `oauth_id` | VARCHAR(100) | Sí | NULL | ID externo de un inicio de sesión de terceros antiguo; las integraciones posteriores pasan por `user_identities` |
| `username` | VARCHAR(32) | No | — | Nombre de inicio de sesión, único; la interfaz prefiere mostrar `display_name` |
| `email` | VARCHAR(255) | Sí | NULL | Correo principal (columna heredada; los datos reales de varios correos están en `user_emails`) |
| `country` | CHAR(2) | Sí | NULL | Código de país / región; solo se recoge cuando la función opcional `country` está activada |
| `birth_date` | DATE | Sí | NULL | Fecha de nacimiento; participa en la comprobación de la edad de consentimiento |
| `gender` | VARCHAR(30) | Sí | NULL | Género; los valores permitidos se definen en `config/genders.php` |
| `locale` | VARCHAR(16) | Sí | NULL | Preferencia de idioma de la cuenta; tiene prioridad sobre el idioma del navegador |
| `skin` | VARCHAR(32) | Sí | NULL | Skin elegido por la cuenta; los dispositivos no conectados usan el skin predeterminado del sitio |
| `timezone` | VARCHAR(64) | Sí | NULL | Zona horaria personal (nombre IANA); si está vacío, sigue la zona horaria del sitio de `config/time.php` |
| `dashboard_order` | TEXT | Sí | — | — |
| `admin_columns` | TEXT | Sí | — | Preferencia de columnas para la lista de usuarios del panel de administración (matriz JSON); solo se lee en el área de administración, no afecta al frontend |
| `password_hash` | VARCHAR(255) | No | '' | Hash de contraseña (con el pepper de `config/app.php`) |
| `display_name` | VARCHAR(64) | Sí | NULL | Nombre para mostrar; si está vacío, la interfaz vuelve al nombre de usuario |
| `avatar` | VARCHAR(512) | Sí | NULL | URL del avatar; los subidos se guardan en `public/assets/avatars/` |
| `bio` | TEXT | Sí | — | Biografía del perfil |
| `email_verified` | TINYINT(1) | No | 0 | Si el correo principal está verificado; las cuentas sin verificar se detienen en `/activate` |
| `email_send_disabled` | TINYINT(1) | No | 0 | — |
| `email_verify_token` | VARCHAR(64) | Sí | NULL | Token de activación del registro (de un solo uso) |
| `email_verify_token_expires_at` | DATETIME | Sí | NULL | Tiempo de expiración del token de activación |
| `email_verify_last_sent_at` | DATETIME | Sí | NULL | Última vez que se reenvió el correo de activación; se usa para limitar la frecuencia |
| `pending_email` | VARCHAR(255) | Sí | NULL | La nueva dirección guardada al cambiar de correo; solo se escribe en `user_emails` tras la verificación |
| `pending_email_token` | VARCHAR(64) | Sí | NULL | Token de confirmación para cambiar de correo |
| `pending_email_token_expires_at` | DATETIME | Sí | NULL | Tiempo de expiración del token de cambio de correo |
| `status` | TINYINT(1) | No | 1 | 1 activado, 0 desactivado; las cuentas desactivadas siempre se rechazan al iniciar sesión |
| `role` | ENUM('USER','ADMIN') | No | user | `user` o `admin` |
| `created_by` | INT | Sí | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | No | new_device | Política de verificación en dos pasos: `every_login` la exige en cada inicio de sesión, `new_device` solo en dispositivos nuevos |
| `two_factor_disabled` | TINYINT(1) | No | 0 | — |
| `last_login_at` | DATETIME | Sí | NULL | Última hora de inicio de sesión; solo se escribe cuando el inicio de sesión tiene éxito |
| `last_login_ip` | VARCHAR(45) | Sí | NULL | Última IP de inicio de sesión |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Hora de creación |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Hora de la última modificación |
| `password_reset_code` | VARCHAR(6) | Sí | NULL | — |
| `password_reset_code_expires_at` | DATETIME | Sí | NULL | Hora |

Índices: único `uk_unid` (unid); clave primaria `PRIMARY` (id); único `username` (username); único `email` (email); único `uk_oauth_id` (oauth_id); común `idx_email` (email); común `idx_username` (username); común `idx_email_verify_token` (email_verify_token); común `idx_pending_email_token` (pending_email_token); común `idx_created_by` (created_by)

### user_activity

Última hora de actividad e IP. La escriben las solicitudes conectadas según el intervalo de limitación de `config/activity.php`; la lista de usuarios en línea del panel de administración también lee esta tabla y no modifica `users.updated_at`.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `last_active_at` | DATETIME | No | — | Hora |
| `last_active_ip` | VARCHAR(45) | Sí | NULL | IP en la última actividad; solo se muestra en la página de detalle de administración |

Índices: clave primaria `PRIMARY` (user_id); común `idx_last_active` (last_active_at)

### user_emails

Correos de una cuenta. Una cuenta puede tener varios correos, uno de ellos principal; el inicio de sesión, las notificaciones y la recuperación consultan el estado de verificación aquí.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de autoincremento |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `email` | VARCHAR(255) | No | — | — |
| `is_primary` | TINYINT(1) | No | 0 | — |
| `verified` | TINYINT(1) | No | 0 | — |
| `verify_token` | VARCHAR(64) | Sí | NULL | — |
| `verify_token_expires_at` | DATETIME | Sí | NULL | Hora |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Hora de creación |
| `verified_at` | DATETIME | Sí | NULL | Hora |
| `secondary_email` | VARCHAR(255) | Sí | — | — |

Índices: clave primaria `PRIMARY` (id); único `uniq_user_email` (user_id, email); único `uniq_secondary_email` (secondary_email); común `idx_email` (email)

### pending_registrations

Registros pendientes de activación. Se guardan aquí después de rellenar el formulario de registro y antes de hacer clic en el enlace de activación; se eliminan tras activarse o expirar.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | BIGINT | No | — | Clave primaria de autoincremento |
| `email` | VARCHAR(255) | No | — | — |
| `username` | VARCHAR(32) | No | — | — |
| `password_hash` | VARCHAR(255) | No | — | Hash de contraseña (con el pepper de `config/app.php`) |
| `country` | CHAR(2) | Sí | NULL | — |
| `birth_date` | DATE | Sí | NULL | — |
| `gender` | VARCHAR(30) | Sí | NULL | — |
| `is_under_16` | TINYINT(1) | No | 0 | — |
| `code_hash` | CHAR(128) | No | — | — |
| `attempts` | TINYINT | No | 0 | — |
| `last_sent_at` | DATETIME | Sí | NULL | Hora |
| `expires_at` | DATETIME | No | — | Hora |
| `ip_address` | VARCHAR(45) | Sí | NULL | IP del cliente |
| `user_agent` | VARCHAR(500) | Sí | NULL | Agente de usuario del cliente |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | Hora de creación |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | Hora de la última modificación |

Índices: clave primaria `PRIMARY` (id); único `uk_email` (email); común `idx_expires` (expires_at)

### user_devices

Dispositivos que han iniciado sesión. Se distinguen por `device_id`; se registran la IP y el UA, y un `trusted_at` no vacío significa que el administrador del sitio o el usuario confió en este dispositivo.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de autoincremento |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `device_id` | VARCHAR(64) | No | — | — |
| `device_name` | VARCHAR(200) | No | '' | — |
| `ip_address` | VARCHAR(45) | No | '' | IP del cliente |
| `user_agent` | TEXT | Sí | — | Agente de usuario del cliente |
| `first_seen_at` | TIMESTAMP | Sí | CURRENT_TIMESTAMP | Hora |
| `last_seen_at` | TIMESTAMP | Sí | NULL | Hora |
| `trusted_at` | TIMESTAMP | Sí | NULL | Hora |

Índices: clave primaria `PRIMARY` (id); único `uk_device` (user_id, device_id)

### user_biometrics

Credenciales WebAuthn / biométricas. La clave pública se guarda aquí; la privada permanece en el dispositivo del usuario, y el inicio de sesión realiza una verificación de firma.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | BIGINT | No | — | Clave primaria de autoincremento |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `credential_id` | TEXT | No | — | — |
| `public_key` | TEXT | No | — | — |
| `sign_count` | INT | Sí | 0 | — |
| `transports` | TEXT | Sí | — | — |
| `device_type` | VARCHAR(50) | Sí | NULL | — |
| `revoked` | TINYINT | Sí | 0 | — |
| `created_at` | DATETIME | Sí | CURRENT_TIMESTAMP | Hora de creación |

Índices: clave primaria `PRIMARY` (id); común `idx_user_id` (user_id)

### user_totp_secrets

Claves y estado de activación de la verificación en dos pasos (TOTP). Las claves están en una tabla aparte; borrar una fila equivale a desactivar la verificación en dos pasos de esa cuenta.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de autoincremento |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `secret` | VARCHAR(64) | No | — | — |
| `verified` | TINYINT(1) | No | 0 | — |
| `created_at` | TIMESTAMP | Sí | CURRENT_TIMESTAMP | Hora de creación |
| `updated_at` | TIMESTAMP | Sí | CURRENT_TIMESTAMP | Hora de la última modificación |

Índices: clave primaria `PRIMARY` (id); único `uk_user` (user_id)

### user_recovery_codes

Códigos de recuperación de respaldo. Cada código se usa una sola vez; tras usarlo se marca la hora, y cuando se agotan todos hay que generar otros nuevos.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de autoincremento |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `code_hash` | VARCHAR(255) | No | — | — |
| `batch_id` | VARCHAR(32) | No | — | — |
| `used_at` | TIMESTAMP | Sí | NULL | Hora |
| `created_at` | TIMESTAMP | Sí | CURRENT_TIMESTAMP | Hora de creación |

Índices: clave primaria `PRIMARY` (id); común `idx_user` (user_id); común `idx_user_used` (user_id, used_at); común `idx_batch` (batch_id)

### user_temp_keys

Claves temporales. Credenciales de un solo uso emitidas para situaciones en las que escribir la contraseña es incómodo; expiran y dejan de funcionar.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | INT | No | — | Clave primaria de autoincremento |
| `user_id` | INT | No | — | Cuenta propietaria (`users.id`) |
| `key_hash` | VARCHAR(255) | No | — | — |
| `label` | VARCHAR(50) | Sí | NULL | — |
| `expires_at` | DATETIME | No | — | Hora |
| `last_used_at` | DATETIME | Sí | NULL | Hora |
| `created_at` | DATETIME | Sí | CURRENT_TIMESTAMP | Hora de creación |

Índices: clave primaria `PRIMARY` (id); común `idx_user_temp_keys_user` (user_id); común `idx_user_temp_keys_expires` (expires_at)

### user_groups

Pertenencia de usuarios a grupos de permisos. Un usuario puede estar en varios grupos a la vez y las capacidades se unen; los grupos implícitos (`*` / `user`) no se escriben aquí.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `user_id` | INT | No | — | ID de cuenta, corresponde a `users.id` |
| `grp` | VARCHAR(64) | No | — | Nombre del grupo. Los grupos y sus concesiones predeterminadas se definen en `config/permissions.php` |
| `granted_by` | INT | No | 0 | ID de la cuenta que hizo la concesión; 0 significa que la escribió el instalador o la línea de comandos |
| `granted_at` | TIMESTAMP | No | CURRENT_TIMESTAMP | Hora de la concesión |

Índices: clave primaria `PRIMARY` (user_id, grp); común `idx_user_groups_grp` (grp)

### group_rules

Reglas de anulación escritas en la página «Permisos» del panel de administración; tienen prioridad sobre los valores predeterminados de `config/permissions.php`, y borrar una fila vuelve a la configuración.

> `allowed` = 0 es una negación explícita y prevalece sobre el permiso de cualquier otro grupo.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | No | — | Nombre del grupo |
| `ability` | VARCHAR(128) | No | — | Nombre de la capacidad, p. ej. `users.manage`; también admite comodines `*` y `users.*` |
| `allowed` | TINYINT | No | 1 | 1 permitido, 0 denegado |
| `updated_at` | TIMESTAMP | No | CURRENT_TIMESTAMP | Hora de la última modificación |

Índices: clave primaria `PRIMARY` (grp, ability)

### permission_groups

Grupos de permisos personalizados creados en la página «Permisos» del panel de administración; los grupos integrados siguen definidos en `config/permissions.php`.

> La pertenencia está en `user_groups` y las reglas de capacidad en `group_rules`; solo se pueden eliminar grupos vacíos.

| Columna | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `name` | VARCHAR(64) | No | — | Nombre del grupo, único; letras minúsculas, dígitos y guiones |
| `label` | VARCHAR(191) | No | — | Nombre del grupo que se muestra en el panel de administración |
| `created_by` | INT | No | 0 | id de la cuenta creadora |
| `created_at` | TIMESTAMP | No | CURRENT_TIMESTAMP | Hora de creación |

Índices: clave primaria `PRIMARY` (name)
