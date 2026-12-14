# config/identity-providers.php

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成してください。手動で編集すると上書きされます。
>
> 出典: `config/identity-providers.php`

サードパーティーサインインのプリセット。管理画面の「ログイン方法」で各フィールドを上書きできます。この表はプロバイダー作成時の初期値にすぎません。フィールド名は各プロバイダーの userinfo が返す JSON キーに対応します。

全 56 項目。

## github

| キー | 環境変数 | デフォルト | 説明 |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | ボタン上のアイコン URL。空の場合は先頭文字にフォールバック |
| `github.name` | — | GitHub | 表示名 |
| `github.type` | — | oauth2 | プロトコルタイプ。現時点では `oauth2` のみ |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | 認可ページの URL。ブラウザがリダイレクトされる場所 |
| `github.token_url` | — | https://github.com/login/oauth/access_token | トークンと交換する URL |
| `github.userinfo_url` | — | https://api.github.com/user | ユーザー情報を取得する URL |
| `github.emails_url` | — | https://api.github.com/user/emails | メール一覧を取得する URL。空の場合は取得しない |
| `github.scopes` | — | read:user user:email | 要求するスコープ。スペース区切り |
| `github.subject_field` | — | id | ユーザー情報の中で一意の ID として使うフィールド |
| `github.email_field` | — | email | メールフィールド |
| `github.name_field` | — | name | 表示名フィールド |
| `github.avatar_field` | — | avatar_url | アバターフィールド |
| `github.email_verified_field` | — | '' | 「メールが検証済みか」のフィールド。空の場合はプロバイダーが返すメールを信頼する |
| `github.token_auth` | — | post | トークン交換時の認証情報の置き場所: `post` はフォーム本文、`basic` は Authorization ヘッダー |

## google

| キー | 環境変数 | デフォルト | 説明 |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | ボタン上のアイコン URL。空の場合は先頭文字にフォールバック |
| `google.name` | — | Google | 表示名 |
| `google.type` | — | oidc | プロトコルタイプ。現時点では `oauth2` のみ |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | 認可ページの URL。ブラウザがリダイレクトされる場所 |
| `google.token_url` | — | https://oauth2.googleapis.com/token | トークンと交換する URL |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | ユーザー情報を取得する URL |
| `google.emails_url` | — | '' | メール一覧を取得する URL。空の場合は取得しない |
| `google.scopes` | — | openid profile email | 要求するスコープ。スペース区切り |
| `google.subject_field` | — | sub | ユーザー情報の中で一意の ID として使うフィールド |
| `google.email_field` | — | email | メールフィールド |
| `google.name_field` | — | name | 表示名フィールド |
| `google.avatar_field` | — | picture | アバターフィールド |
| `google.email_verified_field` | — | email_verified | 「メールが検証済みか」のフィールド。空の場合はプロバイダーが返すメールを信頼する |
| `google.token_auth` | — | post | トークン交換時の認証情報の置き場所: `post` はフォーム本文、`basic` は Authorization ヘッダー |

## microsoft

| キー | 環境変数 | デフォルト | 説明 |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | ボタン上のアイコン URL。空の場合は先頭文字にフォールバック |
| `microsoft.name` | — | Microsoft | 表示名 |
| `microsoft.type` | — | oidc | プロトコルタイプ。現時点では `oauth2` のみ |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | 認可ページの URL。ブラウザがリダイレクトされる場所 |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | トークンと交換する URL |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | ユーザー情報を取得する URL |
| `microsoft.emails_url` | — | '' | メール一覧を取得する URL。空の場合は取得しない |
| `microsoft.scopes` | — | openid profile email | 要求するスコープ。スペース区切り |
| `microsoft.subject_field` | — | sub | ユーザー情報の中で一意の ID として使うフィールド |
| `microsoft.email_field` | — | email | メールフィールド |
| `microsoft.name_field` | — | name | 表示名フィールド |
| `microsoft.avatar_field` | — | picture | アバターフィールド |
| `microsoft.email_verified_field` | — | '' | 「メールが検証済みか」のフィールド。空の場合はプロバイダーが返すメールを信頼する |
| `microsoft.token_auth` | — | post | トークン交換時の認証情報の置き場所: `post` はフォーム本文、`basic` は Authorization ヘッダー |

## caellabid

| キー | 環境変数 | デフォルト | 説明 |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | ボタン上のアイコン URL。空の場合は先頭文字にフォールバック |
| `caellabid.name` | — | CaelLabID | 表示名 |
| `caellabid.type` | — | oidc | プロトコルタイプ。現時点では `oauth2` のみ |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | 認可ページの URL。ブラウザがリダイレクトされる場所 |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | トークンと交換する URL |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | ユーザー情報を取得する URL |
| `caellabid.emails_url` | — | '' | メール一覧を取得する URL。空の場合は取得しない |
| `caellabid.scopes` | — | openid profile | 要求するスコープ。スペース区切り |
| `caellabid.subject_field` | — | sub | ユーザー情報の中で一意の ID として使うフィールド |
| `caellabid.email_field` | — | email | メールフィールド |
| `caellabid.name_field` | — | display_name | 表示名フィールド |
| `caellabid.avatar_field` | — | avatar | アバターフィールド |
| `caellabid.email_verified_field` | — | '' | 「メールが検証済みか」のフィールド。空の場合はプロバイダーが返すメールを信頼する |
| `caellabid.token_auth` | — | post | トークン交換時の認証情報の置き場所: `post` はフォーム本文、`basic` は Authorization ヘッダー |
