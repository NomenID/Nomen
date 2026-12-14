# データベーステーブル：アカウント復旧と家族

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください。手動で編集しても上書きされます。
>
> 出典：`database/schema.sql` と `docs-internal/docmeta/tables.json`

## アカウント復旧と家族

### account_recovery_requests

アカウント復旧の申し立てチケット。ユーザーが入力した情報、アップロードされた証明資料、管理者の審査結果、一回限りの復旧トークンがすべてここにあります。

| カラム | 型 | NULL 許容 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動採番の主キー |
| `unid` | CHAR(26) | 不可 | — | 対外識別子（26 文字の ULID。画面にはこれだけが表示されます） |
| `user_id` | INT | 不可 | — | 所属アカウント（`users.id`） |
| `username` | VARCHAR(64) | 不可 | — | — |
| `account_email` | VARCHAR(255) | 可 | NULL | — |
| `birth_date_input` | DATE | 可 | NULL | — |
| `gender_input` | VARCHAR(32) | 可 | NULL | — |
| `birth_date_match` | TINYINT(1) | 可 | NULL | — |
| `gender_match` | TINYINT(1) | 可 | NULL | — |
| `description` | TEXT | 可 | — | — |
| `contact_email` | VARCHAR(255) | 不可 | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | 不可 | pending | 状態フラグ |
| `admin_note` | TEXT | 可 | — | — |
| `skip_extra_methods` | TINYINT(1) | 不可 | 0 | — |
| `reviewed_by` | INT | 可 | NULL | — |
| `reviewed_at` | DATETIME | 可 | NULL | 時刻 |
| `recovery_token_hash` | CHAR(128) | 可 | NULL | — |
| `recovery_token_expires_at` | DATETIME | 可 | NULL | 時刻 |
| `recovery_token_used_at` | DATETIME | 可 | NULL | 時刻 |
| `completed_at` | DATETIME | 可 | NULL | 時刻 |
| `admin_email_notify_at` | DATETIME | 可 | NULL | 時刻 |
| `ip_address` | VARCHAR(45) | 可 | NULL | クライアント IP |
| `user_agent` | VARCHAR(500) | 可 | NULL | クライアントのユーザーエージェント |
| `created_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 作成日時 |

インデックス：一意 `uk_unid`（unid）；主キー `PRIMARY`（id）；通常 `idx_user`（user_id）；通常 `idx_status_created`（status, created_at）；通常 `idx_token`（recovery_token_hash）

### family_groups

家族グループ。`guardians` オプション機能を有効にしたときだけ使われます。未成年アカウントは 1 つの家族グループに属します。

| カラム | 型 | NULL 許容 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動採番の主キー |
| `unid` | CHAR(26) | 不可 | — | 対外識別子（26 文字の ULID。画面にはこれだけが表示されます） |
| `status` | VARCHAR(16) | 不可 | unclaimed | 状態フラグ |
| `created_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 作成日時 |
| `claimed_at` | DATETIME | 可 | NULL | 時刻 |
| `updated_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 最終更新日時 |

インデックス：一意 `uk_unid`（unid）；主キー `PRIMARY`（id）

### family_members

家族メンバーと監護関係。誰が誰の監護者なのか、招待が受け入れられたか、関係が解消されたかを記録します。

| カラム | 型 | NULL 許容 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動採番の主キー |
| `group_id` | INT | 不可 | — | — |
| `kind` | VARCHAR(8) | 不可 | — | — |
| `user_id` | INT | 可 | NULL | 所属アカウント（`users.id`） |
| `email` | VARCHAR(255) | 可 | NULL | — |
| `relationship` | VARCHAR(16) | 可 | NULL | — |
| `status` | VARCHAR(16) | 不可 | — | 状態フラグ |
| `consent_at` | DATETIME | 可 | NULL | 時刻 |
| `release_requested_at` | DATETIME | 可 | NULL | 時刻 |
| `independent_at` | DATETIME | 可 | NULL | 時刻 |
| `independent_reason` | VARCHAR(16) | 可 | NULL | — |
| `left_at` | DATETIME | 可 | NULL | 時刻 |
| `created_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 作成日時 |
| `updated_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 最終更新日時 |

インデックス：主キー `PRIMARY`（id）；通常 `idx_group`（group_id）；通常 `idx_user_kind`（user_id, kind）；通常 `idx_guardian_email`（email）
