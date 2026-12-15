# データベースのテーブル：アカウントと識別情報

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> 出典：`database/schema.sql` と `docs-internal/docmeta/tables.json`

## アカウントと識別情報

### users

アカウントの主テーブル。1 アカウントにつき 1 行で、パスワードハッシュ、ステータス、ロール、TOTP スイッチがすべてここにあります。

| 列 | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動増分の主キー |
| `unid` | CHAR(26) | 不可 | — | 公開識別子（26 文字の ULID。UI ではこれだけが表示される） |
| `oauth_id` | VARCHAR(100) | 可 | NULL | 初期の第三者ログインで残った外部 ID。以降の連携は `user_identities` を経由する |
| `username` | VARCHAR(32) | 不可 | — | ログイン名。一意。UI では `display_name` を優先して表示する |
| `email` | VARCHAR(255) | 可 | NULL | 主メール（旧フィールド。複数メールの実データは `user_emails` にある） |
| `country` | CHAR(2) | 可 | NULL | 国／地域コード。オプション機能 `country` を有効にしたときだけ収集する |
| `birth_date` | DATE | 可 | NULL | 生年月日。同意年齢の判定に使用する |
| `gender` | VARCHAR(30) | 可 | NULL | 性別。取り得る値は `config/genders.php` で定義 |
| `locale` | VARCHAR(16) | 可 | NULL | アカウントの言語設定。ブラウザの言語より優先される |
| `skin` | VARCHAR(32) | 可 | NULL | アカウントが選んだスキン。未ログインのデバイスはサイトのデフォルトを使う |
| `timezone` | VARCHAR(64) | 可 | NULL | 個人のタイムゾーン（IANA 名）。空の場合は `config/time.php` のサイトタイムゾーンに従う |
| `dashboard_order` | TEXT | 可 | — | — |
| `admin_columns` | TEXT | 可 | — | 管理画面のユーザー一覧の列設定（JSON 配列）。管理画面でのみ読み取られ、フロントエンドには影響しない |
| `password_hash` | VARCHAR(255) | 不可 | '' | パスワードハッシュ（`config/app.php` の pepper が混ぜられている） |
| `display_name` | VARCHAR(64) | 可 | NULL | 表示名。空の場合は UI でユーザー名にフォールバックする |
| `avatar` | VARCHAR(512) | 可 | NULL | アバターの URL。アップロードされたものは `public/assets/avatars/` に保存される |
| `bio` | TEXT | 可 | — | 自己紹介 |
| `email_verified` | TINYINT(1) | 不可 | 0 | 主メールが検証済みかどうか。未検証のアカウントは `/activate` で止められる |
| `email_send_disabled` | TINYINT(1) | 不可 | 0 | — |
| `email_verify_token` | VARCHAR(64) | 可 | NULL | 登録アクティベーショントークン（使い捨て） |
| `email_verify_token_expires_at` | DATETIME | 可 | NULL | アクティベーショントークンの有効期限 |
| `email_verify_last_sent_at` | DATETIME | 可 | NULL | アクティベーションメールを最後に再送した時刻。スロットリングに使う |
| `pending_email` | VARCHAR(255) | 可 | NULL | メール変更時に一時保存される新しいアドレス。検証後にのみ `user_emails` へ書き込まれる |
| `pending_email_token` | VARCHAR(64) | 可 | NULL | メール変更の確認トークン |
| `pending_email_token_expires_at` | DATETIME | 可 | NULL | メール変更トークンの有効期限 |
| `status` | TINYINT(1) | 不可 | 1 | 1 有効、0 無効。無効のアカウントはログインを常に拒否される |
| `role` | ENUM('USER','ADMIN') | 不可 | user | `user` または `admin` |
| `created_by` | INT | 可 | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | 不可 | new_device | 二段階認証のポリシー：`every_login` は毎回のログインで要求、`new_device` は新しいデバイスのときのみ |
| `two_factor_disabled` | TINYINT(1) | 不可 | 0 | — |
| `last_login_at` | DATETIME | 可 | NULL | 最後のログイン時刻。ログイン成功時のみ書き込まれる |
| `last_login_ip` | VARCHAR(45) | 可 | NULL | 最後のログイン IP |
| `created_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 作成日時 |
| `updated_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 最終更新日時 |
| `password_reset_code` | VARCHAR(6) | 可 | NULL | — |
| `password_reset_code_expires_at` | DATETIME | 可 | NULL | 日時 |

インデックス：一意 `uk_unid`（unid）；主キー `PRIMARY`（id）；一意 `username`（username）；一意 `email`（email）；一意 `uk_oauth_id`（oauth_id）；通常 `idx_email`（email）；通常 `idx_username`（username）；通常 `idx_email_verify_token`（email_verify_token）；通常 `idx_pending_email_token`（pending_email_token）；通常 `idx_created_by`（created_by）

### user_activity

最後のアクティブ時刻と IP。ログイン済みのリクエストが `config/activity.php` のスロットリング間隔で書き込みます。管理画面のオンライン一覧もこのテーブルを読み、`users.updated_at` は変更しません。

| 列 | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `user_id` | INT | 不可 | — | 所属アカウント（`users.id`） |
| `last_active_at` | DATETIME | 不可 | — | 日時 |
| `last_active_ip` | VARCHAR(45) | 可 | NULL | 最後にアクティブだったときの IP。管理画面の詳細ページでののみ表示 |

インデックス：主キー `PRIMARY`（user_id）；通常 `idx_last_active`（last_active_at）

### user_emails

アカウントに紐づくメールアドレス。1 つのアカウントに複数のメールを登録でき、そのうち 1 つが主メールです。ログイン、通知、復旧はすべてここの検証状態を参照します。

| 列 | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動増分の主キー |
| `user_id` | INT | 不可 | — | 所属アカウント（`users.id`） |
| `email` | VARCHAR(255) | 不可 | — | — |
| `is_primary` | TINYINT(1) | 不可 | 0 | — |
| `verified` | TINYINT(1) | 不可 | 0 | — |
| `verify_token` | VARCHAR(64) | 可 | NULL | — |
| `verify_token_expires_at` | DATETIME | 可 | NULL | 日時 |
| `created_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 作成日時 |
| `verified_at` | DATETIME | 可 | NULL | 日時 |
| `secondary_email` | VARCHAR(255) | 可 | — | — |

インデックス：主キー `PRIMARY`（id）；一意 `uniq_user_email`（user_id, email）；一意 `uniq_secondary_email`（secondary_email）；通常 `idx_email`（email）

### pending_registrations

アクティベーション待ちの登録。登録フォームを記入した後、アクティベーションリンクをクリックする前にここに一時保存され、アクティベート後または期限切れ後に削除されます。

| 列 | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | BIGINT | 不可 | — | 自動増分の主キー |
| `email` | VARCHAR(255) | 不可 | — | — |
| `username` | VARCHAR(32) | 不可 | — | — |
| `password_hash` | VARCHAR(255) | 不可 | — | パスワードハッシュ（`config/app.php` の pepper が混ぜられている） |
| `country` | CHAR(2) | 可 | NULL | — |
| `birth_date` | DATE | 可 | NULL | — |
| `gender` | VARCHAR(30) | 可 | NULL | — |
| `is_under_16` | TINYINT(1) | 不可 | 0 | — |
| `code_hash` | CHAR(128) | 不可 | — | — |
| `attempts` | TINYINT | 不可 | 0 | — |
| `last_sent_at` | DATETIME | 可 | NULL | 日時 |
| `expires_at` | DATETIME | 不可 | — | 日時 |
| `ip_address` | VARCHAR(45) | 可 | NULL | クライアント IP |
| `user_agent` | VARCHAR(500) | 可 | NULL | クライアントのユーザーエージェント |
| `created_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 作成日時 |
| `updated_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 最終更新日時 |

インデックス：主キー `PRIMARY`（id）；一意 `uk_email`（email）；通常 `idx_expires`（expires_at）

### user_devices

ログインしたデバイス。`device_id` で区別し、IP と UA を記録します。`trusted_at` が空でない場合、サイト管理者またはユーザーがこのデバイスを信頼したことを意味します。

| 列 | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動増分の主キー |
| `user_id` | INT | 不可 | — | 所属アカウント（`users.id`） |
| `device_id` | VARCHAR(64) | 不可 | — | — |
| `device_name` | VARCHAR(200) | 不可 | '' | — |
| `ip_address` | VARCHAR(45) | 不可 | '' | クライアント IP |
| `user_agent` | TEXT | 可 | — | クライアントのユーザーエージェント |
| `first_seen_at` | TIMESTAMP | 可 | CURRENT_TIMESTAMP | 日時 |
| `last_seen_at` | TIMESTAMP | 可 | NULL | 日時 |
| `trusted_at` | TIMESTAMP | 可 | NULL | 日時 |

インデックス：主キー `PRIMARY`（id）；一意 `uk_device`（user_id, device_id）

### user_biometrics

WebAuthn／生体認証の資格情報。公開鍵はここに保存され、秘密鍵はユーザーのデバイスに残ります。ログイン時に署名検証を 1 回行います。

| 列 | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | BIGINT | 不可 | — | 自動増分の主キー |
| `user_id` | INT | 不可 | — | 所属アカウント（`users.id`） |
| `credential_id` | TEXT | 不可 | — | — |
| `public_key` | TEXT | 不可 | — | — |
| `sign_count` | INT | 可 | 0 | — |
| `transports` | TEXT | 可 | — | — |
| `device_type` | VARCHAR(50) | 可 | NULL | — |
| `revoked` | TINYINT | 可 | 0 | — |
| `created_at` | DATETIME | 可 | CURRENT_TIMESTAMP | 作成日時 |

インデックス：主キー `PRIMARY`（id）；通常 `idx_user_id`（user_id）

### user_totp_secrets

二段階認証（TOTP）のシークレットと有効状態。シークレットは別テーブルにあり、1 行削除するとそのアカウントの二段階認証がオフになります。

| 列 | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動増分の主キー |
| `user_id` | INT | 不可 | — | 所属アカウント（`users.id`） |
| `secret` | VARCHAR(64) | 不可 | — | — |
| `verified` | TINYINT(1) | 不可 | 0 | — |
| `created_at` | TIMESTAMP | 可 | CURRENT_TIMESTAMP | 作成日時 |
| `updated_at` | TIMESTAMP | 可 | CURRENT_TIMESTAMP | 最終更新日時 |

インデックス：主キー `PRIMARY`（id）；一意 `uk_user`（user_id）

### user_recovery_codes

予備の復旧コード。各コードは 1 回だけ使え、使用後に時刻が記録されます。すべて使い切ると再生成が必要です。

| 列 | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動増分の主キー |
| `user_id` | INT | 不可 | — | 所属アカウント（`users.id`） |
| `code_hash` | VARCHAR(255) | 不可 | — | — |
| `batch_id` | VARCHAR(32) | 不可 | — | — |
| `used_at` | TIMESTAMP | 可 | NULL | 日時 |
| `created_at` | TIMESTAMP | 可 | CURRENT_TIMESTAMP | 作成日時 |

インデックス：主キー `PRIMARY`（id）；通常 `idx_user`（user_id）；通常 `idx_user_used`（user_id, used_at）；通常 `idx_batch`（batch_id）

### user_temp_keys

一時キー。パスワードの入力が不便な場面向けに発行される使い捨ての資格情報で、期限が切れると無効になります。

| 列 | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動増分の主キー |
| `user_id` | INT | 不可 | — | 所属アカウント（`users.id`） |
| `key_hash` | VARCHAR(255) | 不可 | — | — |
| `label` | VARCHAR(50) | 可 | NULL | — |
| `expires_at` | DATETIME | 不可 | — | 日時 |
| `last_used_at` | DATETIME | 可 | NULL | 日時 |
| `created_at` | DATETIME | 可 | CURRENT_TIMESTAMP | 作成日時 |

インデックス：主キー `PRIMARY`（id）；通常 `idx_user_temp_keys_user`（user_id）；通常 `idx_user_temp_keys_expires`（expires_at）

### user_groups

ユーザーと権限グループの所属関係。1 人のユーザーは同時に複数のグループに入れ、能力は和集合になります。暗黙グループ（`*` ／ `user`）はここに書きません。

| 列 | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `user_id` | INT | 不可 | — | アカウント ID。`users.id` に対応 |
| `grp` | VARCHAR(64) | 不可 | — | グループ名。グループとデフォルトの付与は `config/permissions.php` で定義 |
| `granted_by` | INT | 不可 | 0 | 付与を実行したアカウントの ID。0 はインストーラーまたはコマンドラインによる書き込み |
| `granted_at` | TIMESTAMP | 不可 | CURRENT_TIMESTAMP | 付与日時 |

インデックス：主キー `PRIMARY`（user_id, grp）；通常 `idx_user_groups_grp`（grp）

### group_rules

管理画面の「権限」ページで記入される上書きルール。`config/permissions.php` のデフォルト値より優先され、1 行削除すると設定に戻ります。

> `allowed` = 0 は明示的な拒否で、他のどのグループの許可よりも優先されます。

| 列 | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | 不可 | — | グループ名 |
| `ability` | VARCHAR(128) | 不可 | — | 能力名（例：`users.manage`）。ワイルドカード `*` と `users.*` にも対応 |
| `allowed` | TINYINT | 不可 | 1 | 1 許可、0 拒否 |
| `updated_at` | TIMESTAMP | 不可 | CURRENT_TIMESTAMP | 最終更新日時 |

インデックス：主キー `PRIMARY`（grp, ability）

### permission_groups

管理画面の「権限」ページで新規作成したカスタム権限グループ。組み込みグループは引き続き `config/permissions.php` で定義します。

> メンバーシップは `user_groups`、権限ルールは `group_rules` にあります。削除できるのは空のグループだけです。

| 列 | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `name` | VARCHAR(64) | 不可 | — | グループ名、一意。小文字、数字、ハイフン |
| `label` | VARCHAR(191) | 不可 | — | 管理画面に表示されるグループ名 |
| `created_by` | INT | 不可 | 0 | 作成者のアカウント id |
| `created_at` | TIMESTAMP | 不可 | CURRENT_TIMESTAMP | 作成日時 |

インデックス：主キー `PRIMARY`（name）
