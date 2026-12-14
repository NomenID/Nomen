# Таблицы базы данных: сайты и контент

> Эта страница генерируется `code-scripts/docgen.php`; после изменения кода просто сгенерируйте её заново. Ручные правки будут перезаписаны.
>
> Источники: `database/schema.sql` и `docs-internal/docmeta/tables.json`

## Сайты и контент

### site_settings

Настройки сайта, которые можно изменить на странице «Настройки» в панели администратора. Хранятся как пары «ключ — значение» и переопределяют одноимённые значения по умолчанию из `config/`.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Нет | — | — |
| `v` | TEXT | Нет | — | — |

Индексы: первичный ключ `PRIMARY` (k)

### app_meta

Метаинформация сайта. Фиксирует установленную версию и статус обновления; `php bin/nomen upgrade` по ней определяет, есть ли миграции, которые нужно запустить.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Нет | — | — |
| `v` | TEXT | Нет | — | — |

Индексы: первичный ключ `PRIMARY` (k)

### activity_logs

Журнал активности. Входы, смена пароля и действия администратора фиксируются здесь; панель администратора показывает их по UNID, а плагины записывают через `ActivityLog::record`.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | BIGINT | Нет | — | автоинкрементный первичный ключ |
| `unid` | CHAR(26) | Нет | — | внешний номер (ULID из 26 символов; в интерфейсе показывается только он) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | Нет | user | — |
| `actor_id` | INT | Да | NULL | — |
| `actor_username` | VARCHAR(64) | Да | NULL | — |
| `action` | VARCHAR(64) | Нет | — | — |
| `category` | VARCHAR(32) | Нет | — | — |
| `level` | VARCHAR(16) | Нет | blue | — |
| `target_type` | VARCHAR(32) | Да | NULL | — |
| `target_id` | VARCHAR(64) | Да | NULL | — |
| `target_name` | VARCHAR(255) | Да | NULL | — |
| `summary` | VARCHAR(255) | Да | NULL | — |
| `changes` | MEDIUMTEXT | Да | — | — |
| `ip_address` | VARCHAR(45) | Да | NULL | IP клиента |
| `user_agent` | VARCHAR(500) | Да | NULL | UA клиента |
| `device_name` | VARCHAR(100) | Да | NULL | — |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | время создания |

Индексы: уникальный `uk_unid` (unid); первичный ключ `PRIMARY` (id); обычный `idx_actor` (actor_type, actor_id, created_at); обычный `idx_action` (action, created_at); обычный `idx_category` (category, created_at); обычный `idx_level` (level, created_at); обычный `idx_created` (created_at)

### notifications

Внутренние уведомления. `notification.created` срабатывает только после записи строки в базу; отправка письма определяется переключателями категорий пользователя.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | BIGINT | Нет | — | автоинкрементный первичный ключ |
| `user_id` | INT | Нет | — | учётная запись-владелец (`users.id`) |
| `category` | VARCHAR(20) | Нет | — | — |
| `title` | VARCHAR(190) | Нет | — | — |
| `body` | TEXT | Нет | — | — |
| `link` | VARCHAR(500) | Да | NULL | — |
| `link_text` | VARCHAR(50) | Да | NULL | — |
| `dedupe_key` | VARCHAR(64) | Да | NULL | — |
| `email_sent_at` | DATETIME | Да | NULL | время |
| `read_at` | DATETIME | Да | NULL | время |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | время создания |

Индексы: первичный ключ `PRIMARY` (id); уникальный `uk_user_dedupe` (user_id, dedupe_key); обычный `idx_user_read` (user_id, read_at)

### user_notification_settings

Переключатели категорий уведомлений. Нет записи — значит, всё работает по умолчанию; строка сохраняется только для той категории, которую пользователь изменил.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `user_id` | INT | Нет | — | учётная запись-владелец (`users.id`) |
| `notify_system_important` | TINYINT | Нет | 1 | — |
| `notify_system_general` | TINYINT | Нет | 0 | — |
| `notify_system_interact` | TINYINT | Нет | 0 | — |
| `updated_at` | DATETIME | Нет | CURRENT_TIMESTAMP | время последнего изменения |

Индексы: первичный ключ `PRIMARY` (user_id)

### cache_items

Таблица драйвера кэша в базе данных. Если Redis не настроен, кэш попадает сюда; для каждого ключа хранятся время истечения и сериализованное значение.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `k` | VARCHAR(191) | Нет | — | — |
| `v` | MEDIUMTEXT | Нет | — | — |
| `expires_at` | INT | Нет | — | время |

Индексы: первичный ключ `PRIMARY` (k); обычный `idx_expires_at` (expires_at)

### scheduled_tasks

Статус выполнения запланированных задач. По одной строке на задачу; хранятся интервал, время следующего запуска, блокировка занятости и последний результат. Все колонки времени — Unix-метки времени.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Нет | — | id задачи; ядро использует `core.tick`, плагины — `slug.name` |
| `interval_seconds` | INT | Нет | 300 | интервал, объявленный задачей, только для показа в панели администратора; реальный срок определяется по `next_run_at` |
| `next_run_at` | BIGINT | Нет | 0 | следующий срок; 0 означает, что выполнится при следующем heartbeat |
| `running_until` | BIGINT | Нет | 0 | время истечения блокировки занятости; 0 означает, что она свободна |
| `last_run_at` | BIGINT | Нет | 0 | время начала последнего выполнения |
| `last_finished_at` | BIGINT | Нет | 0 | время завершения последнего выполнения |
| `last_status` | VARCHAR(16) | Нет | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | Нет | '' | сообщение об ошибке последнего сбоя; очищается при успехе |
| `failures` | INT | Нет | 0 | число сбоев подряд; сбрасывается после одного успеха |

Индексы: первичный ключ `PRIMARY` (name)

### scheduled_queue

Очередь одноразовых задач. `Schedule::soon()` записывает сюда id задачи, payload и срок; выполнение — при следующем heartbeat. Callback'и регистрируются в `schedule.handlers`; замыкания не хранятся.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | BIGINT | Нет | — | автоинкрементный первичный ключ |
| `task` | VARCHAR(64) | Нет | — | id задачи очереди; соответствует callback'у, зарегистрированному в `schedule.handlers` |
| `payload` | MEDIUMTEXT | Нет | — | строка JSON; данные, которые получает callback |
| `due_at` | BIGINT | Нет | 0 | срок, Unix-метка времени |
| `created_at` | BIGINT | Нет | 0 | время постановки в очередь |
| `claimed_until` | BIGINT | Нет | 0 | время истечения блокировки выполнения; 0 означает, что она свободна |
| `status` | VARCHAR(16) | Нет | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | Нет | '' | сообщение об ошибке последнего сбоя |
| `finished_at` | BIGINT | Нет | 0 | время завершения; 0 означает, что ещё не завершилась |

Индексы: первичный ключ `PRIMARY` (id); обычный `idx_scheduled_queue_due` (status, due_at); обычный `idx_scheduled_queue_task` (task)

### scheduled_runs

Что недавно выполнял планировщик. Обычные задачи и задачи из очереди записываются по одной строке каждая; `Schedule::recentRuns()` и `Schedule::running()` читают эту таблицу. Записи старше 7 дней очищает heartbeat.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | BIGINT | Нет | — | автоинкрементный первичный ключ |
| `task` | VARCHAR(64) | Нет | — | id задачи |
| `kind` | VARCHAR(16) | Нет | task | `task` (обычная задача) / `queue` (одноразовая задача из очереди) |
| `started_at` | BIGINT | Нет | 0 | время начала |
| `finished_at` | BIGINT | Нет | 0 | время завершения; 0 означает, что ещё выполняется |
| `status` | VARCHAR(16) | Нет | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | Нет | '' | сообщение об ошибке плюс длительность; при успехе — только длительность |

Индексы: первичный ключ `PRIMARY` (id); обычный `idx_scheduled_runs_started` (started_at); обычный `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

Записи о выполнении миграций плагинов. `php bin/nomen plugins migrate` по таблице и имени файла определяет, какие уже были запущены.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | Нет | — | — |
| `filename` | VARCHAR(191) | Нет | — | — |
| `applied_at` | DATETIME | Нет | CURRENT_TIMESTAMP | время |

Индексы: первичный ключ `PRIMARY` (plugin, filename)
