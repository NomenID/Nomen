# 鉤子：後台

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`docs-internal/docmeta/hooks.json` 與程式碼中的 `Hooks::filter` / `Hooks::emit` 呼叫點

## 本組鉤子

| 鉤子 | 類型 | 參數 | 時機 |
|---|---|---|---|
| `admin.apps.detail` | filter | app, clientId | 應用程式詳情回傳前 |
| `admin.apps.list` | filter | apps | 應用程式清單回傳前 |
| `admin.dashboard.cards` | filter | cards, stats | 概覽頁統計卡 |
| `admin.dashboard.data` | filter | data, admin | 概覽頁整包資料回傳前 |
| `admin.dashboard.news` | filter | items, context | 概覽頁新聞卡 |
| `admin.dashboard.online` | filter | online | 概覽頁線上使用者 |
| `admin.dashboard.recent_logs` | filter | rows | 概覽頁最近活動 |
| `admin.dashboard.site` | filter | site | 概覽頁網站資訊區塊 |
| `admin.dashboard.stats` | filter | stats, context | 概覽頁統計數字組裝完成後（context.today 是網站時區的今天 00:00 UTC） |
| `admin.logs.rows` | filter | rows | 活動紀錄清單回傳前 |
| `admin.menu.items` | filter | items | 後台側邊欄選單組裝完成後 |
| `admin.mounts.list` | filter | mounts | 掛載點清單回傳前 |
| `admin.permissions.grid` | filter | grid | 後台「權限」頁的矩陣資料組裝完成後；回傳的陣列直接作為 API 回應 |
| `admin.plugin.page.body` | filter | html, slug, page, tab | 外掛後台頁面輸出前 |
| `admin.recovery.detail` | filter | payload, request, user | 復原工單詳情回傳前 |
| `admin.settings.data` | filter | payload | 網站設定頁資料 |
| `admin.settings.saved` | run | policy, backend, adminId, apiEnabled | 網站設定儲存後 |
| `admin.shell.props` | filter | props, adminId | 後台 SPA 首屏資料 |
| `admin.site_health.tests` | filter | tests, context | 網站健康檢查清單 |
| `admin.user.created` | run | userId, adminId | 管理員在後台直接建立帳戶之後 |
| `admin.user.detail` | filter | payload, userId, user, admin | 使用者詳情回傳前 |
| `admin.user.groups_changed` | run | userId, groups, oldGroups, actorId | 後台改完某使用者的群組之後；`groups` 是新的群組名稱清單，`oldGroups` 是修改之前的 |
| `admin.user.role_changed` | run | userId, role, adminId | 管理員授予/撤銷管理員之後 |
| `admin.user.status_changed` | run | userId, status, adminId | 管理員啟用/停用帳戶之後 |
| `admin.users.data` | filter | data, admin | 使用者清單整包資料回傳前 |
| `admin.users.filters` | filter | filters, context | 使用者清單篩選器選項 |
| `admin.users.query` | filter | query, admin | 使用者清單查詢前（select / from / where / params / order / limit / offset） |
| `admin.users.rows` | filter | rows | 使用者清單回傳前 |
| `admin.users.sorts` | filter | sorts, context | 使用者清單排序選項 |

## 觸發點

### admin.apps.detail

- 類型: filter
- 參數: app, clientId
- 時機: 應用程式詳情回傳前
- 觸發點:
  - `controllers/AdminAppsController.php` (filter)

### admin.apps.list

- 類型: filter
- 參數: apps
- 時機: 應用程式清單回傳前
- 觸發點:
  - `controllers/AdminAppsController.php` (filter)

### admin.dashboard.cards

- 類型: filter
- 參數: cards, stats
- 時機: 概覽頁統計卡
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.data

- 類型: filter
- 參數: data, admin
- 時機: 概覽頁整包資料回傳前
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.news

- 類型: filter
- 參數: items, context
- 時機: 概覽頁新聞卡
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.online

- 類型: filter
- 參數: online
- 時機: 概覽頁線上使用者
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.recent_logs

- 類型: filter
- 參數: rows
- 時機: 概覽頁最近活動
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.site

- 類型: filter
- 參數: site
- 時機: 概覽頁網站資訊區塊
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.dashboard.stats

- 類型: filter
- 參數: stats, context
- 時機: 概覽頁統計數字組裝完成後（context.today 是網站時區的今天 00:00 UTC）
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.logs.rows

- 類型: filter
- 參數: rows
- 時機: 活動紀錄清單回傳前
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.menu.items

- 類型: filter
- 參數: items
- 時機: 後台側邊欄選單組裝完成後
- 觸發點:
  - `src/Admin.php` (filter)

### admin.mounts.list

- 類型: filter
- 參數: mounts
- 時機: 掛載點清單回傳前
- 觸發點:
  - `controllers/AdminMountsController.php` (filter)

### admin.permissions.grid

- 類型: filter
- 參數: grid
- 時機: 後台「權限」頁的矩陣資料組裝完成後；回傳的陣列直接作為 API 回應
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.plugin.page.body

- 類型: filter
- 參數: html, slug, page, tab
- 時機: 外掛後台頁面輸出前
- 觸發點:
  - `src/Admin.php` (filter)

### admin.recovery.detail

- 類型: filter
- 參數: payload, request, user
- 時機: 復原工單詳情回傳前
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.settings.data

- 類型: filter
- 參數: payload
- 時機: 網站設定頁資料
- 觸發點:
  - `controllers/AdminSettingsController.php` (filter)

### admin.settings.saved

- 類型: run
- 參數: policy, backend, adminId, apiEnabled
- 時機: 網站設定儲存後
- 觸發點:
  - `controllers/AdminSettingsController.php` (run)

### admin.shell.props

- 類型: filter
- 參數: props, adminId
- 時機: 後台 SPA 首屏資料
- 觸發點:
  - `src/AdminShell.php` (filter)

### admin.site_health.tests

- 類型: filter
- 參數: tests, context
- 時機: 網站健康檢查清單
- 觸發點:
  - `src/SiteHealth.php` (filter)

### admin.user.created

- 類型: run
- 參數: userId, adminId
- 時機: 管理員在後台直接建立帳戶之後
- 觸發點:
  - `controllers/AdminController.php` (run)

### admin.user.detail

- 類型: filter
- 參數: payload, userId, user, admin
- 時機: 使用者詳情回傳前
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.user.groups_changed

- 類型: run
- 參數: userId, groups, oldGroups, actorId
- 時機: 後台改完某使用者的群組之後；`groups` 是新的群組名稱清單，`oldGroups` 是修改之前的
- 觸發點:
  - `controllers/AdminController.php` (run)

### admin.user.role_changed

- 類型: run
- 參數: userId, role, adminId
- 時機: 管理員授予/撤銷管理員之後
- 觸發點:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.user.status_changed

- 類型: run
- 參數: userId, status, adminId
- 時機: 管理員啟用/停用帳戶之後
- 觸發點:
  - `src/Sudo/Commands.php` (run)
  - `controllers/AdminController.php` (run)

### admin.users.data

- 類型: filter
- 參數: data, admin
- 時機: 使用者清單整包資料回傳前
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.users.filters

- 類型: filter
- 參數: filters, context
- 時機: 使用者清單篩選器選項
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.users.query

- 類型: filter
- 參數: query, admin
- 時機: 使用者清單查詢前（select / from / where / params / order / limit / offset）
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.users.rows

- 類型: filter
- 參數: rows
- 時機: 使用者清單回傳前
- 觸發點:
  - `controllers/AdminController.php` (filter)

### admin.users.sorts

- 類型: filter
- 參數: sorts, context
- 時機: 使用者清單排序選項
- 觸發點:
  - `controllers/AdminController.php` (filter)

