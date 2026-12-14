# config/app.php

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成するだけで OK — 手で直しても上書きされます。
>
> ソース: `config/app.php`

フレームワークのメイン設定: バージョン番号、セキュリティパラメータ、セッションの有効期限、レート制限のしきい値、オプション機能のスイッチ、データベースと Redis の接続。ほとんどのキーは `.env` またはインストーラーが生成する `config/installed.php` で上書きできます。表の「デフォルト値」は、どちらにも書かれていない場合に使われるフォールバックです。

合計 59 項目。

## Basics

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `name` | — | ← brand.name | `config/brand.php` の `name` から取得 |
| `version` | — | 1.17.3 | バージョン番号。リポジトリ全体でこの一か所のみ。リリース時はここを変更し、パッケージングスクリプトがここからパッケージ名を取ります |
| `base_url` | — | ← brand.base_url | `config/brand.php` の `base_url` から取得 |

## Security

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | 警告: pepper はすべてのパスワードハッシュの一部です。本番投入後は絶対に変更してはいけません。変更すると既存のパスワードがすべて検証不能になり、ロールバックもできません。 |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | 現在は未使用。将来の使用のために保持されています。 |
| `csrf_enabled` | — | true | CSRF トークンを検証するかどうか。通常はオフにしないでください。オフにするとすべてのフォームがクロスサイト保護なしになります |

## Session

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `session_lifetime` | — | 7200 | 未ログイン訪問者の cookie の寿命: 2 時間 |
| `session_name` | — | ← brand.session_name | `config/brand.php` の `session_name` から取得 |
| `login_ttl` | — | 2592000 | サインイン後のデフォルトの寿命: 30 日間操作がないと再サインインが必要。訪問のたびに延長されます。 |
| `login_max_ttl` | — | 7776000 | サインイン時点からの上限: 90 日で新しいサインインが必要。 |
| `login_captcha_threshold` | — | 5 | ログイン保護: 1 分あたり IP ごとのログイン試行回数がこの値を超えると captcha が必要 |
| `login_ip_hard_limit` | — | 20 | 1 分あたり IP ごとのログイン試行回数の上限。これを超えると拒否 |
| `two_factor_pending_ttl` | — | 600 | 保留中の第 2 要素セッションの寿命（秒） |
| `login_failed_method_ttl` | — | 900 | サインインページが「この方法はすでに試行済み」を覚えている時間（秒）。その後ヒントは破棄され、翌日戻ってきても混乱しません。 |
| `support_email` | — | ← brand.support_email | ユーザーに表示される公開の連絡先。ここに個人の管理用メールボックスは使わないでください。 |
| `admin_notify_email` | — | ← brand.admin_notify_email | 「新しいチケット」管理者通知の受信先: 管理者自身のメールボックス。support_email とは別です。通知は下の admin_notify_window に従ってまとめて送られ、チケットごとに 1 通ずつではありません。 |
| `recovery_ctx_ttl` | — | 7200 | 申立ページでのアカウント回復のコンテキストの寿命（秒） |
| `recovery_submit_limit` | — | 5 | IP ごとの申立の提出回数 |
| `recovery_submit_window` | — | 3600 | 上記の制限のウィンドウ（秒） |
| `recovery_token_ttl` | — | 604800 | 回復用サインインリンクの寿命（秒） |
| `recovery_attach_max_bytes` | — | 1048576 | 画像 1 枚あたりの証明の上限（1 MB。それ以上のファイルは拒否） |
| `recovery_attach_max_count` | — | 5 | 申立 1 件あたりの最大画像数 |
| `recovery_attach_tmp_ttl` | — | 7200 | 未提出のステージング画像を保持する時間（秒） |
| `recovery_upload_limit` | — | 40 | IP ごとの 1 時間あたりのアップロード数 |
| `recovery_upload_window` | — | 3600 | 上記のアップロード回数上限の統計ウィンドウ（秒） |
| `admin_notify_window` | — | 86400 | 「新しいチケット」管理者通知のスロットルウィンドウ（秒）。ウィンドウはサイト全体で共有されます: ウィンドウ内の最初のチケットはすぐに要約メールを送り、同じウィンドウ内の以降のチケットはメールなしで保存され、次のウィンドウに含まれます。86400 = 1 日最大 1 通（要求されたデフォルト）。より速い通知が必要なら短くしてください。 |

## OAuth

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | 認可コードの寿命: 10 分 |
| `access_token_ttl` | — | 3600 | アクセストークンの寿命: 1 時間 |
| `refresh_token_ttl` | — | 15552000 | リフレッシュトークンの寿命: 180 日 |
| `token_hash_algorithm` | — | sha512 | トークンのハッシュアルゴリズム（古い SHA-256 の行も検証可能なまま維持） |

## features

オプション機能: すべてデフォルトでオフなので、サイトは必要なものだけを有効にします。guardians — 家族・未成年の監督（親の同意、親のメール、家族ページ）; country — サインアップ時に国 / 地域を尋ねる（IP による事前入力あり）。インストーラーの「拡張機能」ステップで有効にできます。その後は config/installed.php の features セクションを編集するか、環境変数を使います。

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `features.guardians` | — | オフ（FEATURE_* または `installed.php` でオンにする） | 家族・未成年の監督: 親の同意、親のメール、家族ページ |
| `features.country` | — | オフ（FEATURE_* または `installed.php` でオンにする） | サインアップ時に国 / 地域を記入（IP による事前入力あり） |
| `features.botkeys` | — | オフ（FEATURE_* または `installed.php` でオンにする） | — |

## その他

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | 未ログインでブラウザの言語が何にも一致しないときのフォールバック言語。インストーラーの「サイト」ステップで設定されます。 |
| `language_allow_switch` | — | true | オフのとき、サイトは常にデフォルト言語を使用します: 言語ピッカー、?lang=、アカウントごとの設定が機能しなくなります。 |

## Database

ドライバーは mysql / mariadb / sqlite。SQLite は path を使います（プロジェクトルートからの相対）。他のフィールドは無視されます。

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite`。`sqlite` を書いた場合は `path` だけを見ます |
| `db.host` | `DB_HOST` | 127.0.0.1 | MySQL のホスト名または IP |
| `db.port` | `DB_PORT` | 3306 | MySQL のポート |
| `db.name` | `DB_NAME` | nomen | データベース名 |
| `db.user` | `DB_USER` | nomen | データベースのアカウント。各データベースに専用アカウントを使い、root は使わないでください |
| `db.pass` | `DB_PASS` | '' | データベースのパスワード |
| `db.path` | `DB_PATH` | database/nomen.sqlite | SQLite ファイルのパス。相対パスはプロジェクトルート基準 |

## Redis

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Redis のホスト名または IP |
| `redis.port` | `REDIS_PORT` | 6379 | Redis のポート |
| `redis.db` | `REDIS_DB` | 0 | Redis のデータベース番号。他のプログラムとインスタンスを共用するときはずらしてください |
| `redis.password` | `REDIS_PASSWORD` | '' | Redis のパスワード。パスワード未設定なら空のまま |

## Cache

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | ファイルキャッシュディレクトリの上限。古いエントリから先に破棄されます。0 = 無制限。 |

## OAuth scopes

利用可能な OAuth スコープ

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `scopes.openid` | — | 基本プロフィール | `sub`（アイデンティティ識別子）のみ返します |
| `scopes.profile` | — | ユーザー名、表示名、アバター | 表示名とアバター |
| `scopes.email` | — | 検証済みメール | 検証済みメール |
| `scopes.gender` | — | 性別 | — |
| `scopes.birthdate` | — | 生年月日 | — |
| `scopes.bot.keys` | — | あなたの代わりにボットキーを作成・管理 | — |

## scope_risks

認可ページのリスク区分（low / medium / high）。書かれていないものはコアのデフォルトを使います（OAuthClients 参照）: アイデンティティ系は低、連絡先・プロフィール系は中、ユーザーに代わって操作できるものは高。プラグインが追加するスコープはデフォルトで high。

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |

## その他

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | WebAuthn の RP ID。ブラウザのアドレスバーにあるサイトと一致する必要があります |
| `webauthn_rp_name` | — | ← brand.name | WebAuthn のダイアログに表示されるサイト名 |
