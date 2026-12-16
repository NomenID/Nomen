<h1>プラグインを書く</h1>

プラグインは、`plugins/<slug>/` ディレクトリの中に `plugin.json` を置いたものです。プラグインの導入にコアコードの変更は不要です。`plugins/` に入れて、 `php bin/nomen plugins enable <slug>` で有効にします（ディレクトリ名が `config/plugins.php` の `enabled` に書き込まれます）。

このページでは、スケルトンリポジトリから始めて、動くプラグインへ少しずつ作り替えていきます。以降のページで、マニフェスト、フック、ページ、管理ページ、テンプレート、フロントエンドのスロット、 マイグレーション、API、多言語についてそれぞれ説明します。

## 1. スケルトンを入手する

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

または、ディレクトリをそのままコピーします。スケルトンにはすでに特別ページ、フック、スタイルシートが 1 つずつ入っています：

```
example/
├── plugin.json            清單
├── src/Plugin.php         boot + 鉤子處理函數
├── templates/status.php   /special/example 的正文
├── assets/example.css
├── i18n/en.json
├── i18n/zh-hans.json
└── LICENSE
```

有効にします：

```bash
php bin/nomen plugins enable example
```

この手順でプラグイン自身のマイグレーションが実行され、マニフェストの `install` / `enable` コールバックが呼ばれたあと、`config/plugins.php` が書き込まれます。 そのファイルの `enabled` 配列を直接編集しても同じ効果で、コールバックだけがスキップされます。

`/special/example` にアクセスすると、スケルトン付属の小さなテーブルが表示されます。ログインページの上部に通知の行が 1 つ追加されます。

```bash
php bin/nomen plugins list
```

すべてのプラグインと 3 つの状態が一覧表示されます：`有効` / `無効` / `有効だが読み込み失敗`。読み込みに失敗した行の上にはふつう原因の行もあり、たとえば `Nomen >=1.5.0 が必要、現在 1.3.10` のようになります。

## 2. リクエストが来たときに何が起きるか

1. `public/index.php` が `Plugins::boot()` を呼びます。
1. `config/plugins.php` の `enabled` を読み、`requires.plugins` に従って順序を並べ、各 `plugins/<slug>/plugin.json` を読みます。
1. `requires`（Nomen のバージョン、PHP 拡張、依存するプラグイン）を検証します。満たさない場合はスキップし、`error_log` に 1 行記録して、ページには何も表示しません。
1. `autoload` の PSR-4 プレフィックスを登録し、`hooks`、`provides`、`permissions`、`settings`、ページ、マウントポイント、`assets`、 `schedule` を接続して、最後に `boot` を呼びます。
1. コアルートはプラグインルートのあとに登録されるので、プラグインは `/login` や `/oauth/*` のようなエントリを上書きできません。

`boot` は 1 回だけ実行され、ルート、管理ページ、CLI コマンドの登録に適しています。`boot` の中でデータベースの照会、メール送信、ログ書き込みを**しないで**ください。すべてのリクエストで実行されるからです。

## 3. 最初の変更：スラッグを変える

スケルトンのスラッグは `example` です。自分の名前に（たとえば `bookmarks`）変えるには、4 か所を変更します：

| 場所 | 変更内容 |
| --- | --- |
| ディレクトリ名 | `plugins/bookmarks/` |
| `plugin.json` | `name`、`description`、`autoload` のプレフィックス、`boot` とフック内のクラス名 |
| `src/Plugin.php` | `namespace Nomen\Plugin\Bookmarks;` の行 |
| `Assets` の登録 | `Plugins::style('bookmarks', 'bookmarks.css')` と、リソースファイル名も一緒に |

名前空間のプレフィックスはふつう `Nomen\Plugin\<先頭を大文字にしたスラッグ>` で、ディレクトリは `src/` です。クラス名とファイル名を合わせないと、PSR-4 が見つけられません。

## 4. このページを変更する

`src/Plugin.php` の `renderStatus()` は HTML 文字列を返し、コアがそれを特別ページのシェルに埋め込みます：

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<テンプレート>', $データ)` は `templates/status.php` を描画し、結果を文字列として返します。データは連想配列で渡し、 テンプレート内ではそのまま変数として使えます（`extract()` 済み）。

テンプレート内の出力はすべてエスケープする必要があります。これは必須です：

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 5. 文言を変えるなら辞書も変える

`t()` のキーは**英文の原文そのもの**であり、短い識別子ではありません。`t('Bookmarks')` は英語のサイトではそのまま出力され、中国語のサイトでは `i18n/zh-hans.json` から `"Bookmarks"` に対応する訳文を探します。見つからなければ英文の原文にフォールバックします。

新しい文言を 1 つ追加するには 2 つのことをします：コードに `t('English sentence.')` と書き、その文を `i18n/en.json`（キー=値）と `i18n/zh-hans.json`（キー=中国語訳）に追加します。他の言語が抜けていても英文にフォールバックするだけで、エラーにはなりません。

## 6. デバッグ

- **白画面 / 500**：PHP のエラーログを確認します（`/www/wwwlogs/<ドメイン>.error.log`。ローカルでは `php -S` の出力）。プラグインの読み込み失敗は必ずしも致命的なエラーではなく、`plugins list` に表示されます。
- **変更が反映されない**：opcache が有効でタイムスタンプ検証がオフの場合は PHP-FPM を reload します。純粋な PHP ファイルは保存してリロードすればたいてい反映されます。
- **ルートが 404**：`Plugins::route()` は `boot` 内でのみ有効です。`plugin.json` にマウントポイントを宣言しても、ルート登録は自分で行います。
- **フックが動かない**：まず `php bin/nomen plugins list` でプラグインが `有効` であることを確認し、次にマニフェストの `hooks` にあるクラス名とメソッド名の綴りを確認します。

## 7. やってはいけないこと

- **コアテーブルを ALTER しないでください。** コアのテーブル構造はプラグイン API ではなく、アップグレードで変わります。データを保存するならプラグイン自身のテーブルを使います（ [マイグレーションとコマンド](migrations.nomen) を参照）。
- **`vendor/` をプラグインディレクトリに入れないでください。** 依存関係はプロジェクトルートにインストールし、プラグインはオートローダーをそのまま使います。
- **シークレット、トークン、パスワードを `ActivityLog` や通知の本文に書かないでください。** 管理画面と CSV エクスポートの両方がそれらを書き出します。
- **プラグインはフル権限の PHP で実行されます**。サイトコードと同等の権限です。信頼できるプラグインだけをインストールしてください。

## 次へ

| 見たいもの | 移動先 |
| --- | --- |
| `plugin.json` の各フィールド | [マニフェストのフィールド](manifest.nomen) |
| 説明文の書き方、構文の登録 | [NomenCode](../nomencode.nomen) |
| フックで挙動を変える | [フック](hooks.nomen) |
| ページ、ルート、公開エントリを追加する | [ページとルート](pages-and-routes.nomen) |
| 管理ページを追加する | [管理ページ](admin-pages.nomen) |
| フロントエンドのページに UI を組み込む | [フロントエンドのスロット](ui-slots.nomen) |
| テンプレートと静的リソース | [テンプレートとリソース](templates-and-assets.nomen) |
| テーブル作成、マイグレーション実行、コマンド登録 | [マイグレーションとコマンド](migrations.nomen) |
| 有効化、無効化、アンインストール、アップグレード | [ライフサイクル](lifecycle.nomen) |
| `/nomen-api` にモジュールを追加する | [サイト API](api.nomen) |
| 多言語 | [多言語](i18n.nomen) |
| モバイル状態のポーリング | [モバイルの状態とスマートフォンでの確認](mobile-status.nomen) |
| リリース | [リリース](release.nomen) |
