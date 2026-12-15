# 資料表：帳號與身分

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`database/schema.sql` 與 `docs-internal/docmeta/tables.json`

## 帳號與身分

### users

帳號主表。一行一個帳號，密碼雜湊、狀態、角色、TOTP 開關都在這裡。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `unid` | CHAR(26) | 否 | — | 對外編號（26 位 ULID，介面上只顯示這個） |
| `oauth_id` | VARCHAR(100) | 是 | NULL | 早期第三方登入留下的外部 ID，之後接的走 `user_identities` |
| `username` | VARCHAR(32) | 否 | — | 登入名稱，唯一；介面上優先顯示 `display_name` |
| `email` | VARCHAR(255) | 是 | NULL | 主信箱（舊欄位，多信箱的實際資料在 `user_emails`） |
| `country` | CHAR(2) | 是 | NULL | 國家／地區代碼，開啟 `country` 選用功能才會收集 |
| `birth_date` | DATE | 是 | NULL | 出生日期，參與同意年齡判定 |
| `gender` | VARCHAR(30) | 是 | NULL | 性別，取值在 `config/genders.php` |
| `locale` | VARCHAR(16) | 是 | NULL | 帳號的語言偏好，優先於瀏覽器語言 |
| `skin` | VARCHAR(32) | 是 | NULL | 帳號選的外觀，未登入裝置用站台預設 |
| `timezone` | VARCHAR(64) | 是 | NULL | 個人時區（IANA 名稱）；留空跟隨 `config/time.php` 的站台時區 |
| `dashboard_order` | TEXT | 是 | — | — |
| `admin_columns` | TEXT | 是 | — | 後台使用者清單的欄位偏好（JSON 陣列）；只在後台讀取，不影響前台 |
| `password_hash` | VARCHAR(255) | 否 | '' | 密碼雜湊（摻了 `config/app.php` 的 pepper） |
| `display_name` | VARCHAR(64) | 是 | NULL | 顯示名稱，留空時介面上退回使用者名稱 |
| `avatar` | VARCHAR(512) | 是 | NULL | 頭像位址，上傳的落在 `public/assets/avatars/` |
| `bio` | TEXT | 是 | — | 個人簡介 |
| `email_verified` | TINYINT(1) | 否 | 0 | 主信箱是否已驗證；未驗證會擋在 `/activate` |
| `email_send_disabled` | TINYINT(1) | 否 | 0 | — |
| `email_verify_token` | VARCHAR(64) | 是 | NULL | 註冊啟用權杖（一次性） |
| `email_verify_token_expires_at` | DATETIME | 是 | NULL | 啟用權杖的到期時間 |
| `email_verify_last_sent_at` | DATETIME | 是 | NULL | 上次重發啟用信件的時刻，用來限流 |
| `pending_email` | VARCHAR(255) | 是 | NULL | 換信箱時暫存的新位址，驗證通過才寫進 `user_emails` |
| `pending_email_token` | VARCHAR(64) | 是 | NULL | 換信箱的確認權杖 |
| `pending_email_token_expires_at` | DATETIME | 是 | NULL | 換信箱權杖的到期時間 |
| `status` | TINYINT(1) | 否 | 1 | 1 啟用、0 停用；停用後登入一律拒絕 |
| `role` | ENUM('USER','ADMIN') | 否 | user | `user` 或 `admin` |
| `created_by` | INT | 是 | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | 否 | new_device | 二驗策略：`every_login` 每次登入都要，`new_device` 只在新裝置上要 |
| `two_factor_disabled` | TINYINT(1) | 否 | 0 | — |
| `last_login_at` | DATETIME | 是 | NULL | 最後登入時間，只在登入成功的入口寫 |
| `last_login_ip` | VARCHAR(45) | 是 | NULL | 最後登入 IP |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |
| `updated_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 最後修改時間 |
| `password_reset_code` | VARCHAR(6) | 是 | NULL | — |
| `password_reset_code_expires_at` | DATETIME | 是 | NULL | 時間 |

索引：唯一 `uk_unid`（unid）；主鍵 `PRIMARY`（id）；唯一 `username`（username）；唯一 `email`（email）；唯一 `uk_oauth_id`（oauth_id）；一般 `idx_email`（email）；一般 `idx_username`（username）；一般 `idx_email_verify_token`（email_verify_token）；一般 `idx_pending_email_token`（pending_email_token）；一般 `idx_created_by`（created_by）

### user_activity

最後活躍時間與 IP。已登入請求按 `config/activity.php` 的限流間隔寫入；後台線上清單也讀這張表，不改 `users.updated_at`。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `last_active_at` | DATETIME | 否 | — | 時間 |
| `last_active_ip` | VARCHAR(45) | 是 | NULL | 最後活躍時的 IP，只在後台詳情頁顯示 |

索引：主鍵 `PRIMARY`（user_id）；一般 `idx_last_active`（last_active_at）

### user_emails

帳號底下的信箱。一個帳號可以掛多個信箱，其中一個是主信箱；登入、通知、找回都按這裡的驗證狀態判斷。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `email` | VARCHAR(255) | 否 | — | — |
| `is_primary` | TINYINT(1) | 否 | 0 | — |
| `verified` | TINYINT(1) | 否 | 0 | — |
| `verify_token` | VARCHAR(64) | 是 | NULL | — |
| `verify_token_expires_at` | DATETIME | 是 | NULL | 時間 |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |
| `verified_at` | DATETIME | 是 | NULL | 時間 |
| `secondary_email` | VARCHAR(255) | 是 | — | — |

索引：主鍵 `PRIMARY`（id）；唯一 `uniq_user_email`（user_id, email）；唯一 `uniq_secondary_email`（secondary_email）；一般 `idx_email`（email）

### pending_registrations

待啟用的註冊。填完註冊表單、還沒點啟用連結時暫存在這裡，啟用或到期後清掉。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | BIGINT | 否 | — | 自增主鍵 |
| `email` | VARCHAR(255) | 否 | — | — |
| `username` | VARCHAR(32) | 否 | — | — |
| `password_hash` | VARCHAR(255) | 否 | — | 密碼雜湊（摻了 `config/app.php` 的 pepper） |
| `country` | CHAR(2) | 是 | NULL | — |
| `birth_date` | DATE | 是 | NULL | — |
| `gender` | VARCHAR(30) | 是 | NULL | — |
| `is_under_16` | TINYINT(1) | 否 | 0 | — |
| `code_hash` | CHAR(128) | 否 | — | — |
| `attempts` | TINYINT | 否 | 0 | — |
| `last_sent_at` | DATETIME | 是 | NULL | 時間 |
| `expires_at` | DATETIME | 否 | — | 時間 |
| `ip_address` | VARCHAR(45) | 是 | NULL | 用戶端 IP |
| `user_agent` | VARCHAR(500) | 是 | NULL | 用戶端 UA |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |
| `updated_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 最後修改時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `uk_email`（email）；一般 `idx_expires`（expires_at）

### user_devices

登入過的裝置。按 `device_id` 區分，記錄 IP 和 UA，`trusted_at` 非空表示站長或使用者信任過這台裝置。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `device_id` | VARCHAR(64) | 否 | — | — |
| `device_name` | VARCHAR(200) | 否 | '' | — |
| `ip_address` | VARCHAR(45) | 否 | '' | 用戶端 IP |
| `user_agent` | TEXT | 是 | — | 用戶端 UA |
| `first_seen_at` | TIMESTAMP | 是 | CURRENT_TIMESTAMP | 時間 |
| `last_seen_at` | TIMESTAMP | 是 | NULL | 時間 |
| `trusted_at` | TIMESTAMP | 是 | NULL | 時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `uk_device`（user_id, device_id）

### user_biometrics

WebAuthn／生物辨識的憑證。公鑰存在這裡，私鑰在使用者裝置上，登入時做一次簽章驗證。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | BIGINT | 否 | — | 自增主鍵 |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `credential_id` | TEXT | 否 | — | — |
| `public_key` | TEXT | 否 | — | — |
| `sign_count` | INT | 是 | 0 | — |
| `transports` | TEXT | 是 | — | — |
| `device_type` | VARCHAR(50) | 是 | NULL | — |
| `revoked` | TINYINT | 是 | 0 | — |
| `created_at` | DATETIME | 是 | CURRENT_TIMESTAMP | 建立時間 |

索引：主鍵 `PRIMARY`（id）；一般 `idx_user_id`（user_id）

### user_totp_secrets

兩步驗證（TOTP）的密鑰與啟用狀態。密鑰單獨一張表，刪掉一行就等於關掉該帳號的二驗。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `secret` | VARCHAR(64) | 否 | — | — |
| `verified` | TINYINT(1) | 否 | 0 | — |
| `created_at` | TIMESTAMP | 是 | CURRENT_TIMESTAMP | 建立時間 |
| `updated_at` | TIMESTAMP | 是 | CURRENT_TIMESTAMP | 最後修改時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `uk_user`（user_id）

### user_recovery_codes

備用復原碼。每個碼只用一次，使用後標記時間，全部用完需要重新產生。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `code_hash` | VARCHAR(255) | 否 | — | — |
| `batch_id` | VARCHAR(32) | 否 | — | — |
| `used_at` | TIMESTAMP | 是 | NULL | 時間 |
| `created_at` | TIMESTAMP | 是 | CURRENT_TIMESTAMP | 建立時間 |

索引：主鍵 `PRIMARY`（id）；一般 `idx_user`（user_id）；一般 `idx_user_used`（user_id, used_at）；一般 `idx_batch`（batch_id）

### user_temp_keys

臨時密鑰。給不方便輸密碼的場景發的一次性憑證，到期即失效。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `key_hash` | VARCHAR(255) | 否 | — | — |
| `label` | VARCHAR(50) | 是 | NULL | — |
| `expires_at` | DATETIME | 否 | — | 時間 |
| `last_used_at` | DATETIME | 是 | NULL | 時間 |
| `created_at` | DATETIME | 是 | CURRENT_TIMESTAMP | 建立時間 |

索引：主鍵 `PRIMARY`（id）；一般 `idx_user_temp_keys_user`（user_id）；一般 `idx_user_temp_keys_expires`（expires_at）

### user_groups

使用者與權限群的歸屬。一個使用者可以同時在多個群組，能力取聯集；隱含群組（`*`／`user`）不寫在這裡。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `user_id` | INT | 否 | — | 帳號 id，對應 `users.id` |
| `grp` | VARCHAR(64) | 否 | — | 群組名稱。群組與預設授權在 `config/permissions.php` 裡定義 |
| `granted_by` | INT | 否 | 0 | 執行指派的帳號 id；0 表示安裝程式或命令列寫入 |
| `granted_at` | TIMESTAMP | 否 | CURRENT_TIMESTAMP | 指派時間 |

索引：主鍵 `PRIMARY`（user_id, grp）；一般 `idx_user_groups_grp`（grp）

### group_rules

後台「權限」頁寫下的覆蓋規則，優先於 `config/permissions.php` 的預設值；刪掉一行就回落到設定。

> `allowed` = 0 是明確拒絕，壓過其它任何群組的允許。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | 否 | — | 群組名稱 |
| `ability` | VARCHAR(128) | 否 | — | 能力名稱，如 `users.manage`；也支援萬用字元 `*` 和 `users.*` |
| `allowed` | TINYINT | 否 | 1 | 1 允許、0 拒絕 |
| `updated_at` | TIMESTAMP | 否 | CURRENT_TIMESTAMP | 最後修改時間 |

索引：主鍵 `PRIMARY`（grp, ability）

### permission_groups

後臺「權限」頁新建的自定義權限組；內置組仍在 `config/permissions.php` 裏定義。

> 成員歸屬在 `user_groups`，能力規則在 `group_rules`；空組才能刪除。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `name` | VARCHAR(64) | 否 | — | 組名，唯一；小寫字母、數字和連字符 |
| `label` | VARCHAR(191) | 否 | — | 後臺顯示的組名 |
| `created_by` | INT | 否 | 0 | 創建者賬號 id |
| `created_at` | TIMESTAMP | 否 | CURRENT_TIMESTAMP | 創建時間 |

索引：主鍵 `PRIMARY`（name）
