# Tablas de base de datos: sitios y contenido

> Esta página la genera `code-scripts/docgen.php`; vuelve a generarla después de cambiar el código; los cambios manuales se sobrescribirán.
>
> Fuente: `database/schema.sql` y `docs-internal/docmeta/tables.json`

## Sitios y contenido

### site_settings

Ajustes del sitio que pueden modificarse en la página «Ajustes» del panel de administración. Se almacenan como pares clave-valor y sobrescriben los valores predeterminados del mismo nombre en `config/`.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `k` | VARCHAR(64) | No | — | — |
| `v` | TEXT | No | — | — |

Índices: clave primaria `PRIMARY` (k)

### app_meta

Metadatos del sitio. Registran la versión instalada y el estado de actualización; `php bin/nomen upgrade` los usa para determinar si hay migraciones pendientes.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `k` | VARCHAR(64) | No | — | — |
| `v` | TEXT | No | — | — |

Índices: clave primaria `PRIMARY` (k)

### activity_logs

Registro de actividad. Los inicios de sesión, los cambios de contraseña y las acciones de administración se registran aquí; se muestra en el panel por UNID y los plugins lo escriben mediante `ActivityLog::record`.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | BIGINT | No | — | clave primaria de incremento automático |
| `unid` | CHAR(26) | No | — | identificador público (ULID de 26 caracteres; solo este se muestra en la interfaz) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | No | user | — |
| `actor_id` | INT | Sí | NULL | — |
| `actor_username` | VARCHAR(64) | Sí | NULL | — |
| `action` | VARCHAR(64) | No | — | — |
| `category` | VARCHAR(32) | No | — | — |
| `level` | VARCHAR(16) | No | blue | — |
| `target_type` | VARCHAR(32) | Sí | NULL | — |
| `target_id` | VARCHAR(64) | Sí | NULL | — |
| `target_name` | VARCHAR(255) | Sí | NULL | — |
| `summary` | VARCHAR(255) | Sí | NULL | — |
| `changes` | MEDIUMTEXT | Sí | — | — |
| `ip_address` | VARCHAR(45) | Sí | NULL | IP del cliente |
| `user_agent` | VARCHAR(500) | Sí | NULL | UA del cliente |
| `device_name` | VARCHAR(100) | Sí | NULL | — |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | hora de creación |

Índices: único `uk_unid` (unid); clave primaria `PRIMARY` (id); normal `idx_actor` (actor_type, actor_id, created_at); normal `idx_action` (action, created_at); normal `idx_category` (category, created_at); normal `idx_level` (level, created_at); normal `idx_created` (created_at)

### notifications

Notificaciones internas del sitio. `notification.created` solo se dispara después de insertar el registro; el envío del correo depende de los interruptores por categoría del usuario.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | BIGINT | No | — | clave primaria de incremento automático |
| `user_id` | INT | No | — | cuenta propietaria (`users.id`) |
| `category` | VARCHAR(20) | No | — | — |
| `title` | VARCHAR(190) | No | — | — |
| `body` | TEXT | No | — | — |
| `link` | VARCHAR(500) | Sí | NULL | — |
| `link_text` | VARCHAR(50) | Sí | NULL | — |
| `dedupe_key` | VARCHAR(64) | Sí | NULL | — |
| `email_sent_at` | DATETIME | Sí | NULL | Tiempo |
| `read_at` | DATETIME | Sí | NULL | Tiempo |
| `created_at` | DATETIME | No | CURRENT_TIMESTAMP | hora de creación |

Índices: clave primaria `PRIMARY` (id); único `uk_user_dedupe` (user_id, dedupe_key); normal `idx_user_read` (user_id, read_at)

### user_notification_settings

Interruptores de las categorías de notificación. Si no hay registros, todo usa los valores predeterminados; solo se guardan filas de las categorías que el usuario ha modificado.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `user_id` | INT | No | — | cuenta propietaria (`users.id`) |
| `notify_system_important` | TINYINT | No | 1 | — |
| `notify_system_general` | TINYINT | No | 0 | — |
| `notify_system_interact` | TINYINT | No | 0 | — |
| `updated_at` | DATETIME | No | CURRENT_TIMESTAMP | hora de la última modificación |

Índices: clave primaria `PRIMARY` (user_id)

### cache_items

Tabla usada por el controlador de caché de la base de datos. Cuando Redis no está configurado, la caché se guarda aquí, almacenando el tiempo de expiración y el valor serializado por clave.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `k` | VARCHAR(191) | No | — | — |
| `v` | MEDIUMTEXT | No | — | — |
| `expires_at` | INT | No | — | Tiempo |

Índices: clave primaria `PRIMARY` (k); normal `idx_expires_at` (expires_at)

### scheduled_tasks

Estado de ejecución de las tareas programadas. Una fila por tarea, que registra el intervalo, la próxima hora de ejecución, el bloqueo ocupado y el último resultado; las columnas de tiempo son marcas de tiempo Unix.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `name` | VARCHAR(64) | No | — | id de la tarea; el núcleo usa `core.tick` y los plugins usan `slug.name` |
| `interval_seconds` | INT | No | 300 | intervalo declarado por la tarea, solo para mostrarse en el panel; el vencimiento real se ve en `next_run_at` |
| `next_run_at` | BIGINT | No | 0 | próxima hora de vencimiento; 0 significa que se ejecuta en el próximo latido |
| `running_until` | BIGINT | No | 0 | hora de expiración del bloqueo ocupado; 0 significa libre |
| `last_run_at` | BIGINT | No | 0 | hora de inicio de la última ejecución |
| `last_finished_at` | BIGINT | No | 0 | hora de fin de la última ejecución |
| `last_status` | VARCHAR(16) | No | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | No | '' | mensaje de error del último fallo; se vacía al tener éxito |
| `failures` | INT | No | 0 | número de fallos consecutivos; se pone a cero tras un éxito |

Índices: clave primaria `PRIMARY` (name)

### scheduled_queue

Cola de tareas únicas. `Schedule::soon()` escribe aquí el id de la tarea, el payload y el tiempo de vencimiento; se ejecutan en el próximo latido. Las devoluciones de llamada se registran en `schedule.handlers`; no se almacenan cierres.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | BIGINT | No | — | clave primaria de incremento automático |
| `task` | VARCHAR(64) | No | — | id de la tarea en cola, que corresponde a la devolución de llamada registrada en `schedule.handlers` |
| `payload` | MEDIUMTEXT | No | — | cadena JSON, los datos que recibe la devolución de llamada |
| `due_at` | BIGINT | No | 0 | hora de vencimiento, marca de tiempo Unix |
| `created_at` | BIGINT | No | 0 | hora de encolado |
| `claimed_until` | BIGINT | No | 0 | hora de expiración del bloqueo de ejecución; 0 significa libre |
| `status` | VARCHAR(16) | No | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | No | '' | mensaje de error del último fallo |
| `finished_at` | BIGINT | No | 0 | hora de finalización; 0 significa que aún no ha terminado |

Índices: clave primaria `PRIMARY` (id); normal `idx_scheduled_queue_due` (status, due_at); normal `idx_scheduled_queue_task` (task)

### scheduled_runs

Lo que ha ejecutado recientemente el programador. Las tareas normales y las de cola reciben cada una una fila; `Schedule::recentRuns()` y `Schedule::running()` leen esta tabla, y el latido limpia los registros de más de 7 días.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `id` | BIGINT | No | — | clave primaria de incremento automático |
| `task` | VARCHAR(64) | No | — | id de la tarea |
| `kind` | VARCHAR(16) | No | task | `task` (tarea normal) / `queue` (tarea única en cola) |
| `started_at` | BIGINT | No | 0 | hora de inicio |
| `finished_at` | BIGINT | No | 0 | hora de finalización; 0 significa que sigue en ejecución |
| `status` | VARCHAR(16) | No | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | No | '' | mensaje de error más duración; solo la duración al tener éxito |

Índices: clave primaria `PRIMARY` (id); normal `idx_scheduled_runs_started` (started_at); normal `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

Registros de ejecución de las migraciones de plugins. `php bin/nomen plugins migrate` determina mediante la tabla y el nombre de archivo cuáles ya se han ejecutado.

| Campo | Tipo | Anulable | Predeterminado | Descripción |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | No | — | — |
| `filename` | VARCHAR(191) | No | — | — |
| `applied_at` | DATETIME | No | CURRENT_TIMESTAMP | Tiempo |

Índices: clave primaria `PRIMARY` (plugin, filename)
