<h1>インストール</h1>

インストール方法は 2 つあります：Web ウィザード（推奨）とコマンドラインです。インストール後に行うべき必須事項がいくつかあり、飛ばすと問題が残ります。

## 環境要件

| 項目 | 要件 | 確認コマンド |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| 拡張機能 | `openssl`、`mbstring`、`pdo_mysql` または `pdo_sqlite` | `php -m` |
| 任意の拡張機能 | `gd`、`fileinfo`、`curl`、`redis` | 上に同じ |
| データベース | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| Web サーバー | nginx（Apache でも可。サンプルは nginx） | — |

任意の拡張機能が無いと**機能が縮退**するだけで、エラーにはなりません：`gd` が無いとアバターのアップロードがリンク入力になり、`fileinfo` が無いと拡張子で判定し、 `redis` が無いとセッションとキャッシュがファイルにフォールバックします。`php bin/nomen doctor` で現在利用可能な機能を確認できます。

Argon2 も任意です：PHP が Argon2 なしでビルドされている場合、パスワードは自動的に bcrypt に切り替わり、ログに `[SECURITY] パスワードハッシュ設定が縮退しました`という行が記録されます。メモリが厳しいホストでは `config/passwords.php` の `memory_cost` を 19456（19 MiB）に設定して、Argon2id を使い続けられます。

## 1. ファイルを配置する

```bash
cd /www/wwwroot
unzip nomen-<version>.zip -d nomenid
```

**web root はプロジェクトルートではなく `public/` に向けます。** 間違えると `config/` と `data/` がすべてダウンロードできてしまいます。

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

`try_files` が無いとトップページしか開きません。`/plugin-assets/` が無いとプラグインのスタイルがすべて消えます。`/.well-known/` が無いと OIDC ディスカバリ文書が 404 になります。

## 2. 権限

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

リリースパッケージから展開したファイルは 666 になっていることがよくあります。**必ず 644 に変更してください**。変更しないとパネルやスクリプトが変更できず、実行ファイルとして扱われる可能性もあります。

## 3. インストール ウィザードを実行する

ブラウザでサイトルートを開くと `/nomen-install/` に 302 されます。手順：

1. **環境チェック**：拡張機能、ディレクトリの書き込み権限、PHP のバージョン。赤い項目を先に修正します。
1. **データベース**：ホスト、データベース名、アカウント、パスワードを入力します。**このデータベース専用のアカウントを使い、root は使わないでください**。
1. **サイト情報**：サイト名、アドレス（`https://` で始まり、末尾にスラッシュなし）、デフォルト言語、言語切り替えを許可するかどうか。 この手順には「短いアドレス」のスイッチもあります——サーバーに pretty URL のリライトが設定されていない場合はオフにします。
1. **管理者**：アカウント、メールアドレス、パスワード。
1. **拡張機能**：有効にするプラグインをチェックします。
1. **メール**：SMTP。空のままでもよく、後で管理画面で設定できます。
1. **確認**：もう一度確認して、インストールをクリックします。

インストール後、`public/nomen-install/` を削除するかリネームします（任意ですが、公開サイトでは削除を推奨）。

## 4. インストール後の必須事項

### 1. pepper を設定する

```env
APP_PEPPER=<64 文字のランダム文字列>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**pepper はユーザーができてからは絶対に変更してはいけません**：すべてのパスワードハッシュに関与しており、変更すると全員がログインできなくなり、元に戻せません。 インストーラーが生成しますが、**別のプログラムから古いサイトを移行する場合は設定されているか確認してください**。未設定の場合、エラーログに `[SECURITY] APP_PEPPER が設定されていません`と表示されます。

### 2. デバッグをオフにする

```env
APP_DEBUG=0
```

### 3. SMTP を設定する

設定しなくても動作しますが、メールは送信されません（登録のアクティベーション、パスワード再発行、通知はすべて静かにスキップされます）。

### 4. 一通り確認する

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://your-site.example/api/version
```

`doctor` はデータベース接続、ディレクトリ権限、pepper、任意の拡張機能を報告します。

GeoIP や検索などのプラグインは追加の依存関係（geoip2 / mmdb、外部検索エンジン）を必要とします。無くても動きますが、機能は空回りします。 インストール方法は[公式プラグイン](plugins/index.nomen)を参照してください。

## 5. コマンドラインでのインストール

Web ウィザードを使いたくない場合：

```bash
php bin/nomen install
```

同じ質問を対話形式で行います。スクリプト化したデプロイに適しています。インストール後は上記の 4 つの必須事項が同じように適用されます。

## 6. アップグレード

1.9.1 以降は `bin/nomen deploy` を推奨します。自動更新と同じルールで動作します：まずドライラン、確認後に自動バックアップ、サイトのプライベートファイルをスキップ、マイグレーションを実行します。

```bash
php bin/nomen deploy /tmp/nomen-<version>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<version>.zip
```

手動で上書きする場合：

```bash
# 1. バックアップ
mysqldump --single-transaction -u<user> -p <db> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. ファイルを置き換える（以下は除外）
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini（chattr +i でロックされている）
#    config/autoupdate.php（更新ソース / バックアップ / スケジュールを変更した場合）
#
#    plugins.php と skins.php の enabled リストはサイト設定であり、リリースパッケージのテンプレートではありません——
#    パッケージに上書きされると、有効にしたプラグイン / スキンがデフォルトにリセットされます。

# 3. マイグレーション
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. 検証
curl -s https://your-site.example/api/version
```

サイト自身に[自動更新](ops/auto-update.nomen)を実行させることもできます：まずデータベースとファイルをバックアップし、それから上書き、マイグレーション、再確認を行います。

アップグレードの詳細と「破壊的変更と見なされるもの」は[互換性とアップグレード](internals/compatibility.nomen)を参照してください。

## 7. ローカルで一つ動かす

nginx を設定しなくても動きます。PHP の組み込みサーバーで十分です：

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` は nginx の `try_files` を模倣します：

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// PHP の組み込みサーバーは拡張子付きのアドレスでは SCRIPT_NAME をリクエストされたパス自体に設定します。
// 実際の nginx では /index.php です。この修正がないと /plugin-assets/*.css と /sitemap.xml が 404 になります。
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## トラブルシューティング

| 症状 | 原因 |
| --- | --- |
| すべてのページが 404、トップページしか開かない | `try_files` が無い |
| ディレクトリアドレス（`/w/`）が 404 | `try_files` に `$uri/` が無い |
| プラグインのスタイルがすべて消え、ページは開く | vhost に `location ~ .*\.(js\|css)?$` があり PHP より先に拾ってしまう。`^~ /plugin-assets/` を追加する |
| ログに `[nomen] [xxxxxxxx]` がある 500 | その番号でエラーログを grep する |
| ずっと `/nomen-install/` に 302 される | `config/installed.php` が生成されていない。インストールが完了していない |
| 誰もログインできない | pepper が変わった、またはデータベースと `installed.php` が一致しない |
| 中国語が疑問符になる | データベース接続が utf8mb4 ではない |

## チェックリスト

- [ ] root が `public/` を指している
- [ ] `try_files` に `$uri/` が含まれ、`/plugin-assets/` と `/.well-known/` が通る
- [ ] ファイルの所有者が `www:www`、644。書き込み可能なディレクトリは 775
- [ ] `APP_PEPPER` がランダムな値で、安全な場所に記録されている
- [ ] `APP_DEBUG` がオフ
- [ ] SMTP を設定した（または送信しないことを明確に決めた）
- [ ] `/api/version` が応答する
- [ ] バックアップスクリプトをスケジュールに組み込んだ
