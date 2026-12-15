<h1>清單欄位</h1>

`plugin.json` 是嚴格 JSON（不能寫 `//` 註解，寫一行整個外掛就載入不了）。最少要有 `name`、`version`、 `autoload` 和 `boot` 裡的至少一項，其餘按需要加。

骨架裡的清單：

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## 欄位一覽

| 欄位 | 類型 | 說明 |
| --- | --- | --- |
| `name` | 字串 | 顯示名稱，列在 `/special/version` 裡 |
| `version` | 字串 | 外掛自己的版本號，跟核心版本無關 |
| `description` | 字串 | **寫成英文原句**，渲染時會過 `t()`；譯文放 `i18n/<語言>.json` |
| `license` | 字串 | SPDX 標識，例如 `Apache-2.0`、`GPL-3.0-only` |
| `author` | 陣列 | 作者名稱，一個或多個 |
| `homepage` | 字串 | 外掛介紹頁網址，`/special/version` 裡會連過去 |
| `requires.Nomen` | 字串 | 版本約束，`>=1.2.0`、`>=1.5` 這類；不滿足就整個外掛跳過 |
| `requires.php` | 陣列 | 需要的 PHP 擴充套件，缺一個就跳過，例如 `["curl", "fileinfo"]` |
| `autoload` | 物件 | PSR-4：命名空間前綴 → 目錄，相對外掛根目錄 |
| `boot` | 陣列 | `[類別, 方法]`，所有註冊做完之後呼叫一次 |
| `hooks` | 物件 | 事件名稱 → 回呼，見 [鉤子](hooks.nomen) |
| `nomenCode` | 物件 | 在清單裡註冊 NomenCode 標籤 / 函式 / 指令 |
| `provides` | 物件 | 自己會觸發的鉤子 → 說明，必須以外掛 slug 加點開頭；見 [外掛自己的鉤子](hooks.md#外掛自己的鉤子) |
| `specialPages` | 物件 | `/special/<slug>` 頁面 |
| `adminPages` | 物件 | `/admin/<slug>` 頁面 |
| `mounts` | 物件 | 公開掛載點宣告，後台「外掛掛載點」頁能看能改路徑 |
| `requires.plugins` | 物件 | 依賴的其他外掛，決定載入順序；缺了就不載入 |
| `requires.message` | 字串 | 用 NomenCode 說明前置條件；不寫時後台按依賴自動列出狀態 |
| `permissions` | 物件 | 宣告能力（ability）和預設授權 |
| `settings` | 物件 | 宣告設定欄位，核心負責驗證和存檔 |
| `assets` | 物件 | 宣告樣式 / 腳本，帶依賴和頁面條件 |
| `schedule` | 物件 | 宣告排程任務 |
| `lifecycle` | 物件 | 啟用 / 停用 / 升級 / 卸載回呼 |

## requires 的兩種

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

版本比較用 PHP 的 `version_compare`，`>=`、`<`、`^` 這些寫法都認。快速建置版本號（`1.5.0+qb.20261112`）比較時 會先去掉 `+` 後面的部分，所以對着 qb 版本開發不用改約束。

**不滿足要求時外掛不會顯示錯誤頁面**，只在 `error_log` 裡寫一行，`php bin/nomen plugins list` 裡顯示 `未啟用` 或 `啟用但載入失敗`。排查外掛「為什麼沒反應」先看這裡。

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

前綴必須以 `\\` 結尾（JSON 裡跳脫過的反斜線）。類別 `Nomen\Plugin\Example\Hooks` 對應 `src/Hooks.php`。 檔案名稱和類別名稱必須完全一致，大小寫也一樣——Linux 上大小寫敏感，Windows 上的小寫測試會騙人。

一個外掛可以註冊多個前綴，也可以只寫一個不需要 `src/` 目錄的外掛（純鉤子函式寫在 `boot` 裡）。

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

註冊順序是：`autoload` → `hooks` → `provides`（只登記） → `specialPages` → `adminPages` → `mounts` → **`boot`**。 所以 `boot` 裡能直接用已經註冊好的東西，但鉤子裡的程式碼不能假設 `boot` 已經跑過（`boot` 最後才跑）。

`boot` 適合做：註冊路由（`Plugins::route()`）、註冊後台頁面（`Admin::page()`）、註冊命令（`Plugins::command()`）、 註冊快取驅動（`Cache::registerDriver()`）。

不適合做：查資料庫、發郵件、寫日誌。每個請求都會執行 `boot`。

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- 位址是 `/special/<slug>`，slug 就是這裡的鍵。
- `title` 寫成英文原句，渲染時過 `t()`。
- `access` 可以是 `public`、`auth`、`admin`，或者 `can:bookmarks.manage`（任一寫 `can:a|b`）。`admin` 要求已登錄且是管理員；`can:` 要求已登錄且持有該能力；否則 302 到登錄頁或 403。
- `handler` 回傳 HTML 字串，核心把它放進特殊頁外殼（`templates/special.php`）。

細節見 [頁面與路由](pages-and-routes.nomen)。

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` 寫字串就是選單文字，寫 `false` 就不進選單（只能直接訪問 `/admin/<slug>`）。
- `ability` 是查看頁面和調數據接口要的能力；不寫只要求 `admin.access`。菜單、頁面接口和控制器都按它攔。
- `group` 是側欄分組名稱，不寫就跟核心頁面平鋪。
- `order` 越小越靠前。

細節見 [後台頁面](admin-pages.nomen)。

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

掛載點是**公開入口的宣告**，不是路由。它的作用是：後台「外掛掛載點」頁能列出外掛佔了哪個位址、站長能改路徑； 改完寫回 `config/plugins/<slug>.json`，外掛用 `Plugins::config()` 重新讀取。

```php
$base = \Nomen\Src\Plugins::mountUrl('example');   // '/example'，沒裝返回 null
```

真正的路由還是得在 `boot` 裡用 `Plugins::route()` 註冊，路徑從 `mountUrl()` 取，別寫死。

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- 啟動時按這張表排序，被依賴的先載入。
- 依賴沒裝、沒啟用、版本不滿足，**這個外掛整個不載入**，`error_log` 和 `plugins list` 裡能看到原因。
- 約束寫法同 `requires.Nomen`：`>=1.4`、`^1.4`、`~1.4.2`，空字串表示任意版本。
- 只是想「裝了就用、沒裝也能跑」的整合不要寫進這裡，用 `class_exists` / 鉤子判斷。

## requires.message

可選，一段 NomenCode，用來說明為什麼需要這些外掛。後台 `/special/plugins` 會把它渲染成說明文字； 不寫時：有依賴就列出狀態標籤（已啟用 / 未安裝 / 版本過低 / 載入失敗），沒有依賴就顯示「沒有前置外掛」。

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能記錄頁面歷史。"
}
```

`message` 按英文原句寫，渲染前會過 `t()`；要翻譯就把整句（包括 `{}` 語法）抄進外掛自己的 `i18n/<語言>.json`。語法見 [NomenCode](../nomencode.nomen)。

## nomenCode

外掛不用改核心就能註冊自己的 NomenCode 語法。裝了、啟用了、自動載入掛上之後，核心按這張表註冊：

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`：`{ref}...{/ref}`，回呼 `($inner, $context)`。
- `functions`：`{references}` / `{references:參數|參數}`，回呼 `($args, $context)`。
- `directives`：`@cite|...`，值和 `NomenCode::registerDirective()` 的選項一樣；要裸寫就寫 `"bare": true`。
- 回呼回傳字串按純文字跳脫；回傳 `['html' => ...]` 原樣輸出。
- 也可以在 `boot` 裡直接呼叫 `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()`， 效果一樣。語法見 [NomenCode](../nomencode.nomen)。

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- 能力名稱用小寫字母、數字和點，建議帶外掛前綴（`bookmarks.`），免得和核心或別的外掛撞名。
- `label` / `description` 是辭典鍵，渲染時過 `t()`。
- `defaults` 只填「誰都沒規定過」的空檔：後台寫的規則和 `config/permissions.php` 都壓得住它。 外掛升級改了預設值，不會把站長改過的站悄悄改回去。
- 判定仍然只認能力：路由中間件寫 `['can:bookmarks.manage']`，或者代碼裏 `Gate::can('bookmarks.manage')`。任一能力用 `Gate::canAny()` / `Gate::userCanAny()` 或中間件 `can:a|b`。
- 歸屬判定在 `boot` 裏調 `Permissions::register('bookmarks.edit', [...], $checker)`，或者直接用 `Permissions::owns()`。
- `gate.groups` 過濾鉤子可以按外部來源給用戶加減組；`permissions.changed` 在規則、角色、自定義組和成員歸屬變更後觸發，用來清緩存或同步外部系統。兩者都只在服務端插件代碼裏用。

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| 鍵 | 說明 |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | 沒存過值時用它；不合法會退回類型預設值並記日誌 |
| `label` / `description` | 辭典鍵 |
| `required` | 送出空值時拒絕儲存 |
| `secret` | 後台匯出時不回顯，只顯示遮罩 |
| `min` / `max` | 數字欄位的範圍 |
| `max_length` | 字串截斷長度 |
| `pattern` | 字串要符合的正規表示式，例如 `/^[a-z0-9-]+$/` |
| `options` | `enum` 的候選值 |

值存在 `config/plugins/<slug>.settings.json`，不在外掛目錄裡，升級外掛不會覆蓋。讀寫：

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

// 後臺表單：schema + 當前值一起拿，自己渲染
$data = PluginSettings::export('bookmarks');

// 提交：只收聲明過的鍵，類型不對整批不寫
$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

命令列也能改：

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- 路徑相對外掛的 `assets/` 目錄；`styles` 只收 `.css`，`scripts` 只收 `.js`。
- `deps` 保證順序，指向同類型裡的另一個檔案；寫錯只記日誌，不會把資源丟掉。
- `when` 是路徑萬用字元，`*` 匹配任意字元；不寫就是全站載入。`/admin*` 同時匹配 `/admin` 和 `/admin/users`。
- `priority` 數字小的先輸出，只在沒有依賴關係的資源之間比較。
- 也可以繼續在 `boot` 裡用 `Plugins::style()` / `Plugins::script()` 動態註冊，兩種會合併去重。

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- 任務 id 不寫點號會自動加 `<slug>.` 前綴；`every` 是秒，最少 30。
- `daily_at` 用站點時區的 `HH:MM`，和 `every` 二選一。
- 任務出現在後台設定頁的任務列表裡，也會被 `php bin/nomen schedule run` 執行。
- 需要更多控制（動態註冊、按條件加任務）時，仍然可以用 `schedule.tasks` 鉤子。

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- 只在 `php bin/nomen plugins enable/disable/upgrade/uninstall` 時跑，正常請求不碰。
- 順序：遷移 → `install`（只有第一次）→ `enable`。`enable` 拿到一個參數表示是不是第一次裝。
- `upgrade($from, $to)` 只在清單版本號變了時呼叫；`uninstall($purge)` 的 `$purge` 表示站長要求清掉本站設定。
- 回呼拋例外時啟用 / 停用會中止，`enabled` 列表不會寫進去。
- 細節和回滾方式見 [生命週期](lifecycle.nomen)。

## 常見錯誤

| 現象 | 原因 |
| --- | --- |
| 外掛列表裡顯示 `啟用但載入失敗`，日誌說「不可呼叫」 | `hooks` 裡的類別名稱或方法名稱拼錯，或者 `autoload` 前綴和 `namespace` 不一致 |
| 改了東西沒生效 | 檔案在，但 `enabled` 裡沒加；或者 opcache 沒重新整理 |
| `plugin.json` 明明寫了 `specialPages` 卻 404 | 鍵名大小寫沒問題的話，看 `handler` 是否可呼叫；特殊頁 slug 是小寫匹配的 |
| 描述在中文站還是英文 | `i18n/zh-hans.json` 缺這一條；`description` 的鍵就是英文原句本身 |

讀設定 / 環境變數時，0 是合法值的鍵（開關上限之類）**別用 `?:` 備援**——PHP 裡 `"0"` 是 falsy， 使用者設了 0 會被靜默跳回預設值，連錯誤都看不到。用 `??` 讀陣列，環境變數用顯式判空：

```php
// 錯：設 0 會被吞掉，永遠拿到 64
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

// 對：0 就是 0
$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
