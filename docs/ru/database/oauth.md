# Таблицы данных: OAuth и открытая платформа

> Эта страница генерируется с помощью `code-scripts/docgen.php`; после изменения кода достаточно перегенерировать её — ручные правки будут перезаписаны.
>
> Источник: `database/schema.sql` и `docs-internal/docmeta/tables.json`

## OAuth и открытая платформа

### oauth_clients

OAuth-приложения. `client_id` / `client_secret`, белый список callback, разрешённые scope и ответственный разработчик — всё в этой таблице.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | автоинкрементный первичный ключ |
| `client_id` | VARCHAR(64) | Нет | — | Публичный идентификатор приложения, фигурирует в ссылках авторизации |
| `client_secret` | VARCHAR(128) | Нет | — | Секрет приложения; хранится только хэш; показывается администратору сайта один раз при создании |
| `client_type` | VARCHAR(20) | Нет | confidential | — |
| `pkce_required` | TINYINT(1) | Нет | 0 | — |
| `name` | VARCHAR(128) | Нет | — | — |
| `icon` | VARCHAR(255) | Да | NULL | — |
| `description` | TEXT | Да | — | — |
| `homepage_url` | VARCHAR(512) | Да | NULL | — |
| `logo_url` | VARCHAR(512) | Да | NULL | — |
| `redirect_uris` | TEXT | Нет | — | Белый список адресов callback; несколько адресов разделяются переносами строк; должно совпадать байт-в-байт |
| `scopes` | VARCHAR(512) | Нет | openid profile email | — |
| `owner_id` | INT | Да | NULL | — |
| `developer_id` | INT | Да | NULL | Ответственный разработчик (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | Да | NULL | Каким BotKey создано (хранится `bot_keys.key_uid`); «содержимое, созданное этим BotKey», приписывается ему |
| `status` | TINYINT(1) | Нет | 1 | метка статуса |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | время создания |
| `updated_at` | DATETIME | Нет | CURRENT_TIMESTAMP | время последнего изменения |

Индексы: первичный ключ `PRIMARY`（id）；уникальный `client_id`（client_id）；обычный `idx_client_id`（client_id）；обычный `owner_id`（owner_id）；обычный `idx_developer_id`（developer_id）

### oauth_authorization_codes

Одноразовые коды авторизации. Действительны 10 минут; при обмене на token немедленно аннулируются, каждый код можно использовать только один раз.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | автоинкрементный первичный ключ |
| `code` | VARCHAR(128) | Нет | — | — |
| `client_id` | VARCHAR(64) | Нет | — | Приложение, которому принадлежит (`oauth_clients.client_id`) |
| `user_id` | INT | Нет | — | Учётная запись, которой принадлежит (`users.id`) |
| `redirect_uri` | VARCHAR(512) | Нет | — | — |
| `scopes` | VARCHAR(512) | Нет | — | — |
| `code_challenge` | VARCHAR(256) | Да | NULL | — |
| `code_challenge_method` | VARCHAR(10) | Да | NULL | — |
| `nonce` | VARCHAR(255) | Да | NULL | — |
| `expires_at` | DATETIME | Нет | — | время |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | время создания |

Индексы: первичный ключ `PRIMARY`（id）；уникальный `code`（code）；обычный `idx_code`（code）；обычный `idx_expires`（expires_at）；обычный `client_id`（client_id）；обычный `user_id`（user_id）

### oauth_access_tokens

Выданные токены доступа. В таблице только хэши; открытый текст возвращается приложению лишь один раз — при выдаче.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | автоинкрементный первичный ключ |
| `token_hash` | VARCHAR(128) | Нет | — | — |
| `client_id` | VARCHAR(64) | Нет | — | Приложение, которому принадлежит (`oauth_clients.client_id`) |
| `user_id` | INT | Нет | — | Учётная запись, которой принадлежит (`users.id`) |
| `scopes` | VARCHAR(512) | Нет | — | — |
| `expires_at` | DATETIME | Нет | — | время |
| `revoked` | TINYINT(1) | Нет | 0 | — |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | время создания |

Индексы: первичный ключ `PRIMARY`（id）；уникальный `token_hash`（token_hash）；обычный `idx_token_hash`（token_hash）；обычный `idx_expires`（expires_at）；обычный `client_id`（client_id）；обычный `user_id`（user_id）

### oauth_refresh_tokens

Токены обновления. Тоже хранятся только хэши; при каждом обновлении старый немедленно становится недействительным и выдаётся новый.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | автоинкрементный первичный ключ |
| `token_hash` | VARCHAR(128) | Нет | — | — |
| `access_token_id` | INT | Нет | — | — |
| `client_id` | VARCHAR(64) | Нет | — | Приложение, которому принадлежит (`oauth_clients.client_id`) |
| `user_id` | INT | Нет | — | Учётная запись, которой принадлежит (`users.id`) |
| `scopes` | VARCHAR(512) | Нет | — | — |
| `expires_at` | DATETIME | Нет | — | время |
| `revoked` | TINYINT(1) | Нет | 0 | — |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | время создания |

Индексы: первичный ключ `PRIMARY`（id）；уникальный `token_hash`（token_hash）；обычный `idx_token_hash`（token_hash）；обычный `access_token_id`（access_token_id）；обычный `client_id`（client_id）；обычный `user_id`（user_id）

### developers

Профили разработчиков приложений. На открытой платформе один разработчик может владеть несколькими приложениями; приложение ссылается обратно через `developer_id`.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | автоинкрементный первичный ключ |
| `user_id` | INT | Нет | — | Учётная запись, которой принадлежит (`users.id`) |
| `name` | VARCHAR(128) | Нет | — | — |
| `icon` | VARCHAR(255) | Да | NULL | — |
| `api_token_hash` | VARCHAR(128) | Да | NULL | — |
| `status` | TINYINT(1) | Нет | 1 | метка статуса |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | время создания |
| `updated_at` | DATETIME | Нет | CURRENT_TIMESTAMP | время последнего изменения |

Индексы: первичный ключ `PRIMARY`（id）；уникальный `uk_user`（user_id）

### user_authorizations

Записи об авторизациях, которые пользователь предоставил приложениям. По ним определяется «уже авторизовано — подтверждать снова не нужно», а также пользователь может отозвать их на странице настроек.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | автоинкрементный первичный ключ |
| `user_id` | INT | Нет | — | Учётная запись, которой принадлежит (`users.id`) |
| `client_id` | VARCHAR(64) | Нет | — | Приложение, которому принадлежит (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | Нет | — | — |
| `created_at` | DATETIME | Нет | CURRENT_TIMESTAMP | время создания |
| `updated_at` | DATETIME | Нет | CURRENT_TIMESTAMP | время последнего изменения |

Индексы: первичный ключ `PRIMARY`（id）；уникальный `uk_user_client`（user_id, client_id）；обычный `client_id`（client_id）

### user_app_subjects

Сопоставление sub уровня приложения. `sub` в OIDC генерируется по приложению: один и тот же человек получает разные значения в разных приложениях.

| Поле | Тип | Может быть NULL | По умолчанию | Описание |
|---|---|---|---|---|
| `id` | INT | Нет | — | автоинкрементный первичный ключ |
| `user_id` | INT | Нет | — | Учётная запись, которой принадлежит (`users.id`) |
| `client_id` | VARCHAR(64) | Нет | — | Приложение, которому принадлежит (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | Нет | — | Идентификатор пользователя, как его видит приложение; глобально уникален, не меняется при переименовании учётной записи |
| `created_at` | TIMESTAMP | Да | CURRENT_TIMESTAMP | время создания |

Индексы: первичный ключ `PRIMARY`（id）；уникальный `uq_user_client`（user_id, client_id）；уникальный `uq_subject`（subject_id）；обычный `client_id`（client_id）
