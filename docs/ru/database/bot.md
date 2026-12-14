# Таблица данных: ключи Bot

> Эта страница создаётся `code-scripts/docgen.php`; после изменения кода просто сгенерируйте её заново. Ручные правки будут перезаписаны.
>
> Источник: `database/schema.sql` и `docs-internal/docmeta/tables.json`

## Ключи Bot

### bot_keys

Основная таблица BotKey. Хранит только SHA-256-хэш исходного ключа; платформа, scope, список разрешённых ресурсов и срок действия — всё здесь. Один ключ может одновременно охватывать несколько платформ.

| Поле | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | Автоинкрементный первичный ключ |
| `key_uid` | CHAR(26) | Нет | — | Внешний идентификатор (26-значный ULID), используется в URL и журналах; хэш не раскрывается |
| `token_hash` | VARCHAR(128) | Нет | — | SHA-256-хэш исходного ключа; открытый текст возвращается только один раз, при создании |
| `token_prefix` | VARCHAR(16) | Нет | — | Префикс ключа, по которому на странице определяют, какой это ключ; в проверке не участвует |
| `user_id` | INT | Нет | — | Аккаунт владельца (`users.id`) |
| `name` | VARCHAR(80) | Нет | — | — |
| `audience` | VARCHAR(32) | Нет | — | Основная платформа (первая, если их несколько); полный список — ключи scopes |
| `scopes` | TEXT | Нет | — | JSON-отображение платформа → список scope, например `{"local":["site.apps.read","own"]}`; старые данные — массив scope, при чтении пересчитывается по audience |
| `resources` | TEXT | Да | NULL | Список разрешённых ресурсов, сгруппированный по платформам (JSON, например `{"space":{"sites":["my-site"]}}`); старые данные — `{"sites":[...]}` |
| `full_access` | TINYINT(1) | Нет | 0 | — |
| `created_by_client_id` | VARCHAR(64) | Да | NULL | Какое OAuth-приложение его выдало; если не пусто, этот ключ может оставаться только на той платформе |
| `expires_at` | DATETIME | Нет | — | Время |
| `last_used_at` | DATETIME | Да | NULL | Время |
| `last_ip` | VARCHAR(45) | Да | NULL | — |
| `revoked_at` | DATETIME | Да | NULL | Время |
| `revoked_reason` | VARCHAR(16) | Да | NULL | `manual` = отозван вручную, `expired` = отозван автоматически по истечении срока |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | Время создания |
| `updated_at` | DATETIME | Нет | CURRENT_TIMESTAMP | Время последнего изменения |

Индексы: первичный `PRIMARY` (id); уникальный `uk_bot_keys_uid` (key_uid); уникальный `uk_bot_keys_hash` (token_hash); обычный `idx_bot_keys_user` (user_id); обычный `idx_bot_keys_expires` (expires_at)

### bot_approvals

События одобрения BotKey на этом сайте. Payload и хэш фиксируются при создании; после одобрения выполняется именно эта версия.

| Поле | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | Автоинкрементный первичный ключ |
| `approval_uid` | CHAR(26) | Нет | — | — |
| `key_id` | INT | Нет | — | — |
| `key_uid` | CHAR(26) | Нет | — | — |
| `user_id` | INT | Нет | — | Аккаунт владельца (`users.id`) |
| `audience` | VARCHAR(32) | Нет | — | — |
| `scope` | VARCHAR(96) | Нет | — | — |
| `action` | VARCHAR(64) | Нет | — | — |
| `summary` | TEXT | Нет | — | — |
| `payload` | TEXT | Нет | — | — |
| `payload_hash` | CHAR(64) | Нет | — | SHA-256 действия + содержимого ввода; и одобрение, и выполнение опираются на него |
| `status` | VARCHAR(16) | Нет | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | Да | NULL | — |
| `user_agent` | VARCHAR(255) | Да | NULL | UA клиента |
| `expires_at` | DATETIME | Нет | — | Время |
| `decided_at` | DATETIME | Да | NULL | Время |
| `decided_ip` | VARCHAR(45) | Да | NULL | — |
| `executed_at` | DATETIME | Да | NULL | Время |
| `result` | MEDIUMTEXT | Да | NULL | — |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | Время создания |

Индексы: первичный `PRIMARY` (id); уникальный `uk_bot_approvals_uid` (approval_uid); обычный `idx_bot_approvals_key` (key_id); обычный `idx_bot_approvals_user_status` (user_id, status); обычный `idx_bot_approvals_hash` (payload_hash); обычный `idx_bot_approvals_expires` (expires_at)

### bot_events

Лёгкий журнал событий BotKey. Фиксирует вызовы ключей, одобрения, результаты выполнения и исходный IP; исходный ключ в базу не попадает.

| Поле | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | BIGINT | Нет | — | Автоинкрементный первичный ключ |
| `key_id` | INT | Да | NULL | — |
| `key_uid` | CHAR(26) | Да | NULL | — |
| `user_id` | INT | Да | NULL | Аккаунт владельца (`users.id`) |
| `audience` | VARCHAR(32) | Нет | '' | — |
| `scope` | VARCHAR(96) | Нет | '' | — |
| `action` | VARCHAR(64) | Нет | '' | — |
| `status` | VARCHAR(16) | Нет | '' | Маркер статуса |
| `detail` | TEXT | Да | NULL | — |
| `ip` | VARCHAR(45) | Да | NULL | — |
| `user_agent` | VARCHAR(255) | Да | NULL | UA клиента |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | Время создания |

Индексы: первичный `PRIMARY` (id); обычный `idx_bot_events_user` (user_id); обычный `idx_bot_events_key` (key_id); обычный `idx_bot_events_created` (created_at)
