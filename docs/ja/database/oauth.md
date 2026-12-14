# データテーブル：OAuth とオープンプラットフォーム

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください。手で編集すると上書きされます。
>
> 出典：`database/schema.sql` と `docs-internal/docmeta/tables.json`

## OAuth とオープンプラットフォーム

### oauth_clients

OAuth アプリケーション。`client_id` / `client_secret`、コールバックのホワイトリスト、許可された scope、所属する開発者はすべてこのテーブルにあります。

| フィールド | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動増分の主キー |
| `client_id` | VARCHAR(64) | 不可 | — | 公開のアプリ識別子。認可リンクに表示されます |
| `client_secret` | VARCHAR(128) | 不可 | — | アプリのシークレット。ハッシュのみ保存されます。作成時にサイト管理者へ一度だけ表示されます |
| `client_type` | VARCHAR(20) | 不可 | confidential | — |
| `pkce_required` | TINYINT(1) | 不可 | 0 | — |
| `name` | VARCHAR(128) | 不可 | — | — |
| `icon` | VARCHAR(255) | 可 | NULL | — |
| `description` | TEXT | 可 | — | — |
| `homepage_url` | VARCHAR(512) | 可 | NULL | — |
| `logo_url` | VARCHAR(512) | 可 | NULL | — |
| `redirect_uris` | TEXT | 不可 | — | コールバック URL のホワイトリスト。複数は改行で区切り、バイト単位で完全一致する必要があります |
| `scopes` | VARCHAR(512) | 不可 | openid profile email | — |
| `owner_id` | INT | 可 | NULL | — |
| `developer_id` | INT | 可 | NULL | 所属する開発者（`developers.id`） |
| `created_by_bot_key` | CHAR(26) | 可 | NULL | 作成した BotKey（`bot_keys.key_uid` を保存）。この BotKey が作成したコンテンツはこの BotKey に帰属します |
| `status` | TINYINT(1) | 不可 | 1 | ステータスフラグ |
| `created_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 作成日時 |
| `updated_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 最終更新日時 |

インデックス：主キー `PRIMARY`（id）、一意 `client_id`（client_id）、通常 `idx_client_id`（client_id）、通常 `owner_id`（owner_id）、通常 `idx_developer_id`（developer_id）

### oauth_authorization_codes

使い捨ての認可コード。有効期間は 10 分。トークンと交換するとすぐに無効になり、1 つのコードは 1 回しか使えません。

| フィールド | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動増分の主キー |
| `code` | VARCHAR(128) | 不可 | — | — |
| `client_id` | VARCHAR(64) | 不可 | — | 所属するアプリケーション（`oauth_clients.client_id`） |
| `user_id` | INT | 不可 | — | 所属するアカウント（`users.id`） |
| `redirect_uri` | VARCHAR(512) | 不可 | — | — |
| `scopes` | VARCHAR(512) | 不可 | — | — |
| `code_challenge` | VARCHAR(256) | 可 | NULL | — |
| `code_challenge_method` | VARCHAR(10) | 可 | NULL | — |
| `nonce` | VARCHAR(255) | 可 | NULL | — |
| `expires_at` | DATETIME | 不可 | — | 日時 |
| `created_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 作成日時 |

インデックス：主キー `PRIMARY`（id）、一意 `code`（code）、通常 `idx_code`（code）、通常 `idx_expires`（expires_at）、通常 `client_id`（client_id）、通常 `user_id`（user_id）

### oauth_access_tokens

発行済みのアクセストークン。テーブルにはハッシュしかなく、平文は発行時一度だけアプリケーションへ返されます。

| フィールド | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動増分の主キー |
| `token_hash` | VARCHAR(128) | 不可 | — | — |
| `client_id` | VARCHAR(64) | 不可 | — | 所属するアプリケーション（`oauth_clients.client_id`） |
| `user_id` | INT | 不可 | — | 所属するアカウント（`users.id`） |
| `scopes` | VARCHAR(512) | 不可 | — | — |
| `expires_at` | DATETIME | 不可 | — | 日時 |
| `revoked` | TINYINT(1) | 不可 | 0 | — |
| `created_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 作成日時 |

インデックス：主キー `PRIMARY`（id）、一意 `token_hash`（token_hash）、通常 `idx_token_hash`（token_hash）、通常 `idx_expires`（expires_at）、通常 `client_id`（client_id）、通常 `user_id`（user_id）

### oauth_refresh_tokens

リフレッシュトークン。こちらもハッシュのみ保存されます。リフレッシュすると古いものはすぐに無効になり、新しいものが発行されます。

| フィールド | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動増分の主キー |
| `token_hash` | VARCHAR(128) | 不可 | — | — |
| `access_token_id` | INT | 不可 | — | — |
| `client_id` | VARCHAR(64) | 不可 | — | 所属するアプリケーション（`oauth_clients.client_id`） |
| `user_id` | INT | 不可 | — | 所属するアカウント（`users.id`） |
| `scopes` | VARCHAR(512) | 不可 | — | — |
| `expires_at` | DATETIME | 不可 | — | 日時 |
| `revoked` | TINYINT(1) | 不可 | 0 | — |
| `created_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 作成日時 |

インデックス：主キー `PRIMARY`（id）、一意 `token_hash`（token_hash）、通常 `idx_token_hash`（token_hash）、通常 `access_token_id`（access_token_id）、通常 `client_id`（client_id）、通常 `user_id`（user_id）

### developers

アプリ開発者のプロフィール。オープンプラットフォームでは 1 人の開発者が複数のアプリを所有でき、アプリは `developer_id` でその開発者を指し戻します。

| フィールド | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動増分の主キー |
| `user_id` | INT | 不可 | — | 所属するアカウント（`users.id`） |
| `name` | VARCHAR(128) | 不可 | — | — |
| `icon` | VARCHAR(255) | 可 | NULL | — |
| `api_token_hash` | VARCHAR(128) | 可 | NULL | — |
| `status` | TINYINT(1) | 不可 | 1 | ステータスフラグ |
| `created_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 作成日時 |
| `updated_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 最終更新日時 |

インデックス：主キー `PRIMARY`（id）、一意 `uk_user`（user_id）

### user_authorizations

ユーザーがアプリに与えた認可の記録。「一度認可したアプリは再確認不要」の判定と、ユーザーが設定ページで取り消せるようにするために使います。

| フィールド | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動増分の主キー |
| `user_id` | INT | 不可 | — | 所属するアカウント（`users.id`） |
| `client_id` | VARCHAR(64) | 不可 | — | 所属するアプリケーション（`oauth_clients.client_id`） |
| `scopes` | VARCHAR(512) | 不可 | — | — |
| `created_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 作成日時 |
| `updated_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 最終更新日時 |

インデックス：主キー `PRIMARY`（id）、一意 `uk_user_client`（user_id, client_id）、通常 `client_id`（client_id）

### user_app_subjects

アプリレベルの sub のマッピング。OIDC の `sub` はアプリごとに生成され、同じ人物でもアプリが違えば異なる値になります。

| フィールド | 型 | NULL 可 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動増分の主キー |
| `user_id` | INT | 不可 | — | 所属するアカウント（`users.id`） |
| `client_id` | VARCHAR(64) | 不可 | — | 所属するアプリケーション（`oauth_clients.client_id`） |
| `subject_id` | VARCHAR(64) | 不可 | — | そのアプリから見えるユーザー番号。グローバルに一意で、アカウントの改名では変わりません |
| `created_at` | TIMESTAMP | 可 | CURRENT_TIMESTAMP | 作成日時 |

インデックス：主キー `PRIMARY`（id）、一意 `uq_user_client`（user_id, client_id）、一意 `uq_subject`（subject_id）、通常 `client_id`（client_id）