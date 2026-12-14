# データテーブル：サードパーティログイン

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> 出典：`database/schema.sql` と `docs-internal/docmeta/tables.json`

## サードパーティログイン

### identity_providers

サードパーティログインのプロバイダー設定。GitHub / Google / Microsoft / CaelLabID はプリセットで、独自の OAuth2 プロバイダーも追加できます。

| フィールド | 型 | NULL許容 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | INT | 不可 | — | 自動増分の主キー |
| `slug` | VARCHAR(32) | 不可 | — | — |
| `name` | VARCHAR(64) | 不可 | — | — |
| `logo` | VARCHAR(255) | 不可 | '' | — |
| `type` | VARCHAR(16) | 不可 | oauth2 | — |
| `client_id` | VARCHAR(255) | 不可 | '' | 所属アプリ（`oauth_clients.client_id`） |
| `client_secret` | VARCHAR(255) | 不可 | '' | — |
| `authorize_url` | VARCHAR(500) | 不可 | '' | — |
| `token_url` | VARCHAR(500) | 不可 | '' | — |
| `userinfo_url` | VARCHAR(500) | 不可 | '' | — |
| `emails_url` | VARCHAR(500) | 不可 | '' | — |
| `scopes` | VARCHAR(500) | 不可 | '' | — |
| `subject_field` | VARCHAR(64) | 不可 | sub | — |
| `email_field` | VARCHAR(64) | 不可 | email | — |
| `name_field` | VARCHAR(64) | 不可 | name | — |
| `avatar_field` | VARCHAR(64) | 不可 | picture | — |
| `email_verified_field` | VARCHAR(64) | 不可 | '' | — |
| `token_auth` | VARCHAR(8) | 不可 | post | — |
| `extra_authorize_params` | VARCHAR(500) | 不可 | '' | — |
| `enabled` | TINYINT(1) | 不可 | 1 | — |
| `sort_order` | INT | 不可 | 0 | — |
| `created_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 作成日時 |
| `updated_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 最終更新日時 |

インデックス：主キー `PRIMARY`（id）；一意 `uk_identity_providers_slug`（slug）

### user_identities

ユーザーとサードパーティのアイデンティティとの紐付け関係。1 つのアカウントは複数のプロバイダーに紐付けることができます。メールが検証済みのものだけが、同じメールのアカウントに自動的に統合されます。

| フィールド | 型 | NULL許容 | デフォルト | 説明 |
|---|---|---|---|---|
| `id` | BIGINT | 不可 | — | 自動増分の主キー |
| `user_id` | INT | 不可 | — | 所属アカウント（`users.id`） |
| `provider_id` | INT | 不可 | — | — |
| `subject` | VARCHAR(191) | 不可 | — | — |
| `email` | VARCHAR(255) | 可 | NULL | — |
| `display_name` | VARCHAR(191) | 可 | NULL | — |
| `avatar_url` | VARCHAR(500) | 可 | NULL | — |
| `raw` | MEDIUMTEXT | 可 | — | — |
| `created_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 作成日時 |
| `updated_at` | DATETIME | 不可 | CURRENT_TIMESTAMP | 最終更新日時 |

インデックス：主キー `PRIMARY`（id）；一意 `uk_user_identities_provider_subject`（provider_id, subject）；一意 `uk_user_identities_user_provider`（user_id, provider_id）；通常 `idx_user_identities_user`（user_id）
