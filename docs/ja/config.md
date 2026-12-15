<h1>設定の概要</h1>

設定は3つの層に分かれ、優先度は高いから低いの順です:

```
.env  →  config/installed.php  →  config/*.php 内のリテラル値
```

`config/app.php` のようなファイルは、まず `.env` を読み、次に `installed.php` を読み、どちらもない場合にのみファイルに書かれたデフォルト値を使います。 管理画面の「設定」ページで変更した内容はデータベースの `site_settings` に保存され、上の3つの層よりも**優先度が高く**なります（実行時の上書きです）。

## 3つの場所がそれぞれ管理するもの

| 場所 | 誰が変更する | git に入るか |
| --- | --- | --- |
| `.env` | 運用担当、手動 | 入らない（`.gitignore` がブロック） |
| `config/installed.php` | インストーラーが生成、以降は手動で変更 | 入らない（デプロイ時に除外） |
| `config/*.php` | 開発者 / サイト管理者がデフォルト値を変更 | 入る |
| `config/autoupdate.php` | サイト管理者が更新ソース / バックアップ / スケジュールを設定 | テンプレートは入る；サイトが変更したバージョンはアップグレード時に保持 |
| `config/passwords.php` | パスワードハッシュのアルゴリズム / パラメータ / アップグレード方針 | テンプレートは入る；サイトが変更したバージョンはアップグレード時に保持 |
| 管理画面の「設定」 | サイト管理者 | データベースに入る |

**アップグレード時は `config/installed.php` と `.env` を除外してください**。除外しないと再インストールと同じになります。`config/autoupdate.php` を変更したサイトも それを除外してください（自動更新自体は上書きしません）。

任意の設定ファイル（`genders.php`、`countries.php`、`consent-age*.php`、`email-policy.php`、 `identity-providers.php`、`plugins.php`、`skins.php`、`brand.php`、`autoupdate.php`、`passwords.php`、`assets.php`）は **ない場合に組み込みのデフォルト値を使います**（エラーにはなりません）。`config/app.php`（データベース接続を含む）と `installed.php` は引き続き必須です。

## サイトローカルな変更: `config/NomenModification.php`

小さな変更のためにプラグインを書きたくない場合は、コードをこのファイルに置いてください。プラグインの読み込み後に実行され、 `Nomen\Src\Hooks::add()` と `Nomen\Src\Nav::add()` を直接使えます — フックとナビゲーションはプラグインとまったく同じに動作します。 アップグレードでは上書きされません（他の `config/*.php` と同様、サイトのバージョンが保持されます）。

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

ナビゲーション項目はコアナビゲーションより前に登録されます。コアの項目と同じ名前のものはコアが引き継ぎます。コアナビゲーション項目のラベル / 表示を変更するには `nav.items` フックを使います。このファイルはリクエストの早い段階で実行されるので、出力、重い処理、ログイン状態に依存するロジックを置かないでください。

## アップロードリソースの外部ドメイン

アバター、アプリとログインのアイコン、アカウント復旧の添付ファイルは既定でこのサイトの `/assets/...` を使います。ブラウザにこれらのファイルを別ドメインから読み込ませたい場合は `config/assets.php` で設定します：

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` はドメインだけを置き換え、`/assets/<type>/...` のパスを維持します。`types` は種類ごとに接頭辞全体を置き換えます（未指定なら `base_url` を使用）。 Nomen は出力するリンクだけを変えます。**ファイルはこのサイトに残ります**：`public/assets/` 下の対応するディレクトリを自分でそのドメインへミラー、リバースプロキシ、または同期してください。新しくアップロードしたファイルも同様で、ないと 404 になります。 外部ドメインは HTTPS を推奨します。既定の CSP `img-src` は `https:` のみ許可しており、enforce に切り替えると http ドメインはブラウザにブロックされます。 アバターの値が既に `http(s)://` のリンクならそのまま使い、外部ドメインは適用しません。プラグインは `asset.*` フックで URL を書き換えられます。フックリファレンスを参照してください。

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64桁のランダム文字>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<パスワード>
# SQLite を使う場合はこの行を有効にし、driver は sqlite にしてください
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<パスワード>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**`.env` が CRLF でも問題ありません**（パース時に trim されます）。ただし値に引用符以外のスペースを含めないでください。

## installed.php

インストーラーが書くものはこんな形です:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64桁のランダム文字>',
    'secret' => '<ランダム>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

見落としやすいキーをいくつか:

| キー | 説明 |
| --- | --- |
| `app.base_url` | canonical、OAuth の `redirect_uri`、メールリンクがすべてこれを使います — **ドメインを変更した場合は必ずここも変更してください** |
| `app.pretty_urls` | `false` は `index.php?page=` を使います。リライト設定がない場合はこれを有効に |
| `app.features` | オプション機能 `guardians` / `country`、デフォルトはオフ |
| `pepper` | パスワードハッシュに関与します。**ユーザーができた後は絶対に変更しないでください** |
| `redis.db` | 同じ Redis で複数のプログラムを実行する場合は、サイトごとに別の db を割り当ててください |

## config/\*.php

各ファイルのキーごとの詳しい説明は [設定リファレンス](config/index.nomen) にページがあります。ここでは変更方法だけ:

```php
// config/brand.php: デフォルト値の変更
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

ここでリテラルを変更しても影響があるのは「最初の2層がどちらもない」場合だけです。管理画面ですでに設定した値が後から上書きされることはありません。

## 管理画面の設定

管理画面 → 「設定」ページ、`site_settings` に書き込まれます:

| キー | 説明 |
| --- | --- |
| `security.login_2fa` | サイト全体の2段階認証方針 |
| `cache.backend` | キャッシュバックエンド |
| `api.nomen_api` | サイト API の総スイッチ |
| `homepage.*` | ホームページのモード、タイトル、ボタン、リンク |
| `login.method_*` | 5つのログイン方式のスイッチ |
| `security.2fa_method_*` | 2段階認証方式のスイッチ（`oauth_<slug>` はサードパーティプロバイダーに対応） |

管理画面の変更は**すぐに反映**されます（次のリクエストでデータベースを読みます）。PHP の reload は不要です。

## 変更がいつ反映されるか

| 何を変更 | 反映方法 |
| --- | --- |
| `.env` / `config/*.php` | 次のリクエスト。opcache が有効かつタイムスタンプ検証がオフの場合は PHP-FPM を reload |
| 管理画面の設定 | 次のリクエスト |
| フロントエンド `frontend/` | 再ビルド（`npm run build`）；リリースパッケージからデプロイした場合は何もしなくてよい |
| スキン / プラグイン | 次のリクエスト |
| nginx | `nginx -t` が通ってから `reload` |

## 設定が反映されたかの確認

```bash
# このサイトで実際に稼動しているバージョン
curl -s https://your-site.example/api/version

# 公式リリースソース（official プラグイン。公式サイトのみ）
curl -s https://nomenid.org/official-api/releases/latest

# バージョンページにはサイト名、スキン、言語が表示される
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

設定ミスでサイトが起動できない場合は、`APP_DEBUG=1` を一時的に有効にすると（**確認が終わったらすぐ無効に**）、どのファイルのどの行かが正確に分かります。

## ハマりやすい点

- **`config/app.php` を変更したのに反映されない**: `.env` か `installed.php` に同名のキーがあり、そちらの優先度が高い。
- **ドメインを nginx だけで変更した**: `base_url` が未変更なので、ログインコールバックもメールリンクもすべて旧ドメインのまま。
- **`config('app.pepper')` で取得できない**: 設定ファイルは全体を `require` で読み込むので、キーは `$config['pepper']` で読んでください。
- **`installed.php` がアップグレードパッケージに上書きされた**: 再インストールと同じ状態。DB に接続できず、`pepper` も変わっています。

## チェックリスト

- [ ] `.env` と `installed.php` が両方バックアップにある
- [ ] `base_url` が実際のアドレスと一致している（https を含む）
- [ ] `APP_PEPPER` を安全な場所に保存した
- [ ] 本番で `APP_DEBUG` がオフ
- [ ] 設定変更後、`/api/version` で確認済み
