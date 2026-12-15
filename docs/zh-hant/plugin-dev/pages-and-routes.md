<h1>頁面與路由</h1>

外掛對外提供地址有三種方式，用途不同：

| 方式 | 地址 | 適合 |
| --- | --- | --- |
| 特殊頁 | `/special/<slug>` | 狀態頁、說明頁、給管理員看的檢查頁 |
| 掛載點 + 路由 | 你自己定，預設 `/example` | 外掛的正式入口，站長可能會改路徑 |
| 只註冊路由 | 固定路徑 | 內部介面、資源出口、回撥地址 |

## 特殊頁

清單裡登記就行，不用寫路由：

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

slug 可以帶斜槓，`"pages/allpages"` 就是 `/special/pages/allpages`，不要求用外掛自己的前綴。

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

- 處理函式回傳 **HTML 字串**，核心把它放進 `templates/special.php` 那個外殼裡（標題、麵包屑由外殼負責）。
- `access` 是 `public`、`auth`、`admin`，或者 `can:bookmarks.manage`（多項寫 `can:a|b`）。`auth` 未登錄會 302 到登錄頁並帶回跳地址；`admin` 還會擋掉非管理員；`can:` 要求已登錄且持有對應能力。
- `styles` 是額外樣式表的地址列表，會出現在頁面 head 裡；樣式檔案自己用路由或掛載點發出去。
- `title` 寫成英文原句，渲染時會過 `t()`。

特殊頁的好處是什麼都不用管：地址固定、導覽不佔位、外殼跟網站皮膚一致。**能用特殊頁就別自己造路由。**

## 掛載點 + 路由

掛載點聲明「這個外掛佔了哪個公開地址」，站長能在後台「掛載點」頁看到並改：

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

`config` 指的是 `config/plugins/<slug>.json` 裡的鍵名。站長改路徑時寫進那個檔案，外掛重新讀：

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` 在外掛沒裝時回傳 `null`；自己站內用可以直接退回預設值。

路由要在 `boot` 裡註冊，路徑從 `basePath()` 取：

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

### 路徑參數

`{name}` 匹配一段（不含 `/`），`{path:.*}` 匹配多段。參數按**名字**傳進處理函式：

```php
final class Controller
{
    public function show(string $slug): void      // 對應 {slug}
    {
        // ...
    }

    public function asset(string $path): void     // 對應 {path:.*}
    {
        // ...
    }
}
```

名字必須和 `{}` 裡的完全一致。寫成 `$name` 而路由裡是 `{slug}` 會報參數錯誤。

寫法兩種：

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);   // 類會被實例化
Plugins::route('GET', $base . '/health', [Health::class, 'render']);     // 靜態方法也行
```

### 中介軟體

第三個參數是中間件數組：

| 名稱 | 效果 |
| --- | --- |
| `auth` | 未登入 302 到 `/login`，帶回跳地址 |
| `admin` | 在 `auth` 之上再要求管理員，否則 403 |
| `can:<能力>` | 要求當前用戶持有該能力，否則 403；多項寫 `can:a\|b`，任一通過即可 |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

POST 的處理函式裡要自己驗證 CSRF（`Csrf::verify()`），路由層不做這件事。

## 兩個全局閘

未驗證信箱和「恢復模式」這兩個閘在路由之前執行：

- 未驗證信箱的帳號會被 302 到 `/activate`。外掛頁面不在白名單裡，**所以別指望給未驗證的使用者提供頁面**。
- 恢復模式啟動時，普通頁面會被攔住，但外掛的 POST 介面仍然可達。真需要攔的地方自己判斷：

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## 路由的順序

外掛路由在核心路由**之前**註冊，同名精確路徑會被核心覆寫。所以：

- 想蓋掉一個地址，外掛做不到（這是故意的）；
- 起一個特別寬的萬用路由（例如 `/{path:.*}`）會把核心地址全截走，別這麼做。

## 靜態資源

兩種：

1. `assets/` 目錄 + `/plugin-assets/<slug>/<path>`，核心已經註冊好，只要登記樣式：

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. 自己註冊一條路由來發檔案（需要權限判斷、或檔案不在 `assets/` 底下時）。核心的 `/plugin-assets/` 只發白名單 類型（css、js、圖片、字型、json），路徑不能跳出 `assets/`。

細節見 [模板與資源](templates-and-assets.nomen)。

## 一個完整的例子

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
        // ... 寫庫
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<模板>', $數據, 'default')` 用網站預設佈局；想讓外掛自帶佈局就寫 `'@<slug>/<佈局名>'`，皮膚仍然能覆寫。
