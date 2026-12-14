# 資料表：第三方登入

> 本頁由 `code-scripts/docgen.php` 生成，改程式碼後重新生成即可；手動修改會被覆寫。
>
> 來源：`database/schema.sql` 和 `docs-internal/docmeta/tables.json`

## 第三方登入

### identity_providers

第三方登入的提供方設定。GitHub / Google / Microsoft / CaelLabID 是預設，也可以自己加入 OAuth2 提供方。

| 欄位 | 型別 | 可空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `slug` | VARCHAR(32) | 否 | — | — |
| `name` | VARCHAR(64) | 否 | — | — |
| `logo` | VARCHAR(255) | 否 | '' | — |
| `type` | VARCHAR(16) | 否 | oauth2 | — |
| `client_id` | VARCHAR(255) | 否 | '' | 所屬應用（`oauth_clients.client_id`） |
| `client_secret` | VARCHAR(255) | 否 | '' | — |
| `authorize_url` | VARCHAR(500) | 否 | '' | — |
| `token_url` | VARCHAR(500) | 否 | '' | — |
| `userinfo_url` | VARCHAR(500) | 否 | '' | — |
| `emails_url` | VARCHAR(500) | 否 | '' | — |
| `scopes` | VARCHAR(500) | 否 | '' | — |
| `subject_field` | VARCHAR(64) | 否 | sub | — |
| `email_field` | VARCHAR(64) | 否 | email | — |
| `name_field` | VARCHAR(64) | 否 | name | — |
| `avatar_field` | VARCHAR(64) | 否 | picture | — |
| `email_verified_field` | VARCHAR(64) | 否 | '' | — |
| `token_auth` | VARCHAR(8) | 否 | post | — |
| `extra_authorize_params` | VARCHAR(500) | 否 | '' | — |
| `enabled` | TINYINT(1) | 否 | 1 | — |
| `sort_order` | INT | 否 | 0 | — |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |
| `updated_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 最後修改時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `uk_identity_providers_slug`（slug）

### user_identities

使用者與第三方身分的綁定關係。一個帳號可以綁定多個提供方；已驗證信箱的才會自動合併到同信箱帳號。

| 欄位 | 型別 | 可空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | BIGINT | 否 | — | 自增主鍵 |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `provider_id` | INT | 否 | — | — |
| `subject` | VARCHAR(191) | 否 | — | — |
| `email` | VARCHAR(255) | 是 | NULL | — |
| `display_name` | VARCHAR(191) | 是 | NULL | — |
| `avatar_url` | VARCHAR(500) | 是 | NULL | — |
| `raw` | MEDIUMTEXT | 是 | — | — |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |
| `updated_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 最後修改時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `uk_user_identities_provider_subject`（provider_id, subject）；唯一 `uk_user_identities_user_provider`（user_id, provider_id）；普通 `idx_user_identities_user`（user_id）
