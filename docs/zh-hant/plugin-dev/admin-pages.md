<h1>後台頁面</h1>

後台外殼是 Vue 單頁應用程式，外掛頁面仍然是**伺服器端回傳的 HTML**：前端去 `/api/admin/plugin/<slug>` 取 `{title, description, tabs, body}`，把 `body` 塞進面板裡。所以外掛不用懂 Vue，只要輸出 HTML。

## 註冊

在清單裡寫：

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

或者在 `boot` 裡寫程式碼（等價）：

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

| 欄位 | 說明 |
| --- | --- |
| `title` | 頁名，寫成英文原句，渲染時過 `t()` |
| `description` | 頁名下面那行說明，同樣過 `t()` |
| `handler` | 回傳 HTML 字串 |
| `menu` | 字串 = 選單文字；`false` = 不進選單，只能直接造訪 `/admin/<slug>` |
| `ability` | 可選。看頁面和調數據接口要的能力（如 `bookmarks.manage`）；不寫只要求 `admin.access`。菜單、`/api/admin/plugin/<slug>` 和控制器都會按它攔 |
| `group` | 側欄分組名稱，不寫就跟核心頁面平鋪 |
| `order` | 越小越靠前，核心頁面用的是 10～30 |

slug 只能用 `a-z`、`0-9` 和連字符，寫錯了日誌裏會有一條，頁面不註冊。表單提交的 POST 端點自己註冊路由時也要帶同一項能力中間件，別隻給頁面接口加閘。

## 分標籤頁

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

有 `tabs` 的時候 `handler` 不再使用。前端切標籤是換 `?tab=<id>` 重新拉一次 JSON，所以每個標籤的 handler 都要能獨立渲染。

## 表單

表單加 `data-admin-ajax`，提交由外層接管：POST 到表單的 `action`，成功後面板自動重新整理。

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

- 想先彈個確認框：`data-admin-confirm="Delete this bookmark?"`（文字會被跳脫，直接寫文案）。
- 處理完想跳回某個後台頁：表單裡帶 `<input type="hidden" name="_return" value="admin">`，控制器裡自己判斷。
- **CSRF 必須帶**，`Csrf::field()` 會輸出隱藏欄位；處理函式裡 `Csrf::verify()`。
- 指向 `/admin/...` 的連結會被 SPA 接管，外部連結加 `target="_blank"`。

## 樣式

後台自帶一套類，直接用，別另抄一份：

| 類 | 用途 |
| --- | --- |
| `a-card` | 白色卡片容器 |
| `a-table` | 表格 |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | 按鈕 |
| `a-input` / `a-select` / `a-textarea` | 表單控制項 |
| `a-field` | 標籤 + 控制項的包裹 |
| `a-tabs` | 標籤欄 |
| `a-empty` | 空狀態 |

需要額外 CSS / JS：

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

兩個都只在後台佈局輸出。路徑是相對站台根的位址，不是外掛目錄。

## 改核心的後台頁面

後台的每個清單都開了 `filter`，外掛能往資料裡加東西（不能刪核心欄位的語意）：

| 鉤子 | 拿到什麼 | 加什麼 |
| --- | --- | --- |
| `admin.menu.items` | 側欄選單項目 | 自訂選單項目（不進 `pages` 註冊表的那種） |
| `admin.dashboard.stats` | 概覽頁統計數字 | 依站台口徑扣掉特殊帳號 |
| `admin.dashboard.cards` | 概覽頁統計卡 | 外掛自己的計數卡 |
| `admin.dashboard.online` | 線上使用者 | 過濾線上清單 |
| `admin.dashboard.recent_logs` | 最近活動 | 過濾最近日誌 |
| `admin.dashboard.site` | 概覽頁站台資訊區塊 | 執行狀態、版本之類的補充 |
| `admin.dashboard.news` | 概覽頁新聞卡 | 外掛自己的公告 / 動態 |
| `admin.dashboard.data` | 概覽整包資料 | 最後兜底，改欄位或分頁 |
| `admin.site_health.tests` | 站台健康測試清單 | 外掛自己的健康檢查 |
| `admin.users.query` | 使用者清單查詢 | 追加 `where` / `from` / `order` |
| `admin.users.filters` | 使用者清單篩選器選項 | 追加篩選項 |
| `admin.users.sorts` | 使用者清單排序項 | 追加排序方式 |
| `admin.users.rows` | 使用者清單列 | 每個使用者加一欄資料 |
| `admin.users.data` | 使用者清單整包資料 | 最後兜底，改欄位或分頁 |
| `admin.user.detail` | 使用者詳情 payload | 詳情頁加一塊 |
| `admin.apps.list` / `admin.apps.detail` | 應用清單 / 詳情 | 同上 |
| `admin.logs.rows` | 活動日誌列 | 同上 |
| `admin.settings.data` | 設定頁資料 | 設定頁加分區 |
| `admin.settings.saved` | 儲存後的設定值 | 跟著落庫或清快取 |
| `admin.plugin.page.body` | 外掛後台頁的 HTML | 在別人的外掛頁上加東西（少用） |

### 使用者清單查詢

`admin.users.query` 收到 `select`、`from`、`where`、`params`、`order`、`limit`、`offset` 和 `search` / `filter` / `sort` / `page`，回傳同樣的結構。`where` 是 SQL 片段陣列，`params` 是具名佔位符；`from` 和 `order` 原樣拼進 SQL，外掛自己保證安全。按關聯表過濾用 `EXISTS`，別 JOIN 一對多，否則分頁總數會重複。篩選項在 `admin.users.filters` 裡追加，查詢裡按 `filter` 加對應的 `where`。

### 站台健康測試的格式

往 `admin.site_health.tests` 裡追加的每一項：

```php
[
    'id'          => 'myplugin.queue',      // 小寫字母開頭，最長 64
    'label'       => t('Queue worker'),     // 直接給最終文案
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',              // 可選
    'links'       => [                      // 可選，最多 6 條 http(s) 鏈接
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` 由外掛自己翻譯；核心只負責歸類和展示。

概覽頁新聞項（`admin.dashboard.news`）用 `{id, title, date, url, priority, summary}`；`priority` 用 `security` / `critical` / `normal` / `feature`，只影響徽章顏色。

往 `admin.users.rows` 加欄位時注意：**別把敏感值放進去**，後台清單會匯出 CSV。

## 一個完整的例子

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

`save` 的位址不是 `/admin/...` 頁面，而是一條普通 POST 路由，在 `boot` 裡註冊：

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

後台表單的 POST 目標可以是任意位址，`data-admin-ajax` 只要求回傳 JSON。
