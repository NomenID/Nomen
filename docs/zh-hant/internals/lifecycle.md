<h1>一次請求走過的路</h1>

從訪客點下連結到瀏覽器拿到 HTML，中間有固定的十來步。排查「為什麼這裡不生效」「為什麼被彈到別的頁」時，按這個順序對一遍，比到處加 `var_dump` 快。

## 階段

| # | 在哪 | 做什麼 |
| --- | --- | --- |
| 1 | nginx | 靜態檔直接發；`try_files` 把其餘請求交給 `public/index.php` |
| 2 | `public/index.php` | 判斷是否已安裝，沒裝就 302 到 `/nomen-install/` |
| 3 | 同上 | 載入 `src/I18n.php`，全域 `t()` 從這裡定義 |
| 4 | 同上 | 輸出安全回應標頭（nosniff / DENY / Referrer-Policy / CSP frame-ancestors） |
| 5 | `Session::start()` | 讀 cookie、恢復工作階段、按 `login_ttl` / `login_max_ttl` 判斷要不要續期 |
| 6 | `I18n::init()` | 定語言：`?lang` \> 帳號偏好 \> cookie \> 瀏覽器 \> 網站預設 |
| 7 | `Plugins::boot()` | 讀 `config/plugins.php`、校驗 `requires`、註冊 autoload／鉤子／特殊頁／後台頁／掛載點，再呼叫各外掛的 `boot` |
| 8 | 核心 `Nav::add()` 等 | 註冊核心導覽、後台選單 |
| 9 | 兩個閘 | 信箱未驗證 → `/activate`；恢復模式 → `/recovery/secure` |
| 10 | `new Router()` | 外掛路由先灌，核心路由後灌（同名核心覆蓋），後台外掛頁路由在核心之前 |
| 11 | `Router::dispatch()` | 精確匹配 → 帶參數匹配 → 都沒中給 404 |
| 12 | 控制器 | 查庫、校驗 CSRF、準備資料 |
| 13 | `Response::view()` | `Skins::template()` 找模板 → 渲染成 `$content` → `Skins::layoutFile()` 找佈局 → 輸出 |
| 14 | `Url::filterHtml()` | 無偽靜態模式下改寫站內連結，再交給瀏覽器 |

## 兩個閘（第 9 步）

這兩段在路由**之前**執行，所以外掛頁面也在它們管轄範圍內。

**信箱驗證閘**：已登入、但一個收信地址都沒驗證的帳號，除了啟用流程自己的頁面，一律 302 到 `/activate`。 白名單是 `/activate*`、`/logout`、`/settings/emails/verify*`。

兩個例外不攔：

- `/nomen-api*`：網站 API 自己按令牌判斷權限，被彈去啟用頁就無法用程式存取。
- `/.well-known/openid-configuration` 和 `/oidc/*`：OIDC 的探索文件與公鑰必須匿名可達。

**恢復模式閘**：帳號進入安全修復流程後，**頁面型 GET** 全部拉回 `/recovery/secure`，只放行 `/recovery*`、`/2fa/*`、`/biometric/*`、`/settings/biometrics`、`/settings/emails/verify`、`/activate*`、`/logout`、`/captcha`。 POST / AJAX 不攔——修復動作本身就是 POST，攔了介面就廢了。

自己在外掛裡判斷這兩個狀態：

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 這個賬號正在安全修復，插件自己的 POST 接口要不要拒？
}
```

## 路由順序

```php
$router = new Router();

Plugins::applyRoutes($router);   // 插件路由
Admin::applyRoutes($router);     // 插件後臺頁的數據接口
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... 核心路由
```

外掛路由先註冊，但核心後註冊會用**同名精確路徑**覆蓋它。所以：

- 外掛蓋不掉 `/login`、`/oauth/*` 這類核心入口，這是故意的；
- 反過來，外掛可以用一條很寬的萬用路由截走大量地址，別這麼幹。

## 渲染

`Response::view('login', $data, 'default')`：

1. `Skins::template('login')`：目前皮膚 → 預設皮膚 → 核心 `templates/`。
1. `extract($data)` 後 `require` 模板，緩衝成 `$content`。
1. `Skins::layoutFile('default')`：目前皮膚 → **預設皮膚**（沒有核心兜底，所以皮膚必須自帶三個佈局）。
1. 緩衝佈局輸出，整段過 `Url::filterHtml()`——只在無偽靜態模式下改站內連結。

`Response::viewPartial()` 走第一步和第二步，不套佈局，直接回傳字串。外掛給自己拼片段時用這個。

## 鉤子在哪一步

| 鉤子 | 時機 |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | 控制器裡，工作階段變動前後 |
| `nav.items` | 佈局呼叫 `Nav::items()` 時 |
| `layout.head` / `layout.body.start` / `layout.body.end` | 佈局渲染時（由皮膚呼叫） |
| `footer.links` / `footer.html` | `Footer::render()` |
| `homepage.sections` / `homepage.links` | 首頁渲染 |
| `admin.*` | `/api/admin/*` 回傳資料前 |
| `meta.tags` | head 裡 meta 組裝完 |

完整清單看 [鉤子參考](../hooks/index.nomen)。

## 排查用的順序

出問題先定位在哪一步：

| 現象 | 大概在哪一步 |
| --- | --- |
| 一直 302 到 `/activate` | 第 9 步信箱閘 |
| 一直 302 到 `/recovery/secure` | 第 9 步恢復模式 |
| 404 但地址是對的 | 第 11 步沒匹配上（外掛路由沒註冊？偽靜態沒配？） |
| 500 且頁面只有純文字 | `ErrorPage` 兜底，看錯誤日誌 |
| 樣式沒載入 | 第 1 步（nginx 把 `/plugin-assets/` 攔了）或第 13 步（資源沒登記） |
| 站內連結全變成 `?page=` | 無偽靜態模式開著，正常 |
