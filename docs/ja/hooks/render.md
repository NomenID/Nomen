# フック：ページのレンダリングとナビゲーション

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> 出典：`docs-internal/docmeta/hooks.json` と、コード内の `Hooks::filter` / `Hooks::emit` 呼び出し箇所

## このグループのフック

| フック | タイプ | パラメータ | タイミング |
|---|---|---|---|
| `footer.html` | filter | html, layout, brand, links | フッターの最終 HTML（config/footer.php またはスキンの partial のレンダリング後） |
| `footer.links` | filter | links, brand, layout | フッターのリンク配列 |
| `layout.body.end` | filter | html, layout | レイアウトの `</body>` の前 |
| `layout.body.start` | filter | html, layout | レイアウトの `<body>` の後 |
| `layout.head` | filter | html, layout | レイアウトの `</head>` の前。戻り値はそのまま出力されます（コアはここで最初に generator / バージョン / スキン / 言語の meta を出力します） |
| `meta.robots` | filter | directives, layout, path | head 内の robots meta を組み立てるとき。ディレクティブの配列（例：`['noindex']`）を返し、空の配列は出力しないことを意味します。管理レイアウトはデフォルトで `noindex, nofollow` を使用し、プラグインはパス単位で許可したり `noarchive` などのディレクティブを追加したりできます |
| `meta.tags` | filter | tags, layout | ページ head の meta を組み立てた後。`og:` で始まるものは `property` として、それ以外は `name` として出力されます |
| `nav.items` | filter | items, userId | サイトナビゲーションを組み立てた後（PHP レイアウトと Vue シェルで共用） |
| `viewer.props` | filter | viewer, userId, user | SPA の viewer データを組み立てた後 |

## 発火箇所

### footer.html

- タイプ：filter
- パラメータ：html, layout, brand, links
- タイミング：フッターの最終 HTML（config/footer.php またはスキンの partial のレンダリング後）
- 発火箇所：
  - `src/Footer.php`（filter）

### footer.links

- タイプ：filter
- パラメータ：links, brand, layout
- タイミング：フッターのリンク配列
- 発火箇所：
  - `src/Footer.php`（filter）

### layout.body.end

- タイプ：filter
- パラメータ：html, layout
- タイミング：レイアウトの `</body>` の前
- 発火箇所：スキンのレイアウト側で発火します。ソースコードはスキン自身のリポジトリにあります

### layout.body.start

- タイプ：filter
- パラメータ：html, layout
- タイミング：レイアウトの `<body>` の後
- 発火箇所：スキンのレイアウト側で発火します。ソースコードはスキン自身のリポジトリにあります

### layout.head

- タイプ：filter
- パラメータ：html, layout
- タイミング：レイアウトの `</head>` の前。戻り値はそのまま出力されます（コアはここで最初に generator / バージョン / スキン / 言語の meta を出力します）
- 発火箇所：スキンのレイアウト側で発火します。ソースコードはスキン自身のリポジトリにあります

### meta.robots

- タイプ：filter
- パラメータ：directives, layout, path
- タイミング：head 内の robots meta を組み立てるとき。ディレクティブの配列（例：`['noindex']`）を返し、空の配列は出力しないことを意味します。管理レイアウトはデフォルトで `noindex, nofollow` を使用し、プラグインはパス単位で許可したり `noarchive` などのディレクティブを追加したりできます
- 発火箇所：
  - `src/Meta.php`（filter）

### meta.tags

- タイプ：filter
- パラメータ：tags, layout
- タイミング：ページ head の meta を組み立てた後。`og:` で始まるものは `property` として、それ以外は `name` として出力されます
- 発火箇所：
  - `src/Meta.php`（filter）

### nav.items

- タイプ：filter
- パラメータ：items, userId
- タイミング：サイトナビゲーションを組み立てた後（PHP レイアウトと Vue シェルで共用）
- 発火箇所：
  - `src/Nav.php`（filter）

### viewer.props

- タイプ：filter
- パラメータ：viewer, userId, user
- タイミング：SPA の viewer データを組み立てた後
- 発火箇所：
  - `src/AppData.php`（filter）
