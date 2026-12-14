# データテーブル：Bot キー

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成してください。手動で編集すると上書きされます。
>
> 出典：`database/schema.sql` と `docs-internal/docmeta/tables.json`

## Bot キー

### bot_keys

BotKey のメインテーブル。生のキーの SHA-256 ハッシュのみを保存します。プラットフォーム、スコープ、リソースのホワイトリスト、有効期限はすべてここにあります。1 つのキーで複数のプラットフォームを同時にカバーできます。

| フィールド | 型 | NULL 許容 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | いいえ | — | 自動採番の主キー |
| `key_uid` | CHAR(26) | いいえ | — | 対外識別番号（26 桁の ULID）。URL とログで使用され、ハッシュは公開されません |
| `token_hash` | VARCHAR(128) | いいえ | — | 生のキーの SHA-256 ハッシュ。平文は作成時に一度だけ返されます |
| `token_prefix` | VARCHAR(16) | いいえ | — | キーのプレフィックス。ページ上でどのキーかを識別するために使われ、検証には関与しません |
| `user_id` | INT | いいえ | — | 所属アカウント（`users.id`） |
| `name` | VARCHAR(80) | いいえ | — | — |
| `audience` | VARCHAR(32) | いいえ | — | メインプラットフォーム（複数ある場合は最初のもの）。完全な一覧は scopes のキーを参照 |
| `scopes` | TEXT | いいえ | — | プラットフォーム → スコープ一覧の JSON マッピング。例：`{"local":["site.apps.read","own"]}`。古いデータはスコープの配列で、読み取り時に audience に基づいて換算されます |
| `resources` | TEXT | はい | NULL | プラットフォームごとにグループ化されたリソースのホワイトリスト（JSON、例：`{"space":{"sites":["my-site"]}}`）。古いデータは `{"sites":[...]}` です |
| `full_access` | TINYINT(1) | いいえ | 0 | — |
| `created_by_client_id` | VARCHAR(64) | はい | NULL | 発行した OAuth アプリ。空でない場合、このキーはそのプラットフォームにのみ留まります |
| `expires_at` | DATETIME | いいえ | — | 日時 |
| `last_used_at` | DATETIME | はい | NULL | 日時 |
| `last_ip` | VARCHAR(45) | はい | NULL | — |
| `revoked_at` | DATETIME | はい | NULL | 日時 |
| `revoked_reason` | VARCHAR(16) | はい | NULL | `manual` = 手動による失効、`expired` = 期限切れによる自動失効 |
| `created_at` | DATETIME | いいえ | CURRENT_TIMESTAMP | 作成日時 |
| `updated_at` | DATETIME | いいえ | CURRENT_TIMESTAMP | 最終更新日時 |

インデックス：主キー `PRIMARY`（id）；一意 `uk_bot_keys_uid`（key_uid）；一意 `uk_bot_keys_hash`（token_hash）；通常 `idx_bot_keys_user`（user_id）；通常 `idx_bot_keys_expires`（expires_at）

### bot_approvals

このサイトの BotKey の承認イベント。ペイロードとハッシュは作成時に固定され、承認後に実行されるのはこの内容です。

| フィールド | 型 | NULL 許容 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | いいえ | — | 自動採番の主キー |
| `approval_uid` | CHAR(26) | いいえ | — | — |
| `key_id` | INT | いいえ | — | — |
| `key_uid` | CHAR(26) | いいえ | — | — |
| `user_id` | INT | いいえ | — | 所属アカウント（`users.id`） |
| `audience` | VARCHAR(32) | いいえ | — | — |
| `scope` | VARCHAR(96) | いいえ | — | — |
| `action` | VARCHAR(64) | いいえ | — | — |
| `summary` | TEXT | いいえ | — | — |
| `payload` | TEXT | いいえ | — | — |
| `payload_hash` | CHAR(64) | いいえ | — | アクション + 入力内容の SHA-256。承認と実行の両方がこれを基準にします |
| `status` | VARCHAR(16) | いいえ | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | はい | NULL | — |
| `user_agent` | VARCHAR(255) | はい | NULL | クライアントの UA |
| `expires_at` | DATETIME | いいえ | — | 日時 |
| `decided_at` | DATETIME | はい | NULL | 日時 |
| `decided_ip` | VARCHAR(45) | はい | NULL | — |
| `executed_at` | DATETIME | はい | NULL | 日時 |
| `result` | MEDIUMTEXT | はい | NULL | — |
| `created_at` | DATETIME | いいえ | CURRENT_TIMESTAMP | 作成日時 |

インデックス：主キー `PRIMARY`（id）；一意 `uk_bot_approvals_uid`（approval_uid）；通常 `idx_bot_approvals_key`（key_id）；通常 `idx_bot_approvals_user_status`（user_id, status）；通常 `idx_bot_approvals_hash`（payload_hash）；通常 `idx_bot_approvals_expires`（expires_at）

### bot_events

BotKey の軽量イベントログ。キーの呼び出し、承認、実行結果、送信元 IP を記録します。生のキーはデータベースに保存されません。

| フィールド | 型 | NULL 許容 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | BIGINT | いいえ | — | 自動採番の主キー |
| `key_id` | INT | はい | NULL | — |
| `key_uid` | CHAR(26) | はい | NULL | — |
| `user_id` | INT | はい | NULL | 所属アカウント（`users.id`） |
| `audience` | VARCHAR(32) | いいえ | '' | — |
| `scope` | VARCHAR(96) | いいえ | '' | — |
| `action` | VARCHAR(64) | いいえ | '' | — |
| `status` | VARCHAR(16) | いいえ | '' | 状態マーカー |
| `detail` | TEXT | はい | NULL | — |
| `ip` | VARCHAR(45) | はい | NULL | — |
| `user_agent` | VARCHAR(255) | はい | NULL | クライアントの UA |
| `created_at` | DATETIME | いいえ | CURRENT_TIMESTAMP | 作成日時 |

インデックス：主キー `PRIMARY`（id）；通常 `idx_bot_events_user`（user_id）；通常 `idx_bot_events_key`（key_id）；通常 `idx_bot_events_created`（created_at）
