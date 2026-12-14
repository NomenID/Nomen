# 資料表：站點與內容

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼重新產生即可；手動修改會被覆寫。
>
> 來源：`database/schema.sql` 與 `docs-internal/docmeta/tables.json`

## 站點與內容

### site_settings

後台「設定」頁可改的站點設定。以鍵值對儲存，覆寫 `config/` 裡同名的預設值。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `k` | VARCHAR(64) | 否 | — | — |
| `v` | TEXT | 否 | — | — |

索引：主鍵 `PRIMARY`（k）

### app_meta

站點元資訊。記錄已安裝版本與升級狀態，`php bin/nomen upgrade` 靠它判斷有沒有遷移要跑。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `k` | VARCHAR(64) | 否 | — | — |
| `v` | TEXT | 否 | — | — |

索引：主鍵 `PRIMARY`（k）

### activity_logs

活動日誌。登入、改密碼、後台操作都會記在這裡，後台依 UNID 顯示，外掛透過 `ActivityLog::record` 寫入。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | BIGINT | 否 | — | 自增主鍵 |
| `unid` | CHAR(26) | 否 | — | 對外編號（26 位元 ULID，介面上只顯示這個） |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | 否 | user | — |
| `actor_id` | INT | 是 | NULL | — |
| `actor_username` | VARCHAR(64) | 是 | NULL | — |
| `action` | VARCHAR(64) | 否 | — | — |
| `category` | VARCHAR(32) | 否 | — | — |
| `level` | VARCHAR(16) | 否 | blue | — |
| `target_type` | VARCHAR(32) | 是 | NULL | — |
| `target_id` | VARCHAR(64) | 是 | NULL | — |
| `target_name` | VARCHAR(255) | 是 | NULL | — |
| `summary` | VARCHAR(255) | 是 | NULL | — |
| `changes` | MEDIUMTEXT | 是 | — | — |
| `ip_address` | VARCHAR(45) | 是 | NULL | 客戶端 IP |
| `user_agent` | VARCHAR(500) | 是 | NULL | 客戶端 UA |
| `device_name` | VARCHAR(100) | 是 | NULL | — |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |

索引：唯一 `uk_unid`（unid）；主鍵 `PRIMARY`（id）；一般 `idx_actor`（actor_type, actor_id, created_at）；一般 `idx_action`（action, created_at）；一般 `idx_category`（category, created_at）；一般 `idx_level`（level, created_at）；一般 `idx_created`（created_at）

### notifications

站內通知。入庫之後才會觸發 `notification.created`，郵件是否寄出由使用者的類別開關決定。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | BIGINT | 否 | — | 自增主鍵 |
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `category` | VARCHAR(20) | 否 | — | — |
| `title` | VARCHAR(190) | 否 | — | — |
| `body` | TEXT | 否 | — | — |
| `link` | VARCHAR(500) | 是 | NULL | — |
| `link_text` | VARCHAR(50) | 是 | NULL | — |
| `dedupe_key` | VARCHAR(64) | 是 | NULL | — |
| `email_sent_at` | DATETIME | 是 | NULL | 時間 |
| `read_at` | DATETIME | 是 | NULL | 時間 |
| `created_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 建立時間 |

索引：主鍵 `PRIMARY`（id）；唯一 `uk_user_dedupe`（user_id, dedupe_key）；一般 `idx_user_read`（user_id, read_at）

### user_notification_settings

通知類別的開關。沒有記錄表示全部走預設，使用者改過哪一類才存哪一行。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `user_id` | INT | 否 | — | 所屬帳號（`users.id`） |
| `notify_system_important` | TINYINT | 否 | 1 | — |
| `notify_system_general` | TINYINT | 否 | 0 | — |
| `notify_system_interact` | TINYINT | 否 | 0 | — |
| `updated_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 最後修改時間 |

索引：主鍵 `PRIMARY`（user_id）

### cache_items

資料庫快取驅動用的資料表。沒設 Redis 時快取落在這裡，依 key 存過期時間與序列化後的值。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `k` | VARCHAR(191) | 否 | — | — |
| `v` | MEDIUMTEXT | 否 | — | — |
| `expires_at` | INT | 否 | — | 時間 |

索引：主鍵 `PRIMARY`（k）；一般 `idx_expires_at`（expires_at）

### scheduled_tasks

定時任務的執行狀態。每個任務一行，記錄間隔、下次執行時間、佔用鎖與上次結果，時間欄都是 Unix 時間戳。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `name` | VARCHAR(64) | 否 | — | 任務 id，核心是 `core.tick`，外掛用 `slug.name` |
| `interval_seconds` | INT | 否 | 300 | 任務宣告的間隔，僅供後台顯示，真正到期看 `next_run_at` |
| `next_run_at` | BIGINT | 否 | 0 | 下一次到期時間；0 表示下一次心跳就跑 |
| `running_until` | BIGINT | 否 | 0 | 佔用鎖的到期時間，0 表示閒置 |
| `last_run_at` | BIGINT | 否 | 0 | 上一次開始執行的時間 |
| `last_finished_at` | BIGINT | 否 | 0 | 上一次結束的時間 |
| `last_status` | VARCHAR(16) | 否 | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | 否 | '' | 上一次失敗的錯誤訊息，成功時清空 |
| `failures` | INT | 否 | 0 | 連續失敗次數，成功一次就歸零 |

索引：主鍵 `PRIMARY`（name）

### scheduled_queue

一次性任務佇列。`Schedule::soon()` 把任務 id、payload 和到期時間寫進來，下一次心跳執行；回呼在 `schedule.handlers` 裡登記，不存閉包。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | BIGINT | 否 | — | 自增主鍵 |
| `task` | VARCHAR(64) | 否 | — | 佇列任務 id，對應 `schedule.handlers` 裡登記的回呼 |
| `payload` | MEDIUMTEXT | 否 | — | JSON 字串，回呼收到的資料 |
| `due_at` | BIGINT | 否 | 0 | 到期時間，Unix 時間戳 |
| `created_at` | BIGINT | 否 | 0 | 入佇列時間 |
| `claimed_until` | BIGINT | 否 | 0 | 執行時佔用鎖的到期時間，0 表示閒置 |
| `status` | VARCHAR(16) | 否 | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | 否 | '' | 最後一次失敗的錯誤訊息 |
| `finished_at` | BIGINT | 否 | 0 | 結束時間，0 表示還沒跑完 |

索引：主鍵 `PRIMARY`（id）；一般 `idx_scheduled_queue_due`（status, due_at）；一般 `idx_scheduled_queue_task`（task）

### scheduled_runs

排程器最近跑過什麼。一般任務和佇列任務都各記一行，`Schedule::recentRuns()` 與 `Schedule::running()` 讀這張表，超過 7 天的記錄由心跳清理。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `id` | BIGINT | 否 | — | 自增主鍵 |
| `task` | VARCHAR(64) | 否 | — | 任務 id |
| `kind` | VARCHAR(16) | 否 | task | `task`（一般任務）/ `queue`（一次性佇列任務） |
| `started_at` | BIGINT | 否 | 0 | 開始時間 |
| `finished_at` | BIGINT | 否 | 0 | 結束時間，0 表示還在跑 |
| `status` | VARCHAR(16) | 否 | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | 否 | '' | 失敗訊息加耗時，成功時只有耗時 |

索引：主鍵 `PRIMARY`（id）；一般 `idx_scheduled_runs_started`（started_at）；一般 `idx_scheduled_runs_open`（finished_at）

### plugin_migrations

外掛遷移的執行記錄。`php bin/nomen plugins migrate` 依資料表和檔名判斷哪些已經跑過。

| 欄位 | 型別 | 可為空 | 預設 | 說明 |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | 否 | — | — |
| `filename` | VARCHAR(191) | 否 | — | — |
| `applied_at` | DATETIME | 否 | CURRENT_TIMESTAMP | 時間 |

索引：主鍵 `PRIMARY`（plugin, filename）
