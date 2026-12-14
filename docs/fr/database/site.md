# Tables de base de données : sites et contenu

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après avoir modifié le code — les modifications manuelles seront écrasées.
>
> Sources : `database/schema.sql` et `docs-internal/docmeta/tables.json`

## Sites et contenu

### site_settings

Réglages du site modifiables depuis la page « Paramètres » du panneau d'administration. Stockés sous forme de paires clé-valeur, ils remplacent les valeurs par défaut de même nom dans `config/`.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Non | — | — |
| `v` | TEXT | Non | — | — |

Index : clé primaire `PRIMARY` (k)

### app_meta

Métadonnées du site. Enregistrent la version installée et l'état de mise à niveau ; `php bin/nomen upgrade` s'en sert pour déterminer si des migrations doivent être exécutées.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Non | — | — |
| `v` | TEXT | Non | — | — |

Index : clé primaire `PRIMARY` (k)

### activity_logs

Journal d'activité. Connexions, changements de mot de passe et actions d'administration sont tous enregistrés ici ; affiché dans l'administration par UNID, écrit par les plugins via `ActivityLog::record`.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | BIGINT | Non | — | clé primaire à auto-incrément |
| `unid` | CHAR(26) | Non | — | identifiant public (ULID de 26 caractères ; seul celui-ci est affiché dans l'interface) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | Non | user | — |
| `actor_id` | INT | Oui | NULL | — |
| `actor_username` | VARCHAR(64) | Oui | NULL | — |
| `action` | VARCHAR(64) | Non | — | — |
| `category` | VARCHAR(32) | Non | — | — |
| `level` | VARCHAR(16) | Non | blue | — |
| `target_type` | VARCHAR(32) | Oui | NULL | — |
| `target_id` | VARCHAR(64) | Oui | NULL | — |
| `target_name` | VARCHAR(255) | Oui | NULL | — |
| `summary` | VARCHAR(255) | Oui | NULL | — |
| `changes` | MEDIUMTEXT | Oui | — | — |
| `ip_address` | VARCHAR(45) | Oui | NULL | IP du client |
| `user_agent` | VARCHAR(500) | Oui | NULL | UA du client |
| `device_name` | VARCHAR(100) | Oui | NULL | — |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | heure de création |

Index : unique `uk_unid` (unid) ; clé primaire `PRIMARY` (id) ; normal `idx_actor` (actor_type, actor_id, created_at) ; normal `idx_action` (action, created_at) ; normal `idx_category` (category, created_at) ; normal `idx_level` (level, created_at) ; normal `idx_created` (created_at)

### notifications

Notifications internes au site. `notification.created` n'est déclenché qu'après l'insertion de la ligne ; l'envoi d'un e-mail dépend des interrupteurs par catégorie de l'utilisateur.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | BIGINT | Non | — | clé primaire à auto-incrément |
| `user_id` | INT | Non | — | compte propriétaire (`users.id`) |
| `category` | VARCHAR(20) | Non | — | — |
| `title` | VARCHAR(190) | Non | — | — |
| `body` | TEXT | Non | — | — |
| `link` | VARCHAR(500) | Oui | NULL | — |
| `link_text` | VARCHAR(50) | Oui | NULL | — |
| `dedupe_key` | VARCHAR(64) | Oui | NULL | — |
| `email_sent_at` | DATETIME | Oui | NULL | Heure |
| `read_at` | DATETIME | Oui | NULL | Heure |
| `created_at` | DATETIME | Non | CURRENT_TIMESTAMP | heure de création |

Index : clé primaire `PRIMARY` (id) ; unique `uk_user_dedupe` (user_id, dedupe_key) ; normal `idx_user_read` (user_id, read_at)

### user_notification_settings

Interrupteurs des catégories de notifications. L'absence de ligne signifie que tout suit les valeurs par défaut ; seules les catégories modifiées par l'utilisateur sont stockées.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `user_id` | INT | Non | — | compte propriétaire (`users.id`) |
| `notify_system_important` | TINYINT | Non | 1 | — |
| `notify_system_general` | TINYINT | Non | 0 | — |
| `notify_system_interact` | TINYINT | Non | 0 | — |
| `updated_at` | DATETIME | Non | CURRENT_TIMESTAMP | heure de la dernière modification |

Index : clé primaire `PRIMARY` (user_id)

### cache_items

Table utilisée par le pilote de cache de la base de données. Sans Redis configuré, le cache atterrit ici, stockant le délai d'expiration et la valeur sérialisée par clé.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `k` | VARCHAR(191) | Non | — | — |
| `v` | MEDIUMTEXT | Non | — | — |
| `expires_at` | INT | Non | — | Heure |

Index : clé primaire `PRIMARY` (k) ; normal `idx_expires_at` (expires_at)

### scheduled_tasks

État d'exécution des tâches planifiées. Une ligne par tâche, enregistrant l'intervalle, la prochaine exécution, le verrou détenu et le dernier résultat ; les colonnes de temps sont des horodatages Unix.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Non | — | identifiant de la tâche ; le noyau utilise `core.tick`, les plugins utilisent `slug.name` |
| `interval_seconds` | INT | Non | 300 | intervalle déclaré par la tâche, uniquement pour l'affichage dans l'administration ; l'échéance réelle se lit dans `next_run_at` |
| `next_run_at` | BIGINT | Non | 0 | prochaine échéance ; 0 signifie qu'elle s'exécute au prochain battement |
| `running_until` | BIGINT | Non | 0 | expiration du verrou détenu ; 0 signifie libre |
| `last_run_at` | BIGINT | Non | 0 | heure du dernier début d'exécution |
| `last_finished_at` | BIGINT | Non | 0 | heure de la dernière fin d'exécution |
| `last_status` | VARCHAR(16) | Non | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | Non | '' | message d'erreur du dernier échec ; effacé en cas de succès |
| `failures` | INT | Non | 0 | nombre de défaillances consécutives ; remis à zéro après un succès |

Index : clé primaire `PRIMARY` (name)

### scheduled_queue

File d'attente des tâches ponctuelles. `Schedule::soon()` y écrit l'identifiant de la tâche, le payload et l'échéance ; l'exécution a lieu au battement suivant. Les callbacks sont enregistrés dans `schedule.handlers` ; aucun closure n'est stocké.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | BIGINT | Non | — | clé primaire à auto-incrément |
| `task` | VARCHAR(64) | Non | — | identifiant de la tâche en file, correspondant au callback enregistré dans `schedule.handlers` |
| `payload` | MEDIUMTEXT | Non | — | chaîne JSON, les données reçues par le callback |
| `due_at` | BIGINT | Non | 0 | échéance, horodatage Unix |
| `created_at` | BIGINT | Non | 0 | heure d'ajout à la file |
| `claimed_until` | BIGINT | Non | 0 | expiration du verrou d'exécution ; 0 signifie libre |
| `status` | VARCHAR(16) | Non | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | Non | '' | message d'erreur du dernier échec |
| `finished_at` | BIGINT | Non | 0 | heure de fin ; 0 signifie pas encore terminé |

Index : clé primaire `PRIMARY` (id) ; normal `idx_scheduled_queue_due` (status, due_at) ; normal `idx_scheduled_queue_task` (task)

### scheduled_runs

Ce que le planificateur a exécuté récemment. Les tâches normales et les tâches en file reçoivent chacune une ligne ; `Schedule::recentRuns()` et `Schedule::running()` lisent cette table, et les enregistrements de plus de 7 jours sont nettoyés par le battement.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `id` | BIGINT | Non | — | clé primaire à auto-incrément |
| `task` | VARCHAR(64) | Non | — | identifiant de la tâche |
| `kind` | VARCHAR(16) | Non | task | `task` (tâche normale) / `queue` (tâche ponctuelle en file) |
| `started_at` | BIGINT | Non | 0 | heure de début |
| `finished_at` | BIGINT | Non | 0 | heure de fin ; 0 signifie encore en cours |
| `status` | VARCHAR(16) | Non | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | Non | '' | message d'échec plus durée ; en cas de succès, uniquement la durée |

Index : clé primaire `PRIMARY` (id) ; normal `idx_scheduled_runs_started` (started_at) ; normal `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

Registres d'exécution des migrations de plugins. `php bin/nomen plugins migrate` détermine d'après la table et le nom de fichier celles qui ont déjà été exécutées.

| Champ | Type | Nullable | Défaut | Description |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | Non | — | — |
| `filename` | VARCHAR(191) | Non | — | — |
| `applied_at` | DATETIME | Non | CURRENT_TIMESTAMP | Heure |

Index : clé primaire `PRIMARY` (plugin, filename)
