# テンプレート：ホームページ

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> 出典：コード内の `Response::view()` 呼び出し箇所と `docs-internal/docmeta/templates.json`

### home

デフォルトのホームページ。純粋な PHP 出力。タイトル、サブタイトル、ボタンはサイト設定から読み、本文セクションは `homepage.sections` フックが決めます。

- ファイル：`templates/home.php`
- 変数：`home`、`brand`、`urls`、`links`

### home-page

ホームページが Pages ページを指しているときのラッパー。ページ本文をサイトのシェルに組み込み、追加のレイアウトは行いません。

- ファイル：`templates/home-page.php`
- 変数：`page`、`html`

### home-custom

カスタムホームページテンプレートのラッパー。`config/home-*.php` が返す HTML を直接埋め込みます。公式サイトはこれを使って `home-nomenid.php` をマウントしています。

- ファイル：`templates/home-custom.php`
- 変数：`body`
