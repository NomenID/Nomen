# Таблиця даних: вхід через треті сторони

> Цю сторінку генерує `code-scripts/docgen.php` — після зміни коду просто згенеруйте її заново; ручні правки буде перезаписано.
>
> Джерело: `database/schema.sql` і `docs-internal/docmeta/tables.json`

## Вхід через треті сторони

### identity_providers

Конфігурація постачальників входу через треті сторони. GitHub / Google / Microsoft / CaelLabID передбачені за замовчуванням, також можна додати власного постачальника OAuth2.

| Поле | Тип | Null | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | ні | — | Автоінкрементний первинний ключ |
| `slug` | VARCHAR(32) | ні | — | — |
| `name` | VARCHAR(64) | ні | — | — |
| `logo` | VARCHAR(255) | ні | '' | — |
| `type` | VARCHAR(16) | ні | oauth2 | — |
| `client_id` | VARCHAR(255) | ні | '' | Застосунок, якому належить (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | ні | '' | — |
| `authorize_url` | VARCHAR(500) | ні | '' | — |
| `token_url` | VARCHAR(500) | ні | '' | — |
| `userinfo_url` | VARCHAR(500) | ні | '' | — |
| `emails_url` | VARCHAR(500) | ні | '' | — |
| `scopes` | VARCHAR(500) | ні | '' | — |
| `subject_field` | VARCHAR(64) | ні | sub | — |
| `email_field` | VARCHAR(64) | ні | email | — |
| `name_field` | VARCHAR(64) | ні | name | — |
| `avatar_field` | VARCHAR(64) | ні | picture | — |
| `email_verified_field` | VARCHAR(64) | ні | '' | — |
| `token_auth` | VARCHAR(8) | ні | post | — |
| `extra_authorize_params` | VARCHAR(500) | ні | '' | — |
| `enabled` | TINYINT(1) | ні | 1 | — |
| `sort_order` | INT | ні | 0 | — |
| `created_at` | DATETIME | ні | CURRENT_TIMESTAMP | Час створення |
| `updated_at` | DATETIME | ні | CURRENT_TIMESTAMP | Час останньої зміни |

Індекси: первинний ключ `PRIMARY` (id); унікальний `uk_identity_providers_slug` (slug)

### user_identities

Зв'язок користувача зі сторонньою ідентичністю. Один обліковий запис можна прив'язати до кількох постачальників; лише підтверджені адреси електронної пошти автоматично об'єднуються в обліковий запис із тією самою адресою.

| Поле | Тип | Null | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | BIGINT | ні | — | Автоінкрементний первинний ключ |
| `user_id` | INT | ні | — | Обліковий запис, якому належить (`users.id`) |
| `provider_id` | INT | ні | — | — |
| `subject` | VARCHAR(191) | ні | — | — |
| `email` | VARCHAR(255) | так | NULL | — |
| `display_name` | VARCHAR(191) | так | NULL | — |
| `avatar_url` | VARCHAR(500) | так | NULL | — |
| `raw` | MEDIUMTEXT | так | — | — |
| `created_at` | DATETIME | ні | CURRENT_TIMESTAMP | Час створення |
| `updated_at` | DATETIME | ні | CURRENT_TIMESTAMP | Час останньої зміни |

Індекси: первинний ключ `PRIMARY` (id); унікальний `uk_user_identities_provider_subject` (provider_id, subject); унікальний `uk_user_identities_user_provider` (user_id, provider_id); звичайний `idx_user_identities_user` (user_id)
