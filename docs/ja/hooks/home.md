# フック：ホームページ

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください。手動で編集すると上書きされます。
>
> 元：`docs-internal/docmeta/hooks.json` とコード内の `Hooks::filter` / `Hooks::emit` 呼び出し箇所

## このグループのフック

| フック | タイプ | 引数 | タイミング |
|---|---|---|---|
| `homepage.links` | filter | links | ホームページの下部リンクグループ。追加したエントリが `by`（プラグインの表示名）を持つ場合、管理画面の「ホームページ」エディターが「X がホスト」とマークします |
| `homepage.sections` | filter | sections, home | ホームページのデフォルトの本文ブロック。プラグインは HTML フラグメントの配列を返します |

## トリガーポイント

### homepage.links

- タイプ：filter
- 引数：links
- タイミング：ホームページの下部リンクグループ。追加したエントリが `by`（プラグインの表示名）を持つ場合、管理画面の「ホームページ」エディターが「X がホスト」とマークします
- トリガーポイント：
  - `src/Homepage.php`（filter）

### homepage.sections

- タイプ：filter
- 引数：sections, home
- タイミング：ホームページのデフォルトの本文ブロック。プラグインは HTML フラグメントの配列を返します
- トリガーポイント：
  - `templates/home.php`（filter）
