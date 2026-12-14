<h1>リクエストが通る道のり</h1>

訪問者がリンクをクリックしてからブラウザが HTML を受け取るまでに、決まった十数ステップがある。「なぜここで効かないのか」「なぜ別のページに飛ばされるのか」を調べるとき、この順番で見直すほうが、あちこちに `var_dump` を仕込むより速い。

## 段階

| # | どこで | 何をする |
| --- | --- | --- |
| 1 | nginx | 静的ファイルはそのまま配信し、`try_files` が残りのリクエストを `public/index.php` に渡す |
| 2 | `public/index.php` | インストール済みかどうかを判定し、未インストールなら `/nomen-install/` に 302 |
| 3 | 同上 | `src/I18n.php` を読み込む。グローバルの `t()` はここで定義される |
| 4 | 同上 | セキュリティレスポンスヘッダを出力（nosniff / DENY / Referrer-Policy / CSP frame-ancestors） |
| 5 | `Session::start()` | Cookie を読み、セッションを復元し、`login_ttl` / `login_max_ttl` に基づいて更新するか判断 |
| 6 | `I18n::init()` | 言語を決定：`?lang` \> アカウントの設定 \> Cookie \> ブラウザ \> サイトの既定 |
| 7 | `Plugins::boot()` | `config/plugins.php` を読み、`requires` を検証し、autoload／フック／特別ページ／管理ページ／マウントポイントを登録してから、各プラグインの `boot` を呼ぶ |
| 8 | コアの `Nav::add()` など | コアのナビゲーションと管理メニューを登録 |
| 9 | 二つのゲート | メール未検証 → `/activate`；復旧モード → `/recovery/secure` |
| 10 | `new Router()` | プラグインのルートを先に登録し、コアのルートを後に登録する（同名ならコアが上書き）。管理ページのプラグインルートはコアより前 |
| 11 | `Router::dispatch()` | 完全一致 → パラメータ付き一致 → どちらも当たらなければ 404 |
| 12 | コントローラ | データベースを照会し、CSRF を検証し、データを準備 |
| 13 | `Response::view()` | `Skins::template()` がテンプレートを探す → `$content` にレンダリング → `Skins::layoutFile()` がレイアウトを探す → 出力 |
| 14 | `Url::filterHtml()` | URL 書き換えなしモードではサイト内リンクを書き換えてから、ブラウザに渡す |

## 二つのゲート（第 9 ステップ）

この二つはルーティングの**前**に実行されるので、プラグインのページもその管轄下にある。

**メール検証ゲート**：ログイン済みだが受信用アドレスを一つも検証していないアカウントは、アクティベーションのフロー自身のページ以外、すべて `/activate` に 302 する。 ホワイトリストは `/activate*`、`/logout`、`/settings/emails/verify*`。

二つの例外はブロックしない：

- `/nomen-api*`：サイト API はトークンで自分で権限を判定する。アクティベーションページに飛ばされるとプログラムからアクセスできなくなる。
- `/.well-known/openid-configuration` と `/oidc/*`：OIDC のディスカバリ文書と公開鍵は匿名で到達可能でなければならない。

**復旧モードゲート**：アカウントがセキュリティ修復フローに入ると、**ページ型の GET** はすべて `/recovery/secure` に引き戻され、通すのは `/recovery*`、`/2fa/*`、`/biometric/*`、`/settings/biometrics`、`/settings/emails/verify`、`/activate*`、`/logout`、`/captcha` だけ。 POST / AJAX はブロックしない——修復アクション自体が POST なので、ブロックするとインターフェースが使えなくなる。

プラグイン側でこの二つの状態を判定するには：

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在安全修复，插件自己的 POST 接口要不要拒？
}
```

## ルートの順序

```php
$router = new Router();

Plugins::applyRoutes($router);   // 插件路由
Admin::applyRoutes($router);     // 插件后台页的数据接口
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... 核心路由
```

プラグインのルートが先に登録されるが、後から登録されるコアが**同名の完全一致パス**で上書きする。つまり：

- プラグインは `/login`、`/oauth/*` のようなコアの入口を上書きできない——これは意図的；
- 逆に、プラグインは一本の非常に広いワイルドカードルートで大量のアドレスを横取りできる。そういうことはやらないこと。

## レンダリング

`Response::view('login', $data, 'default')`：

1. `Skins::template('login')`：現在のスキン → 既定スキン → コアの `templates/`。
1. `extract($data)` の後、テンプレートを `require` して `$content` にバッファする。
1. `Skins::layoutFile('default')`：現在のスキン → **既定スキン**（コアのフォールバックがないので、スキンは三つのレイアウトを必ず持つ）。
1. レイアウトをバッファして出力し、全体を `Url::filterHtml()` に通す——URL 書き換えなしモードでのみサイト内リンクを変更する。

`Response::viewPartial()` は最初と二番目のステップだけを実行し、レイアウトを被せずに文字列をそのまま返す。プラグインが自分用の断片を組み立てるときはこれを使う。

## フックはどのステップにあるか

| フック | タイミング |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | コントローラ内、セッション変更の前後 |
| `nav.items` | レイアウトが `Nav::items()` を呼ぶとき |
| `layout.head` / `layout.body.start` / `layout.body.end` | レイアウト描画時（スキンから呼ばれる） |
| `footer.links` / `footer.html` | `Footer::render()` |
| `homepage.sections` / `homepage.links` | ホームページの描画 |
| `admin.*` | `/api/admin/*` がデータを返す前 |
| `meta.tags` | head 内の meta の組み立てが終わった後 |

完全な一覧は [フックリファレンス](../hooks/index.nomen) を参照。

## 調査に使う順序

問題が出たらまずどのステップかを特定する：

| 現象 | だいたいどのステップ |
| --- | --- |
| ずっと `/activate` に 302 | 第 9 ステップのメールゲート |
| ずっと `/recovery/secure` に 302 | 第 9 ステップの復旧モード |
| 404 だがアドレスは正しい | 第 11 ステップで一致しない（プラグインルートが未登録？URL 書き換えが未設定？） |
| 500 でページがプレーンテキストだけ | `ErrorPage` のフォールバック。エラーログを見る |
| スタイルが読み込まれない | 第 1 ステップ（nginx が `/plugin-assets/` をブロック）または第 13 ステップ（リソース未登録） |
| サイト内リンクが全部 `?page=` になる | URL 書き換えなしモードが有効。正常 |
