# 資料表：帳號復原與家庭

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`database/schema.sql` 與 `docs-internal/docmeta/tables.json`

## 帳號復原與家庭

### account_recovery_requests

找回帳號的申訴工單。使用者填的資料、上傳的證明文件、管理員的審核結論與一次性復原令牌都在這裡。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `unid` | CHAR(26) | 否 | — | 對外編號（26 位 ULID，介面上只顯示這個） |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `username` | VARCHAR(64) | 否 | — | — |
| `account_email` | VARCHAR(255) | 是 | NULL | — |
| `birth_date_input` | DATE | 是 | NULL | — |
| `gender_input` | VARCHAR(32) | 是 | NULL | — |
| `birth_date_match` | TINYINT(1) | 是 | NULL | — |
| `gender_match` | TINYINT(1) | 是 | NULL | — |
| `description` | TEXT | 是 | — | — |
| `contact_email` | VARCHAR(255) | 否 | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | 否 | pending | 狀態標記 |
| `admin_note` | TEXT | 是 | — | — |
| `skip_extra_methods` | TINYINT(1) | 否 | 0 | — |
| `reviewed_by` | INT | 是 | NULL | — |
| `reviewed_at` | DATETIME | 是 | NULL | 時間 |
| `recovery_token_hash` | CHAR(128) | 是 | NULL | — |
| `recovery_token_expires_at` | DATETIME | 是 | NULL | 時間 |
| `recovery_token_used_at` | DATETIME | 是 | NULL | 時間 |
| `completed_at` | DATETIME | 是 | NULL | 時間 |
| `admin_email_notify_at` | DATETIME | 是 | NULL | 時間 |
| `ip_address` | VARCHAR(45) | 是 | NULL | 用戶端 IP |
| `user_agent` | VARCHAR(500) | 是 | NULL | 用戶端 UA |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |

索引：唯一 `uk_unid`（unid）；主鍵 `PRIMARY`（id）；一般 `idx_user`（user_id）；一般 `idx_status_created`（status, created_at）；一般 `idx_token`（recovery_token_hash）

### family_groups

家庭群組。開啟 `guardians` 選用功能後才會用到，一個未成年帳號屬於一個家庭群組。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `unid` | CHAR(26) | 否 | — | 對外編號（26 位 ULID，介面上只顯示這個） |
| `status` | VARCHAR(16) | 否 | unclaimed | 狀態標記 |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |
| `claimed_at` | DATETIME | 是 | NULL | 時間 |
| `updated_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 最後修改時間 |

索引：唯一 `uk_unid`（unid）；主鍵 `PRIMARY`（id）

### family_members

家庭成員與監護關係。記錄誰是誰的監護人、邀請是否已接受、關係是否已解除。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | INT | 否 | — | 自增主鍵 |
| `group_id` | INT | 否 | — | — |
| `kind` | VARCHAR(8) | 否 | — | — |
| `user_id` | INT | 是 | NULL | 所屬帳號（`users.id`） |
| `email` | VARCHAR(255) | 是 | NULL | — |
| `relationship` | VARCHAR(16) | 是 | NULL | — |
| `status` | VARCHAR(16) | 否 | — | 狀態標記 |
| `consent_at` | DATETIME | 是 | NULL | 時間 |
| `release_requested_at` | DATETIME | 是 | NULL | 時間 |
| `independent_at` | DATETIME | 是 | NULL | 時間 |
| `independent_reason` | VARCHAR(16) | 是 | NULL | — |
| `left_at` | DATETIME | 是 | NULL | 時間 |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |
| `updated_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 最後修改時間 |

索引：主鍵 `PRIMARY`（id）；一般 `idx_group`（group_id）；一般 `idx_user_kind`（user_id, kind）；一般 `idx_guardian_email`（email）
