# フック：管理画面

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> 出典: `docs-internal/docmeta/hooks.json` とコード内の `Hooks::filter` / `Hooks::emit` 呼び出し箇所

## このグループのフック

| フック | 種類 | 引数 | タイミング |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | アプリ詳細が返される前 |
| `admin.apps.list` | filter | apps | アプリ一覧が返される前 |
| `admin.dashboard.cards` | filter | cards, stats | ダッシュボードの統計カード |
| `admin.dashboard.data` | filter | data, admin | ダッシュボードの全データが返される前 |
| `admin.dashboard.news` | filter | items, context | ダッシュボードのニュースカード |
| `admin.dashboard.online` | filter | online | ダッシュボードのオンラインユーザー |
| `admin.dashboard.recent_logs` | filter | rows | ダッシュボードの最近のアクティビティ |
| `admin.dashboard.site` | filter | site | ダッシュボードのサイト情報ブロック |
| `admin.dashboard.stats` | filter | stats, context | ダッシュボードの統計が組み立てられた後（context.today はサイトのタイムゾーンにおける今日の 00:00 UTC） |
| `admin.logs.rows` | filter | rows | アクティビティログの一覧が返される前 |
| `admin.menu.items` | filter | items | 管理画面のサイドバーメニューが組み立てられた後 |
| `admin.mounts.list` | filter | mounts | マウントポイント一覧が返される前 |
| `admin.permissions.grid` | filter | grid | 管理画面の「権限」ページの行列データが組み立てられた後。返された配列がそのまま API レスポンスとして使われます |
| `admin.plugin.page.body` | filter | html, slug, page, tab | プラグインの管理画面ページが出力される前 |
| `admin.recovery.detail` | filter | payload, request, user | 復旧チケットの詳細が返される前 |
| `admin.settings.data` | filter | payload | サイト設定ページのデータ |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | サイト設定が保存された後 |
| `admin.shell.props` | filter | props, adminId | 管理画面 SPA の初回データ |
| `admin.site_health.tests` | filter | tests, context | サイト健全性テストの一覧 |
| `admin.user.created` | run | userId, adminId | 管理者が管理画面でアカウントを直接作成した後 |
| `admin.user.detail` | filter | payload, userId, user, admin | ユーザー詳細が返される前 |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | 管理画面でユーザーのグループが変更された後。`groups` は新しいグループ名のリスト、`oldGroups` は変更前のものです |
| `admin.user.role_changed` | run | userId, role, adminId | 管理者が管理者ロールを付与・取り消しした後 |
| `admin.user.status_changed` | run | userId, status, adminId | 管理者がアカウントを有効化・無効化した後 |
| `admin.users.data` | filter | data, admin | ユーザー一覧の全データが返される前 |
| `admin.users.filters` | filter | filters, context | ユーザー一覧のフィルターオプション |
| `admin.users.query` | filter | query, admin | ユーザー一覧のクエリ前（select / from / where / params / order / limit / offset） |
| `admin.users.rows` | filter | rows | ユーザー一覧が返される前 |
| `admin.users.sorts` | filter | sorts, context | ユーザー一覧の並べ替えオプション |

## 呼び出し箇所

### admin.apps.detail

- 種類: filter
- 引数: app, clientId
- タイミング: アプリ詳細が返される前
- 呼び出し箇所:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- 種類: filter
- 引数: apps
- タイミング: アプリ一覧が返される前
- 呼び出し箇所:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- 種類: filter
- 引数: cards, stats
- タイミング: ダッシュボードの統計カード
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- 種類: filter
- 引数: data, admin
- タイミング: ダッシュボードの全データが返される前
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- 種類: filter
- 引数: items, context
- タイミング: ダッシュボードのニュースカード
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- 種類: filter
- 引数: online
- タイミング: ダッシュボードのオンラインユーザー
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- 種類: filter
- 引数: rows
- タイミング: ダッシュボードの最近のアクティビティ
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- 種類: filter
- 引数: site
- タイミング: ダッシュボードのサイト情報ブロック
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- 種類: filter
- 引数: stats, context
- タイミング: ダッシュボードの統計が組み立てられた後（context.today はサイトのタイムゾーンにおける今日の 00:00 UTC）
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- 種類: filter
- 引数: rows
- タイミング: アクティビティログの一覧が返される前
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- 種類: filter
- 引数: items
- タイミング: 管理画面のサイドバーメニューが組み立てられた後
- 呼び出し箇所:
  - `src/Admin.php` (filter)

### admin.mounts.list

- 種類: filter
- 引数: mounts
- タイミング: マウントポイント一覧が返される前
- 呼び出し箇所:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- 種類: filter
- 引数: grid
- タイミング: 管理画面の「権限」ページの行列データが組み立てられた後。返された配列がそのまま API レスポンスとして使われます
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- 種類: filter
- 引数: html, slug, page, tab
- タイミング: プラグインの管理画面ページが出力される前
- 呼び出し箇所:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- 種類: filter
- 引数: payload, request, user
- タイミング: 復旧チケットの詳細が返される前
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- 種類: filter
- 引数: payload
- タイミング: サイト設定ページのデータ
- 呼び出し箇所:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- 種類: run
- 引数: policy, backend, adminId, apiEnabled
- タイミング: サイト設定が保存された後
- 呼び出し箇所:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- 種類: filter
- 引数: props, adminId
- タイミング: 管理画面 SPA の初回データ
- 呼び出し箇所:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- 種類: filter
- 引数: tests, context
- タイミング: サイト健全性テストの一覧
- 呼び出し箇所:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- 種類: run
- 引数: userId, adminId
- タイミング: 管理者が管理画面でアカウントを直接作成した後
- 呼び出し箇所:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- 種類: filter
- 引数: payload, userId, user, admin
- タイミング: ユーザー詳細が返される前
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- 種類: run
- 引数: userId, groups, oldGroups, actorId
- タイミング: 管理画面でユーザーのグループが変更された後。`groups` は新しいグループ名のリスト、`oldGroups` は変更前のものです
- 呼び出し箇所:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- 種類: run
- 引数: userId, role, adminId
- タイミング: 管理者が管理者ロールを付与・取り消しした後
- 呼び出し箇所:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- 種類: run
- 引数: userId, status, adminId
- タイミング: 管理者がアカウントを有効化・無効化した後
- 呼び出し箇所:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- 種類: filter
- 引数: data, admin
- タイミング: ユーザー一覧の全データが返される前
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- 種類: filter
- 引数: filters, context
- タイミング: ユーザー一覧のフィルターオプション
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- 種類: filter
- 引数: query, admin
- タイミング: ユーザー一覧のクエリ前（select / from / where / params / order / limit / offset）
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- 種類: filter
- 引数: rows
- タイミング: ユーザー一覧が返される前
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- 種類: filter
- 引数: sorts, context
- タイミング: ユーザー一覧の並べ替えオプション
- 呼び出し箇所:
  - `controllers/AdminController.php` (filter)

