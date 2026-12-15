<h1>ページとルーティング</h1>

プラグインが外部に URL を公開する方法は 3 通りあり、用途が異なります：

| 方法 | URL | 適している用途 |
| --- | --- | --- |
| 特殊ページ | `/special/<slug>` | 状態ページ、説明ページ、管理者向けの確認ページ |
| マウントポイント + ルート | 自分で決める。既定は `/example` | プラグインの正式な入口。サイト管理者がパスを変更する可能性がある |
| ルートのみ登録 | 固定パス | 内部 API、リソースの出力、コールバック URL |

## 特殊ページ

マニフェストに登録するだけでよく、ルートを書く必要はありません：

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

slug にはスラッシュを含められます。`"pages/allpages"` は `/special/pages/allpages` になり、プラグイン独自のプレフィックスは必要ありません。

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- 処理関数は **HTML 文字列**を返します。コアはそれを `templates/special.php` のシェルの中に埋め込みます（タイトルとパンくずリストはシェルが担当します）。
- `access` は `public`、`auth`、`admin`、または `can:bookmarks.manage`（複数の場合は `can:a|b`）です。`auth` は未ログインなら戻り先 URL 付きでログインページへ 302 します。`admin` は管理者以外もブロックします。`can:` はログイン済みで対応する権限を持つことを要求します。
- `styles` は追加スタイルシートの URL のリストで、ページの head に含まれます。スタイルファイル自体は、ルートまたはマウントポイントを使って自分で配信します。
- `title` は英語の原文のまま書き、レンダリング時に `t()` を通します。

特殊ページの利点は、何も管理する必要がないことです。URL は固定で、ナビゲーションの場所を取らず、シェルはサイトのスキンと一致します。**特殊ページで足りるなら、独自ルートを作らないでください。**

## マウントポイント + ルート

マウントポイントは「このプラグインがどの公開 URL を占めるか」を宣言します。サイト管理者は管理画面の「アクセスポイント」ページで確認・変更できます：

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

`config` は `config/plugins/<slug>.json` 内のキー名を指します。サイト管理者がパスを変更するとそのファイルに書き込まれ、プラグインが読み直します：

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` はプラグインが未インストールのとき `null` を返します。自分のサイト内で使うなら、既定値にフォールバックして構いません。

ルートは `boot` 内で登録し、パスは `basePath()` から取得します：

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### パスパラメータ

`{name}` は 1 つのセグメント（`/` を含まない）にマッチし、`{path:.*}` は複数セグメントにマッチします。パラメータは**名前**で処理関数に渡されます：

```php
final class Controller
{
    public function show(string $slug): void
    {
        // ...
    }

    public function asset(string $path): void
    {
        // ...
    }
}
```

名前は `{}` 内のものと完全に一致する必要があります。`$name` と書き、ルート側が `{slug}` だとパラメータエラーになります。

書き方は 2 通りあります：

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
Plugins::route('GET', $base . '/health', [Health::class, 'render']);
```

### ミドルウェア

3 番目の引数はミドルウェア配列です：

| 名前 | 効果 |
| --- | --- |
| `auth` | 未ログインを `/login` へ 302 リダイレクトし、戻り先の URL を付ける |
| `admin` | `auth` に加えて管理者であることを要求し、管理者以外は 403 |
| `can:<権限>` | 現在のユーザーがその権限を持つことを要求し、なければ 403。複数の場合は `can:a\|b` と書き、いずれか 1 つを満たせば通過します |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

POST の処理関数内では、CSRF を自分で検証する必要があります（`Csrf::verify()`）。ルーティング層では行いません。

## 2 つのグローバルなゲート

メール未検証と「リカバリーモード」という 2 つのゲートは、ルートより前に実行されます：

- メール未検証のアカウントは `/activate` へ 302 リダイレクトされます。プラグインのページはホワイトリストに含まれないため、**未検証のユーザーにページを提供しようとしないでください**。
- リカバリーモードが有効な間は通常ページがブロックされますが、プラグインの POST エンドポイントには引き続き到達できます。本当にブロックすべき場所は自分で判断してください：

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## ルートの順序

プラグインのルートはコアルート**より前に**登録されるため、同名の完全一致パスはコアに上書きされます。つまり：

- アドレスを上書きしたいと思っても、プラグインにはできません（これは意図的な仕様です）；
- 非常に広いワイルドカードルート（たとえば `/{path:.*}`）を定義すると、コアの URL をすべて横取りしてしまうので、やめましょう。

## 静的リソース

2 種類あります：

1. `assets/` ディレクトリ + `/plugin-assets/<slug>/<path>` — コアがすでに登録済みなので、スタイルを登録するだけで済みます：

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. 自分でルートを登録してファイルを配信する場合（権限チェックが必要なとき、またはファイルが `assets/` の外にあるとき）。コアの `/plugin-assets/` はホワイトリストの種類（css、js、画像、フォント、json）だけを配信し、パスは `assets/` の外に出せません。

詳細は [テンプレートとリソース](templates-and-assets.nomen) を参照してください。

## 完全な例

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<模板>', $数据, 'default')` はサイトの既定レイアウトを使います。プラグイン独自のレイアウトを持たせたい場合は、 `'@<slug>/<布局名>'` と書きます。スキン側から引き続き上書きできます。
