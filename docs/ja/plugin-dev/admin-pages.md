<h1>管理画面のページ</h1>

管理画面のシェルは Vue のシングルページアプリケーションで、プラグインのページは今も**サーバーが返す HTML**です。フロントエンドは `/api/admin/plugin/<slug>` から `{title, description, tabs, body}` を取得し、`body` をパネルに埋め込みます。つまりプラグインは Vue を知る必要がなく、HTML を出力するだけでよいのです。

## 登録

マニフェストに次のように書きます：

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

または `boot` にコードを書きます（同等）：

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| フィールド | 説明 |
| --- | --- |
| `title` | ページ名。英語の原文のまま書き、レンダリング時に `t()` を通す |
| `description` | ページ名の下の説明行。同じく `t()` を通す |
| `handler` | HTML 文字列を返す |
| `menu` | 文字列 = メニューの文字；`false` = メニューに入れず、`/admin/<slug>` から直接アクセスするだけ |
| `ability` | 省略可。ページの閲覧とデータエンドポイントの呼び出しに必要な権限（例：`bookmarks.manage`）。書かない場合は `admin.access` のみを要求します。メニュー、`/api/admin/plugin/<slug>`、コントローラーはすべてこれで制限されます |
| `group` | サイドバーのグループ名。書かなければコアのページと一緒に平たく並ぶ |
| `order` | 小さいほど前に来る。コアのページは 10～30 を使う |

slug に使えるのは `a-z`、`0-9`、ハイフンだけです。書き間違えるとログに 1 行残り、ページは登録されません。フォーム送信の POST エンドポイント用に自分でルートを登録する場合も、同じ権限ミドルウェアを付けてください。ページのエンドポイントだけを制限してはいけません。

## タブ

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

`tabs` がある場合、`handler` は使われません。フロントエンドは `?tab=<id>` を切り替えて JSON を引き直すので、各タブの handler は単独でレンダリングできなければなりません。

## フォーム

フォームに `data-admin-ajax` を付けると、送信は外側のシェルが引き受けます。フォームの `action` に POST し、成功するとパネルが自動で更新されます。

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- 先に確認ダイアログを出したい場合：`data-admin-confirm="Delete this bookmark?"`（文字はエスケープされるので、文言をそのまま書く）。
- 処理後に管理画面のページへ戻りたい場合：フォームに `<input type="hidden" name="_return" value="admin">` を入れ、コントローラー側で自分で判断する。
- **CSRF は必須**。`Csrf::field()` が隠しフィールドを出力するので、処理関数では `Csrf::verify()` を呼ぶ。
- `/admin/...` を指すリンクは SPA が引き受ける。外部リンクには `target="_blank"` を付ける。

## スタイル

管理画面にはクラスのセットが付属しているので、そのまま使い、別に書き写さないこと：

| クラス | 用途 |
| --- | --- |
| `a-card` | 白いカードのコンテナ |
| `a-table` | テーブル |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | ボタン |
| `a-input` / `a-select` / `a-textarea` | フォームのコントロール |
| `a-field` | ラベル + コントロールのラッパー |
| `a-tabs` | タブバー |
| `a-empty` | 空の状態 |

追加の CSS / JS が必要な場合：

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

どちらも管理画面のレイアウトでのみ出力されます。パスはサイトルートからの相対アドレスで、プラグインのディレクトリ基準ではありません。

## コアの管理ページを変更する

管理画面の各リストは `filter` を開いているので、プラグインはデータに何かを追加できます（コアのフィールドの意味は削除できません）：

| フック | 受け取るもの | 追加するもの |
| --- | --- | --- |
| `admin.menu.items` | サイドバーのメニュー項目 | 独自のメニュー項目（`pages` の登録表に入らない種類） |
| `admin.dashboard.stats` | 概要ページの統計数値 | サイトの基準に合わせて特殊アカウントを差し引く |
| `admin.dashboard.cards` | 概要ページの統計カード | プラグイン独自のカウントカード |
| `admin.dashboard.online` | オンラインのユーザー | オンラインリストをフィルタする |
| `admin.dashboard.recent_logs` | 最近のアクティビティ | 最近のログをフィルタする |
| `admin.dashboard.site` | 概要ページのサイト情報ブロック | 稼働状態やバージョンなどの補足 |
| `admin.dashboard.news` | 概要ページのニュースカード | プラグイン独自のお知らせ / 動向 |
| `admin.dashboard.data` | 概要のデータ一式 | 最後の受け皿：フィールドやページングを変更する |
| `admin.site_health.tests` | サイトヘルスチェックの一覧 | プラグイン独自のヘルスチェック |
| `admin.users.query` | ユーザーリストのクエリ | `where` / `from` / `order` を追加 |
| `admin.users.filters` | ユーザーリストのフィルタ項目 | フィルタ項目を追加 |
| `admin.users.sorts` | ユーザーリストの並び替え項目 | 並び替え方法を追加 |
| `admin.users.rows` | ユーザーリストの行 | 各ユーザーにデータを 1 列追加 |
| `admin.users.data` | ユーザーリストのデータ一式 | 最後の受け皿：フィールドやページングを変更する |
| `admin.user.detail` | ユーザー詳細の payload | 詳細ページにブロックを 1 つ追加 |
| `admin.apps.list` / `admin.apps.detail` | アプリの一覧 / 詳細 | 同上 |
| `admin.logs.rows` | アクティビティログの行 | 同上 |
| `admin.settings.data` | 設定ページのデータ | 設定ページにセクションを追加 |
| `admin.settings.saved` | 保存後の設定値 | それに応じて保存またはキャッシュをクリア |
| `admin.plugin.page.body` | プラグイン管理ページの HTML | 他のプラグインのページに何かを追加（あまり使わない） |

### ユーザーリストのクエリ

`admin.users.query` は `select`、`from`、`where`、`params`、`order`、`limit`、`offset` と `search` / `filter` / `sort` / `page` を受け取り、同じ構造を返します。`where` は SQL フラグメントの配列、`params` は名前付きプレースホルダーです。`from` と `order` はそのまま SQL に組み込まれるので、安全性はプラグイン自身が保証してください。関連テーブルでのフィルタは `EXISTS` を使い、1 対多の JOIN は避けてください。ページングの合計が重複します。フィルタ項目は `admin.users.filters` に追加し、クエリ内では `filter` に応じて対応する `where` を追加します。

### サイトヘルスチェックの形式

`admin.site_health.tests` に追加する各項目：

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` はプラグイン自身が翻訳します。コアは分類と表示だけを担当します。

概要ページのニュース項目（`admin.dashboard.news`）は `{id, title, date, url, priority, summary}` を使います。`priority` は `security` / `critical` / `normal` / `feature` のいずれかで、バッジの色にだけ影響します。

`admin.users.rows` にフィールドを追加するときは注意：**機密の値を入れないこと**。管理画面のリストは CSV にエクスポートされます。

## 完全な例

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

`save` のアドレスは `/admin/...` のページではなく、通常の POST ルートで、`boot` で登録します：

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

管理フォームの POST 先は任意のアドレスでかまいません。`data-admin-ajax` は JSON を返すことだけを要求します。
