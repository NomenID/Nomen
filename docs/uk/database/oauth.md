# Таблиці даних: OAuth і відкрита платформа

> Ця сторінка генерується `code-scripts/docgen.php`; після зміни коду достатньо згенерувати її знову — ручні зміни буде перезаписано.
>
> Джерело: `database/schema.sql` та `docs-internal/docmeta/tables.json`

## OAuth і відкрита платформа

### oauth_clients

OAuth-застосунки. `client_id` / `client_secret`, білий список callback, дозволені scope та відповідальний розробник — усе в цій таблиці.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | автоінкрементний первинний ключ |
| `client_id` | VARCHAR(64) | Ні | — | Публічний ідентифікатор застосунку, фігурує в посиланнях авторизації |
| `client_secret` | VARCHAR(128) | Ні | — | Секрет застосунку; зберігається лише хеш; показується адміністратору сайту один раз під час створення |
| `client_type` | VARCHAR(20) | Ні | confidential | — |
| `pkce_required` | TINYINT(1) | Ні | 0 | — |
| `name` | VARCHAR(128) | Ні | — | — |
| `icon` | VARCHAR(255) | Так | NULL | — |
| `description` | TEXT | Так | — | — |
| `homepage_url` | VARCHAR(512) | Так | NULL | — |
| `logo_url` | VARCHAR(512) | Так | NULL | — |
| `redirect_uris` | TEXT | Ні | — | Білий список адрес callback; кілька адрес розділяються символами нового рядка; має збігатися байт-у-байт |
| `scopes` | VARCHAR(512) | Ні | openid profile email | — |
| `owner_id` | INT | Так | NULL | — |
| `developer_id` | INT | Так | NULL | Відповідальний розробник (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | Так | NULL | Яким BotKey створено (зберігається `bot_keys.key_uid`); «вміст, створений цим BotKey», приписується йому |
| `status` | TINYINT(1) | Ні | 1 | позначка статусу |
| `created_at` | DATETIME | Ні | CURRENT_TIMESTAMP | час створення |
| `updated_at` | DATETIME | Ні | CURRENT_TIMESTAMP | час останньої зміни |

Індекси: первинний ключ `PRIMARY`（id）；унікальний `client_id`（client_id）；звичайний `idx_client_id`（client_id）；звичайний `owner_id`（owner_id）；звичайний `idx_developer_id`（developer_id）

### oauth_authorization_codes

Одноразові коди авторизації. Чинні 10 хвилин; під час обміну на token одразу анулюються, кожен код можна використати лише один раз.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | автоінкрементний первинний ключ |
| `code` | VARCHAR(128) | Ні | — | — |
| `client_id` | VARCHAR(64) | Ні | — | Застосунок, до якого належить (`oauth_clients.client_id`) |
| `user_id` | INT | Ні | — | Обліковий запис, до якого належить (`users.id`) |
| `redirect_uri` | VARCHAR(512) | Ні | — | — |
| `scopes` | VARCHAR(512) | Ні | — | — |
| `code_challenge` | VARCHAR(256) | Так | NULL | — |
| `code_challenge_method` | VARCHAR(10) | Так | NULL | — |
| `nonce` | VARCHAR(255) | Так | NULL | — |
| `expires_at` | DATETIME | Ні | — | час |
| `created_at` | DATETIME | Ні | CURRENT_TIMESTAMP | час створення |

Індекси: первинний ключ `PRIMARY`（id）；унікальний `code`（code）；звичайний `idx_code`（code）；звичайний `idx_expires`（expires_at）；звичайний `client_id`（client_id）；звичайний `user_id`（user_id）

### oauth_access_tokens

Видані токени доступу. У таблиці лише хеші; відкритий текст повертається застосунку лише один раз — під час видачі.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | автоінкрементний первинний ключ |
| `token_hash` | VARCHAR(128) | Ні | — | — |
| `client_id` | VARCHAR(64) | Ні | — | Застосунок, до якого належить (`oauth_clients.client_id`) |
| `user_id` | INT | Ні | — | Обліковий запис, до якого належить (`users.id`) |
| `scopes` | VARCHAR(512) | Ні | — | — |
| `expires_at` | DATETIME | Ні | — | час |
| `revoked` | TINYINT(1) | Ні | 0 | — |
| `created_at` | DATETIME | Ні | CURRENT_TIMESTAMP | час створення |

Індекси: первинний ключ `PRIMARY`（id）；унікальний `token_hash`（token_hash）；звичайний `idx_token_hash`（token_hash）；звичайний `idx_expires`（expires_at）；звичайний `client_id`（client_id）；звичайний `user_id`（user_id）

### oauth_refresh_tokens

Токени оновлення. Теж зберігаються лише хеші; після кожного оновлення старий одразу стає недійсним і видається новий.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | автоінкрементний первинний ключ |
| `token_hash` | VARCHAR(128) | Ні | — | — |
| `access_token_id` | INT | Ні | — | — |
| `client_id` | VARCHAR(64) | Ні | — | Застосунок, до якого належить (`oauth_clients.client_id`) |
| `user_id` | INT | Ні | — | Обліковий запис, до якого належить (`users.id`) |
| `scopes` | VARCHAR(512) | Ні | — | — |
| `expires_at` | DATETIME | Ні | — | час |
| `revoked` | TINYINT(1) | Ні | 0 | — |
| `created_at` | DATETIME | Ні | CURRENT_TIMESTAMP | час створення |

Індекси: первинний ключ `PRIMARY`（id）；унікальний `token_hash`（token_hash）；звичайний `idx_token_hash`（token_hash）；звичайний `access_token_id`（access_token_id）；звичайний `client_id`（client_id）；звичайний `user_id`（user_id）

### developers

Профілі розробників застосунків. На відкритій платформі один розробник може володіти кількома застосунками; застосунок посилається назад через `developer_id`.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | автоінкрементний первинний ключ |
| `user_id` | INT | Ні | — | Обліковий запис, до якого належить (`users.id`) |
| `name` | VARCHAR(128) | Ні | — | — |
| `icon` | VARCHAR(255) | Так | NULL | — |
| `api_token_hash` | VARCHAR(128) | Так | NULL | — |
| `status` | TINYINT(1) | Ні | 1 | позначка статусу |
| `created_at` | DATETIME | Ні | CURRENT_TIMESTAMP | час створення |
| `updated_at` | DATETIME | Ні | CURRENT_TIMESTAMP | час останньої зміни |

Індекси: первинний ключ `PRIMARY`（id）；унікальний `uk_user`（user_id）

### user_authorizations

Записи про авторизації, надані користувачем застосункам. За ними визначається «вже авторизовано — підтверджувати знову не потрібно», а також користувач може відкликати їх на сторінці налаштувань.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | автоінкрементний первинний ключ |
| `user_id` | INT | Ні | — | Обліковий запис, до якого належить (`users.id`) |
| `client_id` | VARCHAR(64) | Ні | — | Застосунок, до якого належить (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | Ні | — | — |
| `created_at` | DATETIME | Ні | CURRENT_TIMESTAMP | час створення |
| `updated_at` | DATETIME | Ні | CURRENT_TIMESTAMP | час останньої зміни |

Індекси: первинний ключ `PRIMARY`（id）；унікальний `uk_user_client`（user_id, client_id）；звичайний `client_id`（client_id）

### user_app_subjects

Зіставлення sub на рівні застосунку. `sub` в OIDC генерується за застосунком: одна й та сама людина отримує різні значення в різних застосунках.

| Поле | Тип | Може бути NULL | За замовчуванням | Опис |
|---|---|---|---|---|
| `id` | INT | Ні | — | автоінкрементний первинний ключ |
| `user_id` | INT | Ні | — | Обліковий запис, до якого належить (`users.id`) |
| `client_id` | VARCHAR(64) | Ні | — | Застосунок, до якого належить (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | Ні | — | Ідентифікатор користувача, який бачить застосунок; глобально унікальний, не змінюється при перейменуванні облікового запису |
| `created_at` | TIMESTAMP | Так | CURRENT_TIMESTAMP | час створення |

Індекси: первинний ключ `PRIMARY`（id）；унікальний `uq_user_client`（user_id, client_id）；унікальний `uq_subject`（subject_id）；звичайний `client_id`（client_id）
