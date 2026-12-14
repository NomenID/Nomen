# Таблица данных: вход через сторонние сервисы

> Эта страница генерируется с помощью `code-scripts/docgen.php`; повторно сгенерируйте её после изменения кода; ручные правки будут перезаписаны.
>
> Источник: `database/schema.sql` и `docs-internal/docmeta/tables.json`

## Вход через сторонние сервисы

### identity_providers

Конфигурация провайдеров входа через сторонние сервисы. GitHub / Google / Microsoft / CaelLabID — предустановленные; также можно добавить собственного провайдера OAuth2.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | Автоинкрементный первичный ключ |
| `slug` | VARCHAR(32) | Нет | — | — |
| `name` | VARCHAR(64) | Нет | — | — |
| `logo` | VARCHAR(255) | Нет | '' | — |
| `type` | VARCHAR(16) | Нет | oauth2 | — |
| `client_id` | VARCHAR(255) | Нет | '' | Приложение, которому принадлежит (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | Нет | '' | — |
| `authorize_url` | VARCHAR(500) | Нет | '' | — |
| `token_url` | VARCHAR(500) | Нет | '' | — |
| `userinfo_url` | VARCHAR(500) | Нет | '' | — |
| `emails_url` | VARCHAR(500) | Нет | '' | — |
| `scopes` | VARCHAR(500) | Нет | '' | — |
| `subject_field` | VARCHAR(64) | Нет | sub | — |
| `email_field` | VARCHAR(64) | Нет | email | — |
| `name_field` | VARCHAR(64) | Нет | name | — |
| `avatar_field` | VARCHAR(64) | Нет | picture | — |
| `email_verified_field` | VARCHAR(64) | Нет | '' | — |
| `token_auth` | VARCHAR(8) | Нет | post | — |
| `extra_authorize_params` | VARCHAR(500) | Нет | '' | — |
| `enabled` | TINYINT(1) | Нет | 1 | — |
| `sort_order` | INT | Нет | 0 | — |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | Время создания |
| `updated_at` | DATETIME | Нет | CURRENT_TIMESTAMP | Время последнего изменения |

Индексы: первичный ключ `PRIMARY` (id); уникальный `uk_identity_providers_slug` (slug)

### user_identities

Связь между пользователем и сторонней учётной записью. Один аккаунт может быть привязан к нескольким провайдерам; только записи с подтверждённым email автоматически объединяются с аккаунтом того же email.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | BIGINT | Нет | — | Автоинкрементный первичный ключ |
| `user_id` | INT | Нет | — | Аккаунт, которому принадлежит (`users.id`) |
| `provider_id` | INT | Нет | — | — |
| `subject` | VARCHAR(191) | Нет | — | — |
| `email` | VARCHAR(255) | Да | NULL | — |
| `display_name` | VARCHAR(191) | Да | NULL | — |
| `avatar_url` | VARCHAR(500) | Да | NULL | — |
| `raw` | MEDIUMTEXT | Да | — | — |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | Время создания |
| `updated_at` | DATETIME | Нет | CURRENT_TIMESTAMP | Время последнего изменения |

Индексы: первичный ключ `PRIMARY` (id); уникальный `uk_user_identities_provider_subject` (provider_id, subject); уникальный `uk_user_identities_user_provider` (user_id, provider_id); обычный `idx_user_identities_user` (user_id)
