# 資料表：Bot 金鑰

> 本頁由 `code-scripts/docgen.php` 產生，改程式碼後重新產生即可；手改會被覆蓋。
>
> 來源：`database/schema.sql` 和 `docs-internal/docmeta/tables.json`

## Bot 金鑰

### bot_keys

BotKey 主表。只存原始金鑰的 SHA-256 雜湊；平台、scope、資源白名單和過期時間都在這裡。一把金鑰可以同時覆蓋多個平台。

| 欄位 | 類型 | 可空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `key_uid` | CHAR(26) | 否 | — | 對外編號（26 位 ULID），位址和日誌裡用它，不暴露雜湊 |
| `token_hash` | VARCHAR(128) | 否 | — | 原始金鑰的 SHA-256 雜湊，明文只在建立時回傳一次 |
| `token_prefix` | VARCHAR(16) | 否 | — | 金鑰前綴，頁面上用來辨認是哪一把，不參與校驗 |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `name` | VARCHAR(80) | 否 | — | — |
| `audience` | VARCHAR(32) | 否 | — | 主平台（多平台時取第一個）；完整列表看 scopes 的鍵 |
| `scopes` | TEXT | 否 | — | 平台 → scope 列表的 JSON 對應，例如 `{"local":["site.apps.read","own"]}`；舊資料是一個 scope 陣列，讀取時按 audience 折算 |
| `resources` | TEXT | 是 | NULL | 按平台分組的資源白名單（JSON，例如 `{"space":{"sites":["my-site"]}}`）；舊資料是 `{"sites":[...]}` |
| `full_access` | TINYINT(1) | 否 | 0 | — |
| `created_by_client_id` | VARCHAR(64) | 是 | NULL | 由哪個 OAuth 應用程式簽發；非空時這把金鑰只能留在那個平台 |
| `expires_at` | DATETIME | 否 | — | 時間 |
| `last_used_at` | DATETIME | 是 | NULL | 時間 |
| `last_ip` | VARCHAR(45) | 是 | NULL | — |
| `revoked_at` | DATETIME | 是 | NULL | 時間 |
| `revoked_reason` | VARCHAR(16) | 是 | NULL | `manual` = 人工撤銷，`expired` = 到期自動撤銷 |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |
| `updated_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 最後修改時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `uk_bot_keys_uid`（key_uid）；唯一 `uk_bot_keys_hash`（token_hash）；一般 `idx_bot_keys_user`（user_id）；一般 `idx_bot_keys_expires`（expires_at）

### bot_approvals

本站 BotKey 的審批事件。payload 和雜湊在建立時固定，核准後執行的就是這一份。

| 欄位 | 類型 | 可空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `approval_uid` | CHAR(26) | 否 | — | — |
| `key_id` | INT | 否 | — | — |
| `key_uid` | CHAR(26) | 否 | — | — |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `audience` | VARCHAR(32) | 否 | — | — |
| `scope` | VARCHAR(96) | 否 | — | — |
| `action` | VARCHAR(64) | 否 | — | — |
| `summary` | TEXT | 否 | — | — |
| `payload` | TEXT | 否 | — | — |
| `payload_hash` | CHAR(64) | 否 | — | 動作 + 輸入內容的 SHA-256，核准和執行都以它為準 |
| `status` | VARCHAR(16) | 否 | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | 是 | NULL | — |
| `user_agent` | VARCHAR(255) | 是 | NULL | 用戶端 UA |
| `expires_at` | DATETIME | 否 | — | 時間 |
| `decided_at` | DATETIME | 是 | NULL | 時間 |
| `decided_ip` | VARCHAR(45) | 是 | NULL | — |
| `executed_at` | DATETIME | 是 | NULL | 時間 |
| `result` | MEDIUMTEXT | 是 | NULL | — |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `uk_bot_approvals_uid`（approval_uid）；一般 `idx_bot_approvals_key`（key_id）；一般 `idx_bot_approvals_user_status`（user_id, status）；一般 `idx_bot_approvals_hash`（payload_hash）；一般 `idx_bot_approvals_expires`（expires_at）

### bot_events

BotKey 的輕量事件日誌。記錄金鑰呼叫、審批、執行結果和來源 IP；原始金鑰不入庫。

| 欄位 | 類型 | 可空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | BIGINT | 否 | — | 自增主鍵 |
| `key_id` | INT | 是 | NULL | — |
| `key_uid` | CHAR(26) | 是 | NULL | — |
| `user_id` | INT | 是 | NULL | 所屬帳號（`users.id`） |
| `audience` | VARCHAR(32) | 否 | '' | — |
| `scope` | VARCHAR(96) | 否 | '' | — |
| `action` | VARCHAR(64) | 否 | '' | — |
| `status` | VARCHAR(16) | 否 | '' | 狀態標記 |
| `detail` | TEXT | 是 | NULL | — |
| `ip` | VARCHAR(45) | 是 | NULL | — |
| `user_agent` | VARCHAR(255) | 是 | NULL | 用戶端 UA |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |

索引：主鍵 `PRIMARY`（id）；一般 `idx_bot_events_user`（user_id）；一般 `idx_bot_events_key`（key_id）；一般 `idx_bot_events_created`（created_at）

