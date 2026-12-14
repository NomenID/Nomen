# テンプレート：ページのシェル

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください。手動で編集すると上書きされます。
>
> 元：コード内の `Response::view()` 呼び出し箇所と `docs-internal/docmeta/templates.json`

### app-shell

フロントエンドの Vue アプリケーションのシェル。マウントポイントと初期データだけを出力し、ページの内容はフロントエンドのルーターが引き受けます。

- ファイル：`templates/app-shell.php`
- 変数：`appProps`、`title`

### admin-shell

管理画面の Vue アプリケーションのシェル。フロントエンドと同じでマウントポイント + 初期データであり、レイアウトはスキンの `admin-app.php` が提供します。

- ファイル：`templates/admin-shell.php`
- 変数：`appProps`

### special

特殊ページのシェル。バージョンページ、ライセンスページ、プラグインページなど、`/special/<slug>` のページはすべてこの層を使います。

- ファイル：`templates/special.php`
- 変数：`title`、`body`、`n`、`name`、`extraCss`
  - `hideTitle`: true を渡すとページタイトルをレンダリングしません（Pages プラグインが使います）
  - `pageClass`: コンテナに追加するクラス。たとえば `special-page--docs`
  - `extraCss`: 追加スタイルシートのアドレス配列
