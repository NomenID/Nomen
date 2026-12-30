<h1>站點 API</h1>

`/nomen-api` 是給外部程式拉資料的唯讀介面，參數照 MediaWiki 的習慣：`action=query` 加 `meta` / `list` / `titles`。 核心自帶站點資訊和版本兩個模組，頁面相關的模組由 Pages 外掛自己註冊——別的外掛同樣可以在 `boot` 裡掛自己的模組。

## 註冊

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)', [
        'limit' => 'Maximum results per page (1-50, default 20)',
        'offset' => 'Number of results to skip',
    ]);
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

四個註冊方法簽名一樣：`(name, callback, access, description, parameters)`。`parameters` 是「參數名 =\> 英文說明」的陣列，會原樣出現在 `action=help` 裡；說明和錯誤訊息都用英文寫——API 的輸出固定英文，不跟著站點語言翻譯。權限有三個值：

| 值 | 誰能讀 |
| --- | --- |
| `public` | 匿名就能讀 |
| `admin` | 管理員工作階段，或帶管理員 OAuth 令牌的 `Authorization: Bearer` |
| 能力名，如 `users.manage` | 工作階段或令牌對應的帳號擁有這個能力（先 `Permissions::register()` 註冊） |

**寫錯權限名會直接 500**，不會當成 public 放出去。這是故意的：權限判斷的錯誤必須響亮。

能力名在外掛 `boot()` 裡註冊，後台「權限」頁就會多一列，由站長決定給哪個群組：

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## 四種模組

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

回傳的陣列直接當回應主體。

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

回傳的陣列併進 `query`。帶 `continue` 鍵會被提到最上層（跟 MediaWiki 一樣），用戶端拿它翻頁。

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);   // slug => 字段
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

核心按 `titles` 的順序拼 `query.pages`，回傳裡沒有的標 `missing`。**順序由核心保證**，你只管給陣列。

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

併進 `query` 的同一層，適合「站點級的小統計」。

## 參數

`$params` 是合併後的原始字串參數（`$_GET` + `$_POST`）；`limit`、`offset` 這些要自己解析、自己夾範圍。**沒傳的鍵不要假設存在**，都給預設值。`prop` 回呼的第一個參數才是拆好的 `titles` 陣列（用 `|` 分隔）。 `titles` 是陣列（用 `|` 分隔的）。**沒傳的鍵不要假設存在**，都給預設值。

`limit` 自己夾上限。別讓一次請求把整張表拉出來——API 是公開的，會被掃描。

## 錯誤

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

輸出統一：

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` 會直接 `exit`，所以不用再 `return`。

## 寫入操作

核心只負責**讀**權限。要提供寫入介面，自己驗證：

- 工作階段 + CSRF：`Api::requireAdmin()` 管權限，CSRF 自己用 `Csrf::verify()` 驗證
- Bearer 令牌：自己設計，別重複使用 `oauth_access_tokens` 裡別人的令牌

寫入介面放在 `/nomen-api` 上要慎重：它的總開關是為「唯讀資料」設計的，站長關掉時你的寫入介面也會跟著一起消失。 需要寫入操作時，一般另外開一條普通路由會更清楚。

## 總開關

後台「設定」裡有 `api.nomen_api`，預設開。關掉後整個 `/nomen-api` 回傳 404，包括你註冊的模組。

`action=help` 會列出當前裝著的全部模組的說明、權限和參數說明——**說明（第四個參數）和參數說明（第五個參數）都用英文寫清楚**，那是別人發現你模組的途徑；說明和錯誤訊息不要走 `t()`。

## 試試

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

本機沒偽靜態時路徑是 `/index.php?page=nomen-api&action=...`（見 [無偽靜態模式](../config.nomen)）。

## 檢查清單

- [ ] 每個模組都寫了說明，`action=help` 裡看得懂
- [ ] `limit` 有上限
- [ ] `titles` 一次給 200 個時不會崩（分批查詢）
- [ ] 公開模組裡沒有使用者隱私（信箱、IP、內部 id 都別露）
