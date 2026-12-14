# Таблиця даних: ключі Bot

> Цю сторінку генерує `code-scripts/docgen.php`; після зміни коду просто згенеруйте її заново. Ручні правки буде перезаписано.
>
> Джерело: `database/schema.sql` і `docs-internal/docmeta/tables.json`

## Ключі Bot

### bot_keys

Основна таблиця BotKey. Зберігає лише SHA-256-хеш оригінального ключа; платформа, scope, список дозволених ресурсів і час закінчення — усе тут. Один ключ може одночасно охоплювати кілька платформ.

| Поле | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | Автоінкрементний первинний ключ |
| `key_uid` | CHAR(26) | Ні | — | Зовнішній ідентифікатор (26-символьний ULID), використовується в URL і журналах; хеш не розкривається |
| `token_hash` | VARCHAR(128) | Ні | — | SHA-256-хеш оригінального ключа; відкритий текст повертається лише один раз, під час створення |
| `token_prefix` | VARCHAR(16) | Ні | — | Префікс ключа, за яким на сторінці впізнають, який це ключ; у перевірці не бере участі |
| `user_id` | INT | Ні | — | Обліковий запис власника (`users.id`) |
| `name` | VARCHAR(80) | Ні | — | — |
| `audience` | VARCHAR(32) | Ні | — | Основна платформа (перша, якщо їх кілька); повний список — ключі scopes |
| `scopes` | TEXT | Ні | — | JSON-відображення платформа → список scope, напр. `{"local":["site.apps.read","own"]}`; старі дані — масив scope, під час читання перераховується за audience |
| `resources` | TEXT | Так | NULL | Список дозволених ресурсів, згрупований за платформами (JSON, напр. `{"space":{"sites":["my-site"]}}`); старі дані — `{"sites":[...]}` |
| `full_access` | TINYINT(1) | Ні | 0 | — |
| `created_by_client_id` | VARCHAR(64) | Так | NULL | Який застосунок OAuth його видав; якщо не порожнє, цей ключ може залишатися лише на тій платформі |
| `expires_at` | DATETIME | Ні | — | Час |
| `last_used_at` | DATETIME | Так | NULL | Час |
| `last_ip` | VARCHAR(45) | Так | NULL | — |
| `revoked_at` | DATETIME | Так | NULL | Час |
| `revoked_reason` | VARCHAR(16) | Так | NULL | `manual` = відкликано вручну, `expired` = автоматично відкликано після закінчення терміну |
| `created_at` | DATETIME | Ні | CURRENT_TIMESTAMP | Час створення |
| `updated_at` | DATETIME | Ні | CURRENT_TIMESTAMP | Час останньої зміни |

Індекси: первинний `PRIMARY` (id); унікальний `uk_bot_keys_uid` (key_uid); унікальний `uk_bot_keys_hash` (token_hash); звичайний `idx_bot_keys_user` (user_id); звичайний `idx_bot_keys_expires` (expires_at)

### bot_approvals

Події схвалення BotKey на цьому сайті. Payload і хеш фіксуються під час створення; після схвалення виконується саме ця версія.

| Поле | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | Автоінкрементний первинний ключ |
| `approval_uid` | CHAR(26) | Ні | — | — |
| `key_id` | INT | Ні | — | — |
| `key_uid` | CHAR(26) | Ні | — | — |
| `user_id` | INT | Ні | — | Обліковий запис власника (`users.id`) |
| `audience` | VARCHAR(32) | Ні | — | — |
| `scope` | VARCHAR(96) | Ні | — | — |
| `action` | VARCHAR(64) | Ні | — | — |
| `summary` | TEXT | Ні | — | — |
| `payload` | TEXT | Ні | — | — |
| `payload_hash` | CHAR(64) | Ні | — | SHA-256 дії + вхідного вмісту; і схвалення, і виконання спираються на нього |
| `status` | VARCHAR(16) | Ні | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | Так | NULL | — |
| `user_agent` | VARCHAR(255) | Так | NULL | UA клієнта |
| `expires_at` | DATETIME | Ні | — | Час |
| `decided_at` | DATETIME | Так | NULL | Час |
| `decided_ip` | VARCHAR(45) | Так | NULL | — |
| `executed_at` | DATETIME | Так | NULL | Час |
| `result` | MEDIUMTEXT | Так | NULL | — |
| `created_at` | DATETIME | Ні | CURRENT_TIMESTAMP | Час створення |

Індекси: первинний `PRIMARY` (id); унікальний `uk_bot_approvals_uid` (approval_uid); звичайний `idx_bot_approvals_key` (key_id); звичайний `idx_bot_approvals_user_status` (user_id, status); звичайний `idx_bot_approvals_hash` (payload_hash); звичайний `idx_bot_approvals_expires` (expires_at)

### bot_events

Легкий журнал подій BotKey. Фіксує виклики ключів, схвалення, результати виконання та вихідну IP-адресу; оригінальний ключ не зберігається.

| Поле | Тип | Допускає NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | BIGINT | Ні | — | Автоінкрементний первинний ключ |
| `key_id` | INT | Так | NULL | — |
| `key_uid` | CHAR(26) | Так | NULL | — |
| `user_id` | INT | Так | NULL | Обліковий запис власника (`users.id`) |
| `audience` | VARCHAR(32) | Ні | '' | — |
| `scope` | VARCHAR(96) | Ні | '' | — |
| `action` | VARCHAR(64) | Ні | '' | — |
| `status` | VARCHAR(16) | Ні | '' | Позначка статусу |
| `detail` | TEXT | Так | NULL | — |
| `ip` | VARCHAR(45) | Так | NULL | — |
| `user_agent` | VARCHAR(255) | Так | NULL | UA клієнта |
| `created_at` | DATETIME | Ні | CURRENT_TIMESTAMP | Час створення |

Індекси: первинний `PRIMARY` (id); звичайний `idx_bot_events_user` (user_id); звичайний `idx_bot_events_key` (key_id); звичайний `idx_bot_events_created` (created_at)
