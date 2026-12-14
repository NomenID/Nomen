# Таблицы данных: восстановление аккаунта и семьи

> Эта страница генерируется `code-scripts/docgen.php`; после изменения кода просто сгенерируйте её заново — ручные правки будут перезаписаны.
>
> Источник: `database/schema.sql` и `docs-internal/docmeta/tables.json`

## Восстановление аккаунта и семьи

### account_recovery_requests

Заявки на восстановление аккаунта. Здесь хранятся заполненные пользователем данные, загруженные подтверждающие материалы, заключение администратора и одноразовый токен восстановления.

| Поле | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | нет | — | автоинкрементный первичный ключ |
| `unid` | CHAR(26) | нет | — | внешний идентификатор (26-значный ULID, в интерфейсе показывается только он) |
| `user_id` | INT | нет | — | аккаунт, которому принадлежит (`users.id`) |
| `username` | VARCHAR(64) | нет | — | — |
| `account_email` | VARCHAR(255) | да | NULL | — |
| `birth_date_input` | DATE | да | NULL | — |
| `gender_input` | VARCHAR(32) | да | NULL | — |
| `birth_date_match` | TINYINT(1) | да | NULL | — |
| `gender_match` | TINYINT(1) | да | NULL | — |
| `description` | TEXT | да | — | — |
| `contact_email` | VARCHAR(255) | нет | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | нет | pending | метка статуса |
| `admin_note` | TEXT | да | — | — |
| `skip_extra_methods` | TINYINT(1) | нет | 0 | — |
| `reviewed_by` | INT | да | NULL | — |
| `reviewed_at` | DATETIME | да | NULL | время |
| `recovery_token_hash` | CHAR(128) | да | NULL | — |
| `recovery_token_expires_at` | DATETIME | да | NULL | время |
| `recovery_token_used_at` | DATETIME | да | NULL | время |
| `completed_at` | DATETIME | да | NULL | время |
| `admin_email_notify_at` | DATETIME | да | NULL | время |
| `ip_address` | VARCHAR(45) | да | NULL | IP клиента |
| `user_agent` | VARCHAR(500) | да | NULL | UA клиента |
| `created_at` | DATETIME | нет | CURRENT_TIMESTAMP | время создания |

Индексы: уникальный `uk_unid` (unid); первичный ключ `PRIMARY` (id); обычный `idx_user` (user_id); обычный `idx_status_created` (status, created_at); обычный `idx_token` (recovery_token_hash)

### family_groups

Семейные группы. Используются только после включения необязательной функции `guardians`; аккаунт несовершеннолетнего принадлежит одной семейной группе.

| Поле | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | нет | — | автоинкрементный первичный ключ |
| `unid` | CHAR(26) | нет | — | внешний идентификатор (26-значный ULID, в интерфейсе показывается только он) |
| `status` | VARCHAR(16) | нет | unclaimed | метка статуса |
| `created_at` | DATETIME | нет | CURRENT_TIMESTAMP | время создания |
| `claimed_at` | DATETIME | да | NULL | время |
| `updated_at` | DATETIME | нет | CURRENT_TIMESTAMP | время последнего изменения |

Индексы: уникальный `uk_unid` (unid); первичный ключ `PRIMARY` (id)

### family_members

Члены семьи и отношения опеки. Фиксируется, кто чей опекун, принято ли приглашение и расторгнута ли связь.

| Поле | Тип | Допускает NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | нет | — | автоинкрементный первичный ключ |
| `group_id` | INT | нет | — | — |
| `kind` | VARCHAR(8) | нет | — | — |
| `user_id` | INT | да | NULL | аккаунт, которому принадлежит (`users.id`) |
| `email` | VARCHAR(255) | да | NULL | — |
| `relationship` | VARCHAR(16) | да | NULL | — |
| `status` | VARCHAR(16) | нет | — | метка статуса |
| `consent_at` | DATETIME | да | NULL | время |
| `release_requested_at` | DATETIME | да | NULL | время |
| `independent_at` | DATETIME | да | NULL | время |
| `independent_reason` | VARCHAR(16) | да | NULL | — |
| `left_at` | DATETIME | да | NULL | время |
| `created_at` | DATETIME | нет | CURRENT_TIMESTAMP | время создания |
| `updated_at` | DATETIME | нет | CURRENT_TIMESTAMP | время последнего изменения |

Индексы: первичный ключ `PRIMARY` (id); обычный `idx_group` (group_id); обычный `idx_user_kind` (user_id, kind); обычный `idx_guardian_email` (email)
