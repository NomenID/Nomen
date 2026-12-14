# Таблиці бази даних: сайти та контент

> Ця сторінка генерується `code-scripts/docgen.php`; після зміни коду просто згенеруйте її заново. Ручні правки буде перезаписано.
>
> Джерела: `database/schema.sql` і `docs-internal/docmeta/tables.json`

## Сайти та контент

### site_settings

Налаштування сайту, які можна змінити на сторінці «Налаштування» в панелі адміністратора. Зберігаються як пари «ключ — значення» та перевизначають однойменні значення за замовчуванням із `config/`.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Ні | — | — |
| `v` | TEXT | Ні | — | — |

Індекси: первинний ключ `PRIMARY` (k)

### app_meta

Метаінформація сайту. Фіксує встановлену версію та статус оновлення; `php bin/nomen upgrade` за нею визначає, чи є міграції, які потрібно запустити.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `k` | VARCHAR(64) | Ні | — | — |
| `v` | TEXT | Ні | — | — |

Індекси: первинний ключ `PRIMARY` (k)

### activity_logs

Журнал активності. Входи, зміна пароля та дії адміністратора фіксуються тут; панель адміністратора показує їх за UNID, а плагіни записують через `ActivityLog::record`.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | BIGINT | Ні | — | автоінкрементний первинний ключ |
| `unid` | CHAR(26) | Ні | — | зовнішній номер (ULID із 26 символів; в інтерфейсі показується лише він) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | Ні | user | — |
| `actor_id` | INT | Так | NULL | — |
| `actor_username` | VARCHAR(64) | Так | NULL | — |
| `action` | VARCHAR(64) | Ні | — | — |
| `category` | VARCHAR(32) | Ні | — | — |
| `level` | VARCHAR(16) | Ні | blue | — |
| `target_type` | VARCHAR(32) | Так | NULL | — |
| `target_id` | VARCHAR(64) | Так | NULL | — |
| `target_name` | VARCHAR(255) | Так | NULL | — |
| `summary` | VARCHAR(255) | Так | NULL | — |
| `changes` | MEDIUMTEXT | Так | — | — |
| `ip_address` | VARCHAR(45) | Так | NULL | IP клієнта |
| `user_agent` | VARCHAR(500) | Так | NULL | UA клієнта |
| `device_name` | VARCHAR(100) | Так | NULL | — |
| `created_at` | DATETIME | Ні | CURRENT_TIMESTAMP | час створення |

Індекси: унікальний `uk_unid` (unid); первинний ключ `PRIMARY` (id); звичайний `idx_actor` (actor_type, actor_id, created_at); звичайний `idx_action` (action, created_at); звичайний `idx_category` (category, created_at); звичайний `idx_level` (level, created_at); звичайний `idx_created` (created_at)

### notifications

Внутрішні сповіщення. `notification.created` спрацьовує лише після запису рядка в базу; надсилання листа визначається перемикачами категорій користувача.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | BIGINT | Ні | — | автоінкрементний первинний ключ |
| `user_id` | INT | Ні | — | обліковий запис-власник (`users.id`) |
| `category` | VARCHAR(20) | Ні | — | — |
| `title` | VARCHAR(190) | Ні | — | — |
| `body` | TEXT | Ні | — | — |
| `link` | VARCHAR(500) | Так | NULL | — |
| `link_text` | VARCHAR(50) | Так | NULL | — |
| `dedupe_key` | VARCHAR(64) | Так | NULL | — |
| `email_sent_at` | DATETIME | Так | NULL | час |
| `read_at` | DATETIME | Так | NULL | час |
| `created_at` | DATETIME | Ні | CURRENT_TIMESTAMP | час створення |

Індекси: первинний ключ `PRIMARY` (id); унікальний `uk_user_dedupe` (user_id, dedupe_key); звичайний `idx_user_read` (user_id, read_at)

### user_notification_settings

Перемикачі категорій сповіщень. Немає запису — отже, усе працює за замовчуванням; рядок зберігається лише для тієї категорії, яку користувач змінив.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `user_id` | INT | Ні | — | обліковий запис-власник (`users.id`) |
| `notify_system_important` | TINYINT | Ні | 1 | — |
| `notify_system_general` | TINYINT | Ні | 0 | — |
| `notify_system_interact` | TINYINT | Ні | 0 | — |
| `updated_at` | DATETIME | Ні | CURRENT_TIMESTAMP | час останньої зміни |

Індекси: первинний ключ `PRIMARY` (user_id)

### cache_items

Таблиця драйвера кешу в базі даних. Якщо Redis не налаштовано, кеш потрапляє сюди; для кожного ключа зберігаються час закінчення та серіалізоване значення.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `k` | VARCHAR(191) | Ні | — | — |
| `v` | MEDIUMTEXT | Ні | — | — |
| `expires_at` | INT | Ні | — | час |

Індекси: первинний ключ `PRIMARY` (k); звичайний `idx_expires_at` (expires_at)

### scheduled_tasks

Статус виконання запланованих завдань. По одному рядку на завдання; зберігаються інтервал, час наступного запуску, блокування зайнятості та останній результат. Усі колонки часу — Unix-мітки часу.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `name` | VARCHAR(64) | Ні | — | id завдання; ядро використовує `core.tick`, плагіни — `slug.name` |
| `interval_seconds` | INT | Ні | 300 | інтервал, оголошений завданням, лише для показу в панелі адміністратора; справжній строк визначається за `next_run_at` |
| `next_run_at` | BIGINT | Ні | 0 | наступний строк; 0 означає, що виконається під час наступного heartbeat |
| `running_until` | BIGINT | Ні | 0 | час закінчення блокування зайнятості; 0 означає, що воно вільне |
| `last_run_at` | BIGINT | Ні | 0 | час початку останнього виконання |
| `last_finished_at` | BIGINT | Ні | 0 | час завершення останнього виконання |
| `last_status` | VARCHAR(16) | Ні | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | Ні | '' | повідомлення про помилку останнього збою; очищується у разі успіху |
| `failures` | INT | Ні | 0 | кількість збоїв поспіль; обнуляється після одного успіху |

Індекси: первинний ключ `PRIMARY` (name)

### scheduled_queue

Черга одноразових завдань. `Schedule::soon()` записує сюди id завдання, payload і строк; виконання — під час наступного heartbeat. Callback'и реєструються в `schedule.handlers`; замикання не зберігаються.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | BIGINT | Ні | — | автоінкрементний первинний ключ |
| `task` | VARCHAR(64) | Ні | — | id завдання черги; відповідає callback'у, зареєстрованому в `schedule.handlers` |
| `payload` | MEDIUMTEXT | Ні | — | рядок JSON; дані, які отримує callback |
| `due_at` | BIGINT | Ні | 0 | строк, Unix-мітка часу |
| `created_at` | BIGINT | Ні | 0 | час постановки в чергу |
| `claimed_until` | BIGINT | Ні | 0 | час закінчення блокування виконання; 0 означає, що воно вільне |
| `status` | VARCHAR(16) | Ні | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | Ні | '' | повідомлення про помилку останнього збою |
| `finished_at` | BIGINT | Ні | 0 | час завершення; 0 означає, що ще не завершилось |

Індекси: первинний ключ `PRIMARY` (id); звичайний `idx_scheduled_queue_due` (status, due_at); звичайний `idx_scheduled_queue_task` (task)

### scheduled_runs

Що нещодавно виконував планувальник. Звичайні завдання та завдання з черги записуються по одному рядку кожне; `Schedule::recentRuns()` і `Schedule::running()` читають цю таблицю. Записи старші за 7 днів очищує heartbeat.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | BIGINT | Ні | — | автоінкрементний первинний ключ |
| `task` | VARCHAR(64) | Ні | — | id завдання |
| `kind` | VARCHAR(16) | Ні | task | `task` (звичайне завдання) / `queue` (одноразове завдання з черги) |
| `started_at` | BIGINT | Ні | 0 | час початку |
| `finished_at` | BIGINT | Ні | 0 | час завершення; 0 означає, що ще виконується |
| `status` | VARCHAR(16) | Ні | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | Ні | '' | повідомлення про помилку плюс тривалість; у разі успіху — лише тривалість |

Індекси: первинний ключ `PRIMARY` (id); звичайний `idx_scheduled_runs_started` (started_at); звичайний `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

Записи про виконання міграцій плагінів. `php bin/nomen plugins migrate` за таблицею та іменем файлу визначає, які вже були запущені.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | Ні | — | — |
| `filename` | VARCHAR(191) | Ні | — | — |
| `applied_at` | DATETIME | Ні | CURRENT_TIMESTAMP | час |

Індекси: первинний ключ `PRIMARY` (plugin, filename)
