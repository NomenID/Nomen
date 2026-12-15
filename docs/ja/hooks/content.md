# フック：コンテンツとサイト API

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成してください。手動で編集しても上書きされます。
>
> ソース：`docs-internal/docmeta/hooks.json` とコード内の `Hooks::filter` / `Hooks::emit` 呼び出し箇所

## このグループのフック

| フック | タイプ | パラメータ | タイミング |
|---|---|---|---|
| `activity.levels` | filter | levels | 活動ログの書き込み・表示の前；プラグインは「アクション名 => white|blue|amber|red」で独自の色を追加する |
| `api.request` | filter | params | `/nomen-api` のパラメータ（`$_GET` + `$_POST`）のマージと型フィルタの後、format / action の検証の前；パラメータを変更したり action で分岐したりできる |
| `api.response` | filter | data | `/nomen-api` の正常レスポンスが JSON にエンコードされる前；エラーレスポンス（`api.error`）はここを通らない |
| `api.siteinfo` | filter | info, siprops, params | `/nomen-api` の siteinfo が組み立てられた後 |
| `app.shell.props` | filter | props, userId, page | アプリケーション領域の SPA シェルが完全な props（viewer / brand / footerHtml / csrf / locales / page）を組み立てた後。`/api/app/*` と初回表示で共有され、`page` は現在のページの page / data 配列です。non-null を返すと props 全体が置き換わります |
| `asset.base_url` | filter | base, kind, config | `Assets::url()` がリソース種類の基底を決めるとき。`base` は `config/assets.php` と `asset.kinds` から計算した接頭辞（空文字列 = サイト相対パス）、`config` は読み込んだ設定配列です。非 null を返すと基底を上書きします |
| `asset.deleted` | run | kind, file, context | ローカルの古いファイルが実際に削除された後。現在はアバター変更時に発火し、`context` に user_id が入ります |
| `asset.kinds` | filter | kinds | アップロードリソース種類の表を読むとき。`kinds` は 種類 => サイト既定の接頭辞（既定は avatars / develops / recovery）。プラグインは種類の追加や接頭辞の変更ができます |
| `asset.stored` | run | kind, file, context | アップロードされたファイルが書き込まれた後。`file` は `/assets/<kind>/` からの相対パス（復旧添付は「リクエスト ID/ファイル名」）、`context` に由来情報が入ります（アバターは user_id / previous、復旧添付は request_id / name） |
| `asset.url` | filter | url, kind, path, context | アップロードリソースの URL を生成するとき（アバター、アプリ / ログインアイコン、アカウント復旧の添付ファイル）。`url` は組み立て済みの最終 URL、`kind` は `avatars` / `develops` / `recovery`、`path` は `/assets/<kind>/` からの相対パス、`context` に `base`（外部の接頭辞、空文字列はサイト相対）が入ります。非 null を返すと最終 URL を置き換えます |
| `bot.action` | filter | actions | このサイトの BotKey のアクション一覧が組み立てられた後；プラグインはアクションの登録・置き換え・削除ができる |
| `bot.action.approval` | filter | needs, action, key, input | アクションを承認プロセスに通すかどうかを決定する前；true を返すと承認を強制し、false なら直接実行する（destructive アクションも直接実行される） |
| `bot.approval.decide` | run | approval, approved | ユーザーが BotKey の承認を承認または拒否した後 |
| `bot.approval.ttl` | filter | seconds, key, scope, action | 承認イベントを生成するとき；有効期間を調整する。コアは 60〜3600 秒に制限している |
| `bot.clients` | filter | clients | 「OAuth クライアント → 発行可能なプラットフォーム」のマッピングを読み取るとき；プラグインはサイト設定を変更せずに独自のクライアントを追加できる |
| `bot.event` | run | event | BotKey イベントが書き込まれた後；`event` は生の配列（元のキーは含まれない） |
| `bot.key.create` | filter | plan, user, clientId | BotKey を作成する前；`plan` は name / platforms / expires_at / full_access を含む。プラグインは条件を厳しくしたり例外を投げて拒否したりできる。変更後もコアによる再検証が行われる |
| `bot.key.created` | run | key, user | BotKey がデータベースに書き込まれた後；`key` はデータベースの行（元のキーは含まれない）。プラグインはこの段階で通知や同期を行える |
| `bot.key.deleted` | run | key, userId | 失効済み・期限切れの BotKey が削除された後；活動ログと承認記録は残る |
| `bot.key.revoked` | run | key | BotKey が失効された後 |
| `bot.key.updated` | run | key, before, userId | BotKey の名前・プラットフォーム・権限の変更が完了した後；`before` は変更前の publicRow |
| `bot.resource.allowed` | filter | allowed, key, resource, audience | キーがリソースを操作できるかを検証するとき；sites 以外のリソース型（プロジェクト・リポジトリ・チャンネル）はこの拡張を使う |
| `bot.resources` | filter | items, audience, user, meta | 発行ページがプラットフォームのリソース一覧を組み立てるとき；配列（空でも可）を返すとプラグインが引き継ぎ、null を返した場合のみサイト設定の provider が使われる |
| `bot.scopes` | filter | audiences | BotKey の audience / scope カタログが組み立てられた後；プラグインはエコシステムのサイトの scope を追加したり、label / risk を変更したりできる |
| `bot.verify` | filter | result, key, client | リソースサイトの BotKey 検証レスポンスが組み立てられ、返される前；プラグインは判定を変更できる（IP 帯・リスクレベル） |
| `brand.data` | filter | data | `Brand::all()` が初めて `config/brand.php` を読み込んだ後。`data` はブランド設定の完全な配列で、配列を返すと置き換わります。フィルターは 1 回だけ実行され、キャッシュされます |
| `error.page` | filter | html, code, message, id | 独立したエラーページが HTML を生成した後、出力前（`ErrorPage::show()` / 未捕捉例外 / 致命的エラー）。`id` は 5xx の非デバッグモードでしかありません。文字列を返すとページの HTML 全体が置き換わります |
| `gate.check` | filter | allowed, ability, userId, context | `Gate::userCan()` がグループ判定を計算し終えた後；プラグインは判定を変更できる（IP 帯・サイトのスイッチによる）。ブール値を返して結果を上書きする |
| `gate.groups` | filter | groups, userId | `Gate::userGroups()` がデータベースのグループを読み終えた後、権限を判定する前。`groups` はグループ名のリスト（匿名は `*` のみ）で、プラグインは外部の情報源に応じてグループを追加・削除できます（企業 SSO マッピング、IP 帯による識別など）。配列を返すと置き換わります。不正なグループ名は無視されます |
| `http.headers` | filter | headers, kind | レスポンスを出力する前；`kind` は `view` / `json` / `redirect`。「名前 => 値」の配列を返す。値がさらに配列なら同名のヘッダーが複数送信される。ヘッダーの追加のみで、ステータスコードは変更しない |
| `login.methods` | filter | methods | ログインページがログイン方式を組み立てるとき；プラグインはエントリを返して独自のログイン方式を登録する（id / label 完成済みテキスト / url 入口 / logo 任意 / by プラグイン表示名）。ログインページは独立したオプションとして描画し、デフォルト方式に設定できる |
| `nomencode.cache.key` | filter | key, text, context | NomenCode の解析前；カスタムキャッシュキーを返す。デフォルトではディレクティブ表と本文のハッシュから生成される |
| `nomencode.cache.ttl` | filter | ttl, context | NomenCode の解析前；キャッシュ秒数を返す。0 は今回キャッシュしないことを意味する。`context` は呼び出し側から渡されたコンテキスト |
| `nomencode.directives` | filter | directives | NomenCode のディレクティブ表を組み立てるとき；`name => ['bare' => bool, 'strip' => bool]` または name のリストを返す。登録済みのディレクティブだけが解析される |
| `nomencode.functions` | filter | functions | NomenCode の関数表を組み立てるとき；`name => callable` を返す。プラグインはネイティブの `{name:arg|arg}` 関数を追加できる |
| `nomencode.link` | filter | url, target, context | ネイティブの内部リンク `{link:目标}` を解析するとき；URL 文字列を返す。null を返すと未解決（赤リンクとして描画される） |
| `nomencode.link.cache.key` | filter | key, target, context | 内部リンク解析のキャッシュキー；コンテキストが解析結果に影響する場合はそれをキーに加える |
| `nomencode.link.cache.ttl` | filter | ttl, target, context | 内部リンク解析のキャッシュ；秒数を返す。0 は今回キャッシュしないことを意味する |
| `nomencode.parse` | filter | parsed, context | NomenCode の解析完了後、またはキャッシュヒット後；`text` / `directives` 構造を返す。結果を書き換えることができる |
| `nomencode.render` | filter | html, context | NomenCode が HTML にレンダリングされた後、返される前；結果全体を変更できる |
| `nomencode.render.cache.key` | filter | key, text, context | NomenCode レンダリングのキャッシュキー；コンテキストが出力に影響する場合はそれをキーに加える |
| `nomencode.render.cache.ttl` | filter | ttl, context | NomenCode レンダリングのキャッシュ；秒数を返す。0 は今回キャッシュしないことを意味する |
| `nomencode.tags` | filter | tags | NomenCode のタグ表を組み立てるとき；`name => callable` を返す。プラグインはネイティブの `{name}...{/name}` タグを追加できる |
| `nomencode.template` | filter | template, name, context | `{{名称|参数}}` を展開するときにテンプレート本文を取得する；引数はテンプレート名とコンテキスト。文字列を返すと本文ソースになり、null を返すとテンプレートが存在しない（原文が保持される） |
| `nomencode.template.signature` | filter | signature | テンプレート本文が変わった後に古い解析・レンダリングキャッシュを無効化する；現在のテンプレートのバージョンを表す文字列を返す |
| `pages.admin.editor.extras` | filter | html, page | Pages プラグインの管理画面の Markdown エディタの下。戻り値はそのまま出力され、エディタに追加のフォーム断片を加えるために使う |
| `pages.content.before_save` | filter | data, existing, isNew | Pages プラグインがデータベースに書き込む前。フィールドを変更できる |
| `pages.content.deleted` | run | pageId, page, userId | Pages プラグインの削除前 |
| `pages.content.saved` | run | pageId, data, isNew, userId | Pages プラグインの保存後 |
| `permissions.changed` | run | event, context | 権限ルール / ロール適用 / カスタムグループ / ユーザーグループ所属の変更がデータベースに保存された後。`event` は `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups` で、`context` には group、ability、allowed、label、user_id、actor_id など対応する項目が入ります。プラグインはこれを使ってキャッシュを消去したり外部システムと同期できます |
| `plugin.disabled` | run | slug, manifest | プラグインの無効化が完了し、enabled リストが書き戻された後；データと設定はまだ残っている |
| `plugin.enabled` | run | slug, manifest, firstTime | プラグインの有効化が完了し、enabled リストが書き戻された後；`firstTime` は初回インストールかどうかを示す |
| `plugin.installed` | run | slug, manifest | プラグインが初めて有効化され、install コールバックが実行された後（`plugins enable`；毎回のリクエストではない） |
| `plugin.settings.saved` | run | slug, changed, before | プラグイン設定の書き込みが成功した後；`changed` は実際に変わったキーのみを含み、`before` は保存前の完全な値 |
| `plugin.uninstalled` | run | slug, purge | プラグインのアンインストール後；`purge` が true の場合はこのサイトの設定ファイルが削除されたことを意味する |
| `plugin.upgraded` | run | slug, from, to, manifest | プラグインのバージョン番号が変わり、マイグレーションと upgrade コールバックが実行された後（`plugins upgrade`） |
| `recovery.review.pre` | filter | screen, context | 管理者が復旧チケットを審査するとき（承認・拒否・リンク再送）にアクションを実行する前；`context` には action（`approve` / `reject` / `resend`）、request、user、admin_id、admin_username、note、ip、user_agent がある |
| `recovery.submit.pre` | filter | screen, context | 復旧申し立てをデータベースに書き込み、通知を送る前；`context` には user_id、username、account_email、contact_email、description、birth_match / gender_match、attachments、ip、user_agent がある。block すると申し立てページに戻り、入力済みの内容は保持される |
| `response.html` | filter | html, layout | ページレイアウトの描画完了後、`Url::filterHtml` の後、出力の前。解析スクリプトの注入や全サイトのリンク変更など、ページ全体の処理に適している |
| `response.json` | filter | data, status, context | `Response::json()` がエンコードして出力する前。Response を通るすべての JSON エンドポイント（/api/app/*、管理画面のエンドポイント、アップロード応答、確認コードを含む）がここを通ります。`context` は method / path / ajax です。non-null を返すと応答データが置き換わり、ステータスコードはここでは変更しません |
| `response.minify` | filter | enabled, layout | ページ HTML を出力する前；false を返すとタグ間の空白とインデントの圧縮をスキップする。`pre` / `textarea` / `script` / `style` 内の内容は影響を受けない |
| `response.redirect` | filter | url, status, context | `Response::redirect()` が Location ヘッダーを送る前。`url` はすでに `Url::to()` を通っており、`context` は method / path / ajax です。空でない文字列を返すと最終的なリダイレクト先が置き換わります |
| `robots.txt` | filter | body | `/robots.txt` を出力する前；完全な本文を返す |
| `schedule.budget` | filter | budget | `schedule run` の開始時；このハートビートが占有できる秒数を返す。下限は 5 秒 |
| `schedule.enqueued` | run | id, payload, dueAt, rowId | `Schedule::soon()` がタスクをキューテーブルに書き込んだ後；`rowId` はキューの行 id |
| `schedule.handlers` | filter | handlers | 一回限りのキュータスクを実行する前；`id => callable(payload)` を返す。登録済みのタスクだけが `Schedule::soon()` で次の 1 分に予約できる |
| `schedule.run.after` | run | lines | `schedule run` の終了時；`lines` は今回出力するログ行 |
| `schedule.run.before` | run | budget | `schedule run` の開始時、タスクを実行する前；`budget` は今回の時間予算 |
| `schedule.task.after` | run | id, source, status, error, seconds | 通常タスクまたはキュータスクの実行後；`status` は `ok` / `skipped` / `error` |
| `schedule.task.before` | run | id, source, payload | 通常タスクまたはキュータスクの実行前；`source` は `task` / `queue`。false を返すとこのタスクをスキップする |
| `schedule.tasks` | filter | tasks | 定期タスク一覧を組み立てるとき（`schedule run`・管理画面の設定ページ）；エントリを返してプラグイン独自のタスクを登録する。id は `slug.name`、間隔は `every`（秒）または `daily_at`（HH:MM）、`run` はコールバック |
| `site.settings.get` | filter | value, key, default | `Settings::get()` が 1 つのサイト設定を読むとき。`value` はデータベースの値または既定値、`key` は設定名、`default` は渡された既定値です。non-null を返すと結果が置き換わります |
| `sitemap.xml` | filter | xml | `/sitemap.xml` を出力する前；完全な XML を返す |
| `sudo.commands` | filter | commands, actorId | sudo ターミナルのコマンド表を組み立てるとき（管理画面のターミナル・`php bin/nomen sudo`）；「コマンド名 => テーブル項目」を返して独自のコマンドを追加する。項目の `run` は `(Commander $shell, array $args, array $flags)`、`actorId` は現在のアカウント |
| `update.completed` | run | from, to, info | 自動更新が成功した後の最初の通常サイトリクエスト（プラグインは新しいコードで起動済み）；更新プロセス内では発火せず、1 回の更新につき 1 回だけ発火する |
| `update.preflight` | filter | reason, offer, current | 自動更新がパッケージをダウンロードして検証した後、ファイルを上書きする前；空でない文字列を返すと今回の更新を中止する（この時点ではプラグインはまだ旧コードで、ファイルもデータベースも完全なため、中止しても安全） |
| `upload.allowed_mimes` | filter | mimes, kind, context | アップロードが実際の MIME を検証する前（アバター kind=avatars、アプリ / ログインアイコン kind=develops、復旧添付 kind=recovery）。許可する MIME の配列を返します。空配列または配列以外は既定として扱われます |
| `upload.max_bytes` | filter | bytes, kind, context | アップロードファイルサイズの上限チェック前。`bytes` は既定 / 設定された上限（アバターとアイコンは 2MB、復旧添付は `config/recovery.php` を読みます）。正の整数を返すと上書きされます。0 や数値以外は既定として扱われます |
| `view.data` | filter | data, template, layout | `Response::view()` がテンプレートを描画する前。`data` はテンプレート変数の配列で、追加・削除・変更できます。戻り値が配列でない場合は元のデータで描画します |

## 発火点

### activity.levels

- タイプ：filter
- パラメータ：levels
- タイミング：活動ログの書き込み・表示の前；プラグインは「アクション名 => white|blue|amber|red」で独自の色を追加する
- 発火点：
  - `src/ActivityLog.php`（filter）

### api.request

- タイプ：filter
- パラメータ：params
- タイミング：`/nomen-api` のパラメータ（`$_GET` + `$_POST`）のマージと型フィルタの後、format / action の検証の前；パラメータを変更したり action で分岐したりできる
- 発火点：
  - `src/Api.php`（filter）

### api.response

- タイプ：filter
- パラメータ：data
- タイミング：`/nomen-api` の正常レスポンスが JSON にエンコードされる前；エラーレスポンス（`api.error`）はここを通らない
- 発火点：
  - `src/Api.php`（filter）

### api.siteinfo

- タイプ：filter
- パラメータ：info, siprops, params
- タイミング：`/nomen-api` の siteinfo が組み立てられた後
- 発火点：
  - `src/Api/Core.php`（filter）

### app.shell.props

- タイプ：filter
- パラメータ：props, userId, page
- タイミング：アプリケーション領域の SPA シェルが完全な props（viewer / brand / footerHtml / csrf / locales / page）を組み立てた後。`/api/app/*` と初回表示で共有され、`page` は現在のページの page / data 配列です。non-null を返すと props 全体が置き換わります
- 発火点：
  - `src/AppData.php`（filter）

### asset.base_url

- タイプ：filter
- パラメータ：base, kind, config
- タイミング：`Assets::url()` がリソース種類の基底を決めるとき。`base` は `config/assets.php` と `asset.kinds` から計算した接頭辞（空文字列 = サイト相対パス）、`config` は読み込んだ設定配列です。非 null を返すと基底を上書きします
- 発火点：
  - `src/Assets.php`（filter）

### asset.deleted

- タイプ：run
- パラメータ：kind, file, context
- タイミング：ローカルの古いファイルが実際に削除された後。現在はアバター変更時に発火し、`context` に user_id が入ります
- 発火点：
  - `src/Assets.php`（run）

### asset.kinds

- タイプ：filter
- パラメータ：kinds
- タイミング：アップロードリソース種類の表を読むとき。`kinds` は 種類 => サイト既定の接頭辞（既定は avatars / develops / recovery）。プラグインは種類の追加や接頭辞の変更ができます
- 発火点：
  - `src/Assets.php`（filter）

### asset.stored

- タイプ：run
- パラメータ：kind, file, context
- タイミング：アップロードされたファイルが書き込まれた後。`file` は `/assets/<kind>/` からの相対パス（復旧添付は「リクエスト ID/ファイル名」）、`context` に由来情報が入ります（アバターは user_id / previous、復旧添付は request_id / name）
- 発火点：
  - `src/Assets.php`（run）

### asset.url

- タイプ：filter
- パラメータ：url, kind, path, context
- タイミング：アップロードリソースの URL を生成するとき（アバター、アプリ / ログインアイコン、アカウント復旧の添付ファイル）。`url` は組み立て済みの最終 URL、`kind` は `avatars` / `develops` / `recovery`、`path` は `/assets/<kind>/` からの相対パス、`context` に `base`（外部の接頭辞、空文字列はサイト相対）が入ります。非 null を返すと最終 URL を置き換えます
- 発火点：
  - `src/Assets.php`（filter）

### bot.action

- タイプ：filter
- パラメータ：actions
- タイミング：このサイトの BotKey のアクション一覧が組み立てられた後；プラグインはアクションの登録・置き換え・削除ができる
- 発火点：
  - `src/BotActions.php`（filter）

### bot.action.approval

- タイプ：filter
- パラメータ：needs, action, key, input
- タイミング：アクションを承認プロセスに通すかどうかを決定する前；true を返すと承認を強制し、false なら直接実行する（destructive アクションも直接実行される）
- 発火点：
  - `src/BotActions.php`（filter，2 箇所）

### bot.approval.decide

- タイプ：run
- パラメータ：approval, approved
- タイミング：ユーザーが BotKey の承認を承認または拒否した後
- 発火点：
  - `src/BotApprovals.php`（run）

### bot.approval.ttl

- タイプ：filter
- パラメータ：seconds, key, scope, action
- タイミング：承認イベントを生成するとき；有効期間を調整する。コアは 60〜3600 秒に制限している
- 発火点：
  - `src/BotApprovals.php`（filter）

### bot.clients

- タイプ：filter
- パラメータ：clients
- タイミング：「OAuth クライアント → 発行可能なプラットフォーム」のマッピングを読み取るとき；プラグインはサイト設定を変更せずに独自のクライアントを追加できる
- 発火点：
  - `src/BotScopes.php`（filter）

### bot.event

- タイプ：run
- パラメータ：event
- タイミング：BotKey イベントが書き込まれた後；`event` は生の配列（元のキーは含まれない）
- 発火点：
  - `src/BotEvents.php`（run）

### bot.key.create

- タイプ：filter
- パラメータ：plan, user, clientId
- タイミング：BotKey を作成する前；`plan` は name / platforms / expires_at / full_access を含む。プラグインは条件を厳しくしたり例外を投げて拒否したりできる。変更後もコアによる再検証が行われる
- 発火点：
  - `src/BotKeys.php`（filter）

### bot.key.created

- タイプ：run
- パラメータ：key, user
- タイミング：BotKey がデータベースに書き込まれた後；`key` はデータベースの行（元のキーは含まれない）。プラグインはこの段階で通知や同期を行える
- 発火点：
  - `src/BotKeys.php`（run）

### bot.key.deleted

- タイプ：run
- パラメータ：key, userId
- タイミング：失効済み・期限切れの BotKey が削除された後；活動ログと承認記録は残る
- 発火点：
  - `src/BotKeys.php`（run）

### bot.key.revoked

- タイプ：run
- パラメータ：key
- タイミング：BotKey が失効された後
- 発火点：
  - `src/BotKeys.php`（run）

### bot.key.updated

- タイプ：run
- パラメータ：key, before, userId
- タイミング：BotKey の名前・プラットフォーム・権限の変更が完了した後；`before` は変更前の publicRow
- 発火点：
  - `src/BotKeys.php`（run）

### bot.resource.allowed

- タイプ：filter
- パラメータ：allowed, key, resource, audience
- タイミング：キーがリソースを操作できるかを検証するとき；sites 以外のリソース型（プロジェクト・リポジトリ・チャンネル）はこの拡張を使う
- 発火点：
  - `src/BotScopes.php`（filter）

### bot.resources

- タイプ：filter
- パラメータ：items, audience, user, meta
- タイミング：発行ページがプラットフォームのリソース一覧を組み立てるとき；配列（空でも可）を返すとプラグインが引き継ぎ、null を返した場合のみサイト設定の provider が使われる
- 発火点：
  - `src/BotScopes.php`（filter）

### bot.scopes

- タイプ：filter
- パラメータ：audiences
- タイミング：BotKey の audience / scope カタログが組み立てられた後；プラグインはエコシステムのサイトの scope を追加したり、label / risk を変更したりできる
- 発火点：
  - `src/BotScopes.php`（filter）

### bot.verify

- タイプ：filter
- パラメータ：result, key, client
- タイミング：リソースサイトの BotKey 検証レスポンスが組み立てられ、返される前；プラグインは判定を変更できる（IP 帯・リスクレベル）
- 発火点：
  - `controllers/BotApiController.php`（filter）

### brand.data

- タイプ：filter
- パラメータ：data
- タイミング：`Brand::all()` が初めて `config/brand.php` を読み込んだ後。`data` はブランド設定の完全な配列で、配列を返すと置き換わります。フィルターは 1 回だけ実行され、キャッシュされます
- 発火点：
  - `src/Brand.php`（filter）

### error.page

- タイプ：filter
- パラメータ：html, code, message, id
- タイミング：独立したエラーページが HTML を生成した後、出力前（`ErrorPage::show()` / 未捕捉例外 / 致命的エラー）。`id` は 5xx の非デバッグモードでしかありません。文字列を返すとページの HTML 全体が置き換わります
- 発火点：
  - `src/ErrorPage.php`（filter）

### gate.check

- タイプ：filter
- パラメータ：allowed, ability, userId, context
- タイミング：`Gate::userCan()` がグループ判定を計算し終えた後；プラグインは判定を変更できる（IP 帯・サイトのスイッチによる）。ブール値を返して結果を上書きする
- 発火点：
  - `src/Gate.php`（filter）

### gate.groups

- タイプ：filter
- パラメータ：groups, userId
- タイミング：`Gate::userGroups()` がデータベースのグループを読み終えた後、権限を判定する前。`groups` はグループ名のリスト（匿名は `*` のみ）で、プラグインは外部の情報源に応じてグループを追加・削除できます（企業 SSO マッピング、IP 帯による識別など）。配列を返すと置き換わります。不正なグループ名は無視されます
- 発火点：
  - `src/Gate.php`（filter）

### http.headers

- タイプ：filter
- パラメータ：headers, kind
- タイミング：レスポンスを出力する前；`kind` は `view` / `json` / `redirect`。「名前 => 値」の配列を返す。値がさらに配列なら同名のヘッダーが複数送信される。ヘッダーの追加のみで、ステータスコードは変更しない
- 発火点：
  - `src/Response.php`（filter）

### login.methods

- タイプ：filter
- パラメータ：methods
- タイミング：ログインページがログイン方式を組み立てるとき；プラグインはエントリを返して独自のログイン方式を登録する（id / label 完成済みテキスト / url 入口 / logo 任意 / by プラグイン表示名）。ログインページは独立したオプションとして描画し、デフォルト方式に設定できる
- 発火点：
  - `src/LoginMethods.php`（filter）

### nomencode.cache.key

- タイプ：filter
- パラメータ：key, text, context
- タイミング：NomenCode の解析前；カスタムキャッシュキーを返す。デフォルトではディレクティブ表と本文のハッシュから生成される
- 発火点：
  - `src/NomenCode.php`（filter）

### nomencode.cache.ttl

- タイプ：filter
- パラメータ：ttl, context
- タイミング：NomenCode の解析前；キャッシュ秒数を返す。0 は今回キャッシュしないことを意味する。`context` は呼び出し側から渡されたコンテキスト
- 発火点：
  - `src/NomenCode.php`（filter）

### nomencode.directives

- タイプ：filter
- パラメータ：directives
- タイミング：NomenCode のディレクティブ表を組み立てるとき；`name => ['bare' => bool, 'strip' => bool]` または name のリストを返す。登録済みのディレクティブだけが解析される
- 発火点：
  - `src/NomenCode.php`（filter）

### nomencode.functions

- タイプ：filter
- パラメータ：functions
- タイミング：NomenCode の関数表を組み立てるとき；`name => callable` を返す。プラグインはネイティブの `{name:arg|arg}` 関数を追加できる
- 発火点：
  - `src/NomenCode.php`（filter）

### nomencode.link

- タイプ：filter
- パラメータ：url, target, context
- タイミング：ネイティブの内部リンク `{link:目标}` を解析するとき；URL 文字列を返す。null を返すと未解決（赤リンクとして描画される）
- 発火点：
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.key

- タイプ：filter
- パラメータ：key, target, context
- タイミング：内部リンク解析のキャッシュキー；コンテキストが解析結果に影響する場合はそれをキーに加える
- 発火点：
  - `src/NomenCode.php`（filter）

### nomencode.link.cache.ttl

- タイプ：filter
- パラメータ：ttl, target, context
- タイミング：内部リンク解析のキャッシュ；秒数を返す。0 は今回キャッシュしないことを意味する
- 発火点：
  - `src/NomenCode.php`（filter）

### nomencode.parse

- タイプ：filter
- パラメータ：parsed, context
- タイミング：NomenCode の解析完了後、またはキャッシュヒット後；`text` / `directives` 構造を返す。結果を書き換えることができる
- 発火点：
  - `src/NomenCode.php`（filter）

### nomencode.render

- タイプ：filter
- パラメータ：html, context
- タイミング：NomenCode が HTML にレンダリングされた後、返される前；結果全体を変更できる
- 発火点：
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.key

- タイプ：filter
- パラメータ：key, text, context
- タイミング：NomenCode レンダリングのキャッシュキー；コンテキストが出力に影響する場合はそれをキーに加える
- 発火点：
  - `src/NomenCode.php`（filter）

### nomencode.render.cache.ttl

- タイプ：filter
- パラメータ：ttl, context
- タイミング：NomenCode レンダリングのキャッシュ；秒数を返す。0 は今回キャッシュしないことを意味する
- 発火点：
  - `src/NomenCode.php`（filter）

### nomencode.tags

- タイプ：filter
- パラメータ：tags
- タイミング：NomenCode のタグ表を組み立てるとき；`name => callable` を返す。プラグインはネイティブの `{name}...{/name}` タグを追加できる
- 発火点：
  - `src/NomenCode.php`（filter）

### nomencode.template

- タイプ：filter
- パラメータ：template, name, context
- タイミング：`{{名称|参数}}` を展開するときにテンプレート本文を取得する；引数はテンプレート名とコンテキスト。文字列を返すと本文ソースになり、null を返すとテンプレートが存在しない（原文が保持される）
- 発火点：
  - `src/NomenCode/Templates.php`（filter）

### nomencode.template.signature

- タイプ：filter
- パラメータ：signature
- タイミング：テンプレート本文が変わった後に古い解析・レンダリングキャッシュを無効化する；現在のテンプレートのバージョンを表す文字列を返す
- 発火点：
  - `src/NomenCode.php`（filter）

### pages.admin.editor.extras

- タイプ：filter
- パラメータ：html, page
- タイミング：Pages プラグインの管理画面の Markdown エディタの下。戻り値はそのまま出力され、エディタに追加のフォーム断片を加えるために使う
- 注：Pages プラグイン自身のフックで、コアは発火しない。Pages が有効でないとこのフックは存在しない。
- 発火点：Pages プラグイン側で発火する。ソースコードはそのプラグイン自身のリポジトリにある

### pages.content.before_save

- タイプ：filter
- パラメータ：data, existing, isNew
- タイミング：Pages プラグインがデータベースに書き込む前。フィールドを変更できる
- 発火点：Pages プラグイン側で発火する。ソースコードはそのプラグイン自身のリポジトリにある

### pages.content.deleted

- タイプ：run
- パラメータ：pageId, page, userId
- タイミング：Pages プラグインの削除前
- 発火点：Pages プラグイン側で発火する。ソースコードはそのプラグイン自身のリポジトリにある

### pages.content.saved

- タイプ：run
- パラメータ：pageId, data, isNew, userId
- タイミング：Pages プラグインの保存後
- 発火点：Pages プラグイン側で発火する。ソースコードはそのプラグイン自身のリポジトリにある

### permissions.changed

- タイプ：run
- パラメータ：event, context
- タイミング：権限ルール / ロール適用 / カスタムグループ / ユーザーグループ所属の変更がデータベースに保存された後。`event` は `rule` / `role` / `group.create` / `group.update` / `group.delete` / `user.groups` で、`context` には group、ability、allowed、label、user_id、actor_id など対応する項目が入ります。プラグインはこれを使ってキャッシュを消去したり外部システムと同期できます
- 発火点：
  - `src/Permissions.php`（run，8 箇所）

### plugin.disabled

- タイプ：run
- パラメータ：slug, manifest
- タイミング：プラグインの無効化が完了し、enabled リストが書き戻された後；データと設定はまだ残っている
- 発火点：
  - `src/PluginLifecycle.php`（run）

### plugin.enabled

- タイプ：run
- パラメータ：slug, manifest, firstTime
- タイミング：プラグインの有効化が完了し、enabled リストが書き戻された後；`firstTime` は初回インストールかどうかを示す
- 発火点：
  - `src/PluginLifecycle.php`（run）

### plugin.installed

- タイプ：run
- パラメータ：slug, manifest
- タイミング：プラグインが初めて有効化され、install コールバックが実行された後（`plugins enable`；毎回のリクエストではない）
- 発火点：
  - `src/PluginLifecycle.php`（run）

### plugin.settings.saved

- タイプ：run
- パラメータ：slug, changed, before
- タイミング：プラグイン設定の書き込みが成功した後；`changed` は実際に変わったキーのみを含み、`before` は保存前の完全な値
- 発火点：
  - `src/PluginSettings.php`（run）

### plugin.uninstalled

- タイプ：run
- パラメータ：slug, purge
- タイミング：プラグインのアンインストール後；`purge` が true の場合はこのサイトの設定ファイルが削除されたことを意味する
- 発火点：
  - `src/PluginLifecycle.php`（run）

### plugin.upgraded

- タイプ：run
- パラメータ：slug, from, to, manifest
- タイミング：プラグインのバージョン番号が変わり、マイグレーションと upgrade コールバックが実行された後（`plugins upgrade`）
- 発火点：
  - `src/PluginLifecycle.php`（run）

### recovery.review.pre

- タイプ：filter
- パラメータ：screen, context
- タイミング：管理者が復旧チケットを審査するとき（承認・拒否・リンク再送）にアクションを実行する前；`context` には action（`approve` / `reject` / `resend`）、request、user、admin_id、admin_username、note、ip、user_agent がある
- 発火点：
  - `controllers/AdminController.php`（filter）

### recovery.submit.pre

- タイプ：filter
- パラメータ：screen, context
- タイミング：復旧申し立てをデータベースに書き込み、通知を送る前；`context` には user_id、username、account_email、contact_email、description、birth_match / gender_match、attachments、ip、user_agent がある。block すると申し立てページに戻り、入力済みの内容は保持される
- 発火点：
  - `controllers/RecoveryController.php`（filter）

### response.html

- タイプ：filter
- パラメータ：html, layout
- タイミング：ページレイアウトの描画完了後、`Url::filterHtml` の後、出力の前。解析スクリプトの注入や全サイトのリンク変更など、ページ全体の処理に適している
- 発火点：
  - `src/Response.php`（filter）

### response.json

- タイプ：filter
- パラメータ：data, status, context
- タイミング：`Response::json()` がエンコードして出力する前。Response を通るすべての JSON エンドポイント（/api/app/*、管理画面のエンドポイント、アップロード応答、確認コードを含む）がここを通ります。`context` は method / path / ajax です。non-null を返すと応答データが置き換わり、ステータスコードはここでは変更しません
- 発火点：
  - `src/Response.php`（filter）

### response.minify

- タイプ：filter
- パラメータ：enabled, layout
- タイミング：ページ HTML を出力する前；false を返すとタグ間の空白とインデントの圧縮をスキップする。`pre` / `textarea` / `script` / `style` 内の内容は影響を受けない
- 発火点：
  - `src/Response.php`（filter）

### response.redirect

- タイプ：filter
- パラメータ：url, status, context
- タイミング：`Response::redirect()` が Location ヘッダーを送る前。`url` はすでに `Url::to()` を通っており、`context` は method / path / ajax です。空でない文字列を返すと最終的なリダイレクト先が置き換わります
- 発火点：
  - `src/Response.php`（filter）

### robots.txt

- タイプ：filter
- パラメータ：body
- タイミング：`/robots.txt` を出力する前；完全な本文を返す
- 発火点：
  - `public/index.php`（filter）

### schedule.budget

- タイプ：filter
- パラメータ：budget
- タイミング：`schedule run` の開始時；このハートビートが占有できる秒数を返す。下限は 5 秒
- 発火点：
  - `src/Schedule.php`（filter）

### schedule.enqueued

- タイプ：run
- パラメータ：id, payload, dueAt, rowId
- タイミング：`Schedule::soon()` がタスクをキューテーブルに書き込んだ後；`rowId` はキューの行 id
- 発火点：
  - `src/Schedule.php`（run）

### schedule.handlers

- タイプ：filter
- パラメータ：handlers
- タイミング：一回限りのキュータスクを実行する前；`id => callable(payload)` を返す。登録済みのタスクだけが `Schedule::soon()` で次の 1 分に予約できる
- 発火点：
  - `src/Schedule.php`（filter）

### schedule.run.after

- タイプ：run
- パラメータ：lines
- タイミング：`schedule run` の終了時；`lines` は今回出力するログ行
- 発火点：
  - `src/Schedule.php`（run）

### schedule.run.before

- タイプ：run
- パラメータ：budget
- タイミング：`schedule run` の開始時、タスクを実行する前；`budget` は今回の時間予算
- 発火点：
  - `src/Schedule.php`（run）

### schedule.task.after

- タイプ：run
- パラメータ：id, source, status, error, seconds
- タイミング：通常タスクまたはキュータスクの実行後；`status` は `ok` / `skipped` / `error`
- 発火点：
  - `src/Schedule.php`（run，2 箇所）

### schedule.task.before

- タイプ：run
- パラメータ：id, source, payload
- タイミング：通常タスクまたはキュータスクの実行前；`source` は `task` / `queue`。false を返すとこのタスクをスキップする
- 発火点：
  - `src/Schedule.php`（run，2 箇所）

### schedule.tasks

- タイプ：filter
- パラメータ：tasks
- タイミング：定期タスク一覧を組み立てるとき（`schedule run`・管理画面の設定ページ）；エントリを返してプラグイン独自のタスクを登録する。id は `slug.name`、間隔は `every`（秒）または `daily_at`（HH:MM）、`run` はコールバック
- 発火点：
  - `src/Schedule.php`（filter）

### site.settings.get

- タイプ：filter
- パラメータ：value, key, default
- タイミング：`Settings::get()` が 1 つのサイト設定を読むとき。`value` はデータベースの値または既定値、`key` は設定名、`default` は渡された既定値です。non-null を返すと結果が置き換わります
- 発火点：
  - `src/Settings.php`（filter）

### sitemap.xml

- タイプ：filter
- パラメータ：xml
- タイミング：`/sitemap.xml` を出力する前；完全な XML を返す
- 発火点：
  - `public/index.php`（filter）

### sudo.commands

- タイプ：filter
- パラメータ：commands, actorId
- タイミング：sudo ターミナルのコマンド表を組み立てるとき（管理画面のターミナル・`php bin/nomen sudo`）；「コマンド名 => テーブル項目」を返して独自のコマンドを追加する。項目の `run` は `(Commander $shell, array $args, array $flags)`、`actorId` は現在のアカウント
- 発火点：
  - `src/Sudo/Commands.php`（filter）

### update.completed

- タイプ：run
- パラメータ：from, to, info
- タイミング：自動更新が成功した後の最初の通常サイトリクエスト（プラグインは新しいコードで起動済み）；更新プロセス内では発火せず、1 回の更新につき 1 回だけ発火する
- 発火点：
  - `src/AutoUpdate.php`（run）

### update.preflight

- タイプ：filter
- パラメータ：reason, offer, current
- タイミング：自動更新がパッケージをダウンロードして検証した後、ファイルを上書きする前；空でない文字列を返すと今回の更新を中止する（この時点ではプラグインはまだ旧コードで、ファイルもデータベースも完全なため、中止しても安全）
- 発火点：
  - `src/AutoUpdate.php`（filter）

### upload.allowed_mimes

- タイプ：filter
- パラメータ：mimes, kind, context
- タイミング：アップロードが実際の MIME を検証する前（アバター kind=avatars、アプリ / ログインアイコン kind=develops、復旧添付 kind=recovery）。許可する MIME の配列を返します。空配列または配列以外は既定として扱われます
- 発火点：
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### upload.max_bytes

- タイプ：filter
- パラメータ：bytes, kind, context
- タイミング：アップロードファイルサイズの上限チェック前。`bytes` は既定 / 設定された上限（アバターとアイコンは 2MB、復旧添付は `config/recovery.php` を読みます）。正の整数を返すと上書きされます。0 や数値以外は既定として扱われます
- 発火点：
  - `src/IconUpload.php`（filter）
  - `controllers/DashboardController.php`（filter）
  - `controllers/RecoveryController.php`（filter）

### view.data

- タイプ：filter
- パラメータ：data, template, layout
- タイミング：`Response::view()` がテンプレートを描画する前。`data` はテンプレート変数の配列で、追加・削除・変更できます。戻り値が配列でない場合は元のデータで描画します
- 発火点：
  - `src/Response.php`（filter）
