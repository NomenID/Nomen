# 資料表：OAuth 與開放平台

> 本頁由 `code-scripts/docgen.php` 產生，改程式碼後重新產生即可；手改會被覆蓋。
>
> 來源：`database/schema.sql` 和 `docs-internal/docmeta/tables.json`

## OAuth 與開放平台

### oauth_clients

OAuth 應用程式。`client_id` / `client_secret`、回呼白名單、允許的 scope 和所屬開發者都在這張表。

| 欄位 | 類型 | 可空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `client_id` | VARCHAR(64) | 否 | — | 公開的應用程式識別碼，出現在授權連結裡 |
| `client_secret` | VARCHAR(128) | 否 | — | 應用程式密鑰，只存雜湊；建立時給站長看一次 |
| `client_type` | VARCHAR(20) | 否 | confidential | — |
| `pkce_required` | TINYINT(1) | 否 | 0 | — |
| `name` | VARCHAR(128) | 否 | — | — |
| `icon` | VARCHAR(255) | 是 | NULL | — |
| `description` | TEXT | 是 | — | — |
| `homepage_url` | VARCHAR(512) | 是 | NULL | — |
| `logo_url` | VARCHAR(512) | 是 | NULL | — |
| `redirect_uris` | TEXT | 否 | — | 回呼位址白名單，多個用換行分隔，必須逐位元組一致 |
| `scopes` | VARCHAR(512) | 否 | openid profile email | — |
| `owner_id` | INT | 是 | NULL | — |
| `developer_id` | INT | 是 | NULL | 所屬開發者（`developers.id`） |
| `created_by_bot_key` | CHAR(26) | 是 | NULL | 由哪把 BotKey 建立（存 `bot_keys.key_uid`）；「由此 BotKey 建立的內容」按它認領 |
| `status` | TINYINT(1) | 否 | 1 | 狀態標記 |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |
| `updated_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 最後修改時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `client_id`（client_id）；普通 `idx_client_id`（client_id）；普通 `owner_id`（owner_id）；普通 `idx_developer_id`（developer_id）

### oauth_authorization_codes

一次性的授權碼。有效期限 10 分鐘，換 token 時立刻作廢，一個碼只能換一次。

| 欄位 | 類型 | 可空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `code` | VARCHAR(128) | 否 | — | — |
| `client_id` | VARCHAR(64) | 否 | — | 所屬應用（`oauth_clients.client_id`） |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `redirect_uri` | VARCHAR(512) | 否 | — | — |
| `scopes` | VARCHAR(512) | 否 | — | — |
| `code_challenge` | VARCHAR(256) | 是 | NULL | — |
| `code_challenge_method` | VARCHAR(10) | 是 | NULL | — |
| `nonce` | VARCHAR(255) | 是 | NULL | — |
| `expires_at` | DATETIME | 否 | — | 時間 |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `code`（code）；普通 `idx_code`（code）；普通 `idx_expires`（expires_at）；普通 `client_id`（client_id）；普通 `user_id`（user_id）

### oauth_access_tokens

已簽發的存取權杖。表裡只有雜湊，明文只在簽發那一次回傳給應用程式。

| 欄位 | 類型 | 可空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `token_hash` | VARCHAR(128) | 否 | — | — |
| `client_id` | VARCHAR(64) | 否 | — | 所屬應用（`oauth_clients.client_id`） |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `scopes` | VARCHAR(512) | 否 | — | — |
| `expires_at` | DATETIME | 否 | — | 時間 |
| `revoked` | TINYINT(1) | 否 | 0 | — |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `token_hash`（token_hash）；普通 `idx_token_hash`（token_hash）；普通 `idx_expires`（expires_at）；普通 `client_id`（client_id）；普通 `user_id`（user_id）

### oauth_refresh_tokens

重新整理權杖。同樣只存雜湊；重新整理一次舊的立刻失效，換發新的。

| 欄位 | 類型 | 可空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `token_hash` | VARCHAR(128) | 否 | — | — |
| `access_token_id` | INT | 否 | — | — |
| `client_id` | VARCHAR(64) | 否 | — | 所屬應用（`oauth_clients.client_id`） |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `scopes` | VARCHAR(512) | 否 | — | — |
| `expires_at` | DATETIME | 否 | — | 時間 |
| `revoked` | TINYINT(1) | 否 | 0 | — |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `token_hash`（token_hash）；普通 `idx_token_hash`（token_hash）；普通 `access_token_id`（access_token_id）；普通 `client_id`（client_id）；普通 `user_id`（user_id）

### developers

應用程式開發者檔案。開放平台裡一個開發者可以擁有多個應用程式，應用程式透過 `developer_id` 指回來。

| 欄位 | 類型 | 可空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `name` | VARCHAR(128) | 否 | — | — |
| `icon` | VARCHAR(255) | 是 | NULL | — |
| `api_token_hash` | VARCHAR(128) | 是 | NULL | — |
| `status` | TINYINT(1) | 否 | 1 | 狀態標記 |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |
| `updated_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 最後修改時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `uk_user`（user_id）

### user_authorizations

使用者對應用程式的授權紀錄。用來判斷「已授權過就不用再確認」，以及讓使用者在設定頁撤銷。

| 欄位 | 類型 | 可空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `client_id` | VARCHAR(64) | 否 | — | 所屬應用（`oauth_clients.client_id`） |
| `scopes` | VARCHAR(512) | 否 | — | — |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |
| `updated_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 最後修改時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `uk_user_client`（user_id, client_id）；普通 `client_id`（client_id）

### user_app_subjects

應用程式級 sub 的對應。OIDC 的 `sub` 按應用程式產生，同一個人在不同應用程式拿到不同的值。

| 欄位 | 類型 | 可空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `client_id` | VARCHAR(64) | 否 | — | 所屬應用（`oauth_clients.client_id`） |
| `subject_id` | VARCHAR(64) | 否 | — | 該應用程式看到的使用者編號，全域唯一、不隨帳號改名變化 |
| `created_at` | TIMESTAMP | 是 | CURRENT_TIMESTAMP | 建立時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `uq_user_client`（user_id, client_id）；唯一 `uq_subject`（subject_id）；普通 `client_id`（client_id）
