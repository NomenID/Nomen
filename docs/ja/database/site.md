# データテーブル：サイトとコンテンツ

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> 出典: `database/schema.sql` と `docs-internal/docmeta/tables.json`

## サイトとコンテンツ

### site_settings

管理パネルの「設定」ページで変更できるサイト設定。キーと値のペアとして保存され、`config/` 内の同名のデフォルト値を上書きします。

| フィールド | 型 | ヌル可 | デフォルト | 説明 |
|---|---|---|---|---|
| `k` | VARCHAR(64) | いいえ | — | — |
| `v` | TEXT | いいえ | — | — |

インデックス：主キー `PRIMARY` (k)

### app_meta

サイトのメタ情報。インストール済みバージョンとアップグレード状態を記録し、`php bin/nomen upgrade` はこれを使って実行すべきマイグレーションがあるかどうかを判断します。

| フィールド | 型 | ヌル可 | デフォルト | 説明 |
|---|---|---|---|---|
| `k` | VARCHAR(64) | いいえ | — | — |
| `v` | TEXT | いいえ | — | — |

インデックス：主キー `PRIMARY` (k)

### activity_logs

アクティビティログ。ログイン、パスワード変更、管理パネルの操作はすべてここに記録されます。管理パネルでは UNID ごとに表示され、プラグインは `ActivityLog::record` で書き込みます。

| フィールド | 型 | ヌル可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | BIGINT | いいえ | — | 自動インクリメントの主キー |
| `unid` | CHAR(26) | いいえ | — | 外部向け ID（26 文字の ULID。UI にはこれだけが表示される） |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | いいえ | user | — |
| `actor_id` | INT | はい | NULL | — |
| `actor_username` | VARCHAR(64) | はい | NULL | — |
| `action` | VARCHAR(64) | いいえ | — | — |
| `category` | VARCHAR(32) | いいえ | — | — |
| `level` | VARCHAR(16) | いいえ | blue | — |
| `target_type` | VARCHAR(32) | はい | NULL | — |
| `target_id` | VARCHAR(64) | はい | NULL | — |
| `target_name` | VARCHAR(255) | はい | NULL | — |
| `summary` | VARCHAR(255) | はい | NULL | — |
| `changes` | MEDIUMTEXT | はい | — | — |
| `ip_address` | VARCHAR(45) | はい | NULL | クライアント IP |
| `user_agent` | VARCHAR(500) | はい | NULL | クライアント UA |
| `device_name` | VARCHAR(100) | はい | NULL | — |
| `created_at` | DATETIME | いいえ | CURRENT_TIMESTAMP | 作成時刻 |

インデックス：一意 `uk_unid` (unid)；主キー `PRIMARY` (id)；通常 `idx_actor` (actor_type, actor_id, created_at)；通常 `idx_action` (action, created_at)；通常 `idx_category` (category, created_at)；通常 `idx_level` (level, created_at)；通常 `idx_created` (created_at)

### notifications

サイト内通知。`notification.created` はレコードが保存された後にのみ発火します。メールを送信するかどうかはユーザーのカテゴリ別スイッチで決まります。

| フィールド | 型 | ヌル可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | BIGINT | いいえ | — | 自動インクリメントの主キー |
| `user_id` | INT | いいえ | — | 所属アカウント（`users.id`） |
| `category` | VARCHAR(20) | いいえ | — | — |
| `title` | VARCHAR(190) | いいえ | — | — |
| `body` | TEXT | いいえ | — | — |
| `link` | VARCHAR(500) | はい | NULL | — |
| `link_text` | VARCHAR(50) | はい | NULL | — |
| `dedupe_key` | VARCHAR(64) | はい | NULL | — |
| `email_sent_at` | DATETIME | はい | NULL | 時刻 |
| `read_at` | DATETIME | はい | NULL | 時刻 |
| `created_at` | DATETIME | いいえ | CURRENT_TIMESTAMP | 作成時刻 |

インデックス：主キー `PRIMARY` (id)；一意 `uk_user_dedupe` (user_id, dedupe_key)；通常 `idx_user_read` (user_id, read_at)

### user_notification_settings

通知カテゴリのスイッチ。レコードがなければすべてデフォルトのままです。ユーザーが変更したカテゴリの行だけが保存されます。

| フィールド | 型 | ヌル可 | デフォルト | 説明 |
|---|---|---|---|---|
| `user_id` | INT | いいえ | — | 所属アカウント（`users.id`） |
| `notify_system_important` | TINYINT | いいえ | 1 | — |
| `notify_system_general` | TINYINT | いいえ | 0 | — |
| `notify_system_interact` | TINYINT | いいえ | 0 | — |
| `updated_at` | DATETIME | いいえ | CURRENT_TIMESTAMP | 最終更新時刻 |

インデックス：主キー `PRIMARY` (user_id)

### cache_items

データベースキャッシュドライバー用のテーブル。Redis を設定していない場合、キャッシュはここに保存され、キーごとに有効期限とシリアライズされた値を保持します。

| フィールド | 型 | ヌル可 | デフォルト | 説明 |
|---|---|---|---|---|
| `k` | VARCHAR(191) | いいえ | — | — |
| `v` | MEDIUMTEXT | いいえ | — | — |
| `expires_at` | INT | いいえ | — | 時刻 |

インデックス：主キー `PRIMARY` (k)；通常 `idx_expires_at` (expires_at)

### scheduled_tasks

スケジュールされたタスクの実行状態。タスクごとに 1 行で、間隔、次回実行時刻、実行ロック、前回の結果を記録します。時刻の列はすべて Unix タイムスタンプです。

| フィールド | 型 | ヌル可 | デフォルト | 説明 |
|---|---|---|---|---|
| `name` | VARCHAR(64) | いいえ | — | タスク ID。コアは `core.tick`、プラグインは `slug.name` を使用 |
| `interval_seconds` | INT | いいえ | 300 | タスクが宣言した間隔。管理パネルでの表示専用で、実際の実行タイミングは `next_run_at` で決まる |
| `next_run_at` | BIGINT | いいえ | 0 | 次回の実行期限。0 は次のハートビートで実行されることを意味する |
| `running_until` | BIGINT | いいえ | 0 | 実行ロックの期限時刻。0 はアイドル状態を意味する |
| `last_run_at` | BIGINT | いいえ | 0 | 前回の実行開始時刻 |
| `last_finished_at` | BIGINT | いいえ | 0 | 前回の実行終了時刻 |
| `last_status` | VARCHAR(16) | いいえ | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | いいえ | '' | 直前の失敗時のエラーメッセージ。成功時はクリアされる |
| `failures` | INT | いいえ | 0 | 連続失敗回数。成功するとゼロに戻る |

インデックス：主キー `PRIMARY` (name)

### scheduled_queue

一回限りのタスクキュー。`Schedule::soon()` がタスク ID、payload、実行期限をここに書き込み、次のハートビートで実行します。コールバックは `schedule.handlers` に登録され、クロージャは保存されません。

| フィールド | 型 | ヌル可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | BIGINT | いいえ | — | 自動インクリメントの主キー |
| `task` | VARCHAR(64) | いいえ | — | キュータスク ID。`schedule.handlers` に登録されたコールバックに対応する |
| `payload` | MEDIUMTEXT | いいえ | — | JSON 文字列。コールバックが受け取るデータ |
| `due_at` | BIGINT | いいえ | 0 | 期限（Unix タイムスタンプ） |
| `created_at` | BIGINT | いいえ | 0 | キュー投入時刻 |
| `claimed_until` | BIGINT | いいえ | 0 | 実行ロックの期限時刻。0 はアイドル状態を意味する |
| `status` | VARCHAR(16) | いいえ | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | いいえ | '' | 直前の失敗のエラーメッセージ |
| `finished_at` | BIGINT | いいえ | 0 | 終了時刻。0 はまだ完了していないことを意味する |

インデックス：主キー `PRIMARY` (id)；通常 `idx_scheduled_queue_due` (status, due_at)；通常 `idx_scheduled_queue_task` (task)

### scheduled_runs

スケジューラーが最近実行した内容。通常タスクとキュータスクはそれぞれ 1 行ずつ記録され、`Schedule::recentRuns()` と `Schedule::running()` がこのテーブルを読み取ります。7 日を超えたレコードはハートビートがクリーンアップします。

| フィールド | 型 | ヌル可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | BIGINT | いいえ | — | 自動インクリメントの主キー |
| `task` | VARCHAR(64) | いいえ | — | タスク ID |
| `kind` | VARCHAR(16) | いいえ | task | `task`（通常タスク）/ `queue`（一回限りのキュータスク） |
| `started_at` | BIGINT | いいえ | 0 | 開始時刻 |
| `finished_at` | BIGINT | いいえ | 0 | 終了時刻。0 はまだ実行中であることを意味する |
| `status` | VARCHAR(16) | いいえ | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | いいえ | '' | 失敗情報と所要時間。成功時は所要時間のみ |

インデックス：主キー `PRIMARY` (id)；通常 `idx_scheduled_runs_started` (started_at)；通常 `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

プラグインマイグレーションの実行記録。`php bin/nomen plugins migrate` はテーブルとファイル名で、どれが実行済みかを判断します。

| フィールド | 型 | ヌル可 | デフォルト | 説明 |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | いいえ | — | — |
| `filename` | VARCHAR(191) | いいえ | — | — |
| `applied_at` | DATETIME | いいえ | CURRENT_TIMESTAMP | 時刻 |

インデックス：主キー `PRIMARY` (plugin, filename)
