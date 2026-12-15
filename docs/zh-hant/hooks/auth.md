# 鉤子：登入與帳號

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`docs-internal/docmeta/hooks.json` 和程式碼裡的 `Hooks::filter` / `Hooks::emit` 呼叫點

## 本組鉤子

| 鉤子 | 類型 | 參數 | 時機 |
|---|---|---|---|
| `auth.human_check` | filter | check, context | 登入 / 註冊頁面渲染和送出時的人機驗證；`check` 是 `required`（要不要驗證碼）/ `verified`（是否已經通過），`context` 有 page (login / register)、stage (render / verify)、identifier、ip、user_agent。外掛可以用 PoW 等方案取代核心的算術驗證碼：`verified=true` 時不再要求驗證碼，`required=false` 時連輸入框都不顯示 |
| `auth.login.accounts` | filter | accounts, identifier | 登錄解析出候選賬號之後、密碼 / 驗證碼 / 臨時密鑰校驗之前；`accounts` 只帶公開字段（id / username / display_name / email / avatar / status / role / 郵箱驗證與 2FA 狀態 / locale / skin / as_primary，故意不給 password_hash）。插件可按 id 刪掉或重排候選，未知 id 和重複 id 會被忽略，核心按原行回填 |
| `auth.login.addresses` | filter | options, userId, context | 用戶名登錄需要用戶從多個已綁定郵箱裏選收信地址時；`options` 只有 id / 打碼地址 / is_primary，`context` 有 is_ajax。返回數組替換候選列表 |
| `auth.login.candidates` | filter | options, accounts, context | 郵箱命中多個賬號、渲染「請選擇賬號」候選時；`options` 是下發給前端的 id / username / display_name / avatar / as_primary，`accounts` 是原始候選（不含哈希），`context` 有 identifier / is_ajax。返回數組替換候選列表 |
| `auth.login.failed` | run | message, userId, context | 統一的登入失敗出口（活動記錄寫完之後）；`context` 帶有 method、identifier、ip、is_ajax，風險篩查拒絕時還有 decision |
| `auth.login.pre` | filter | screen, context | 帶憑證的登入入口在驗證憑證 / 建立工作階段之前（密碼、電子郵件驗證碼、第三方登入）。`screen` 是 `decision`（`allow` / `block` / `challenge` / `degraded`）/ `message` / `payload`，`context` 有 method、identifier、accounts（只有 id / username / email）、ip、user_agent、is_ajax。`challenge` 會讓下一次嘗試要求圖片驗證碼；外掛拿不到密碼，也不能替使用者免驗證通過 |
| `auth.notice` | filter | html | 登入 / 註冊頁面頁首下方；回傳值原樣輸出，PHP 與 Vue 兩條渲染都生效 |
| `auth.page` | run | page, context | 登入 / 註冊 / 臨時金鑰頁面渲染前；`page` 是 `login` / `register` / `fast-pass`，外掛可以在這一步設定裝置 Cookie、預置挑戰狀態 |
| `auth.register.pre` | filter | screen, context | 核心註冊頁和第三方建號寫入資料庫之前；`screen` 形狀同 `auth.login.pre`，`context` 有 username、email、ip、user_agent、data |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | 頭像更換並寫入資料庫之後；兩個檔名都不帶 `/assets/avatars/` 前綴 |
| `user.delete.pre` | filter | screen, context | 刪號寫活動日誌和刪數據之前（後臺刪號、sudo `user delete`、未激活賬號自助註銷都走這裏）；`screen` 形狀同密碼 / 恢復安全鉤子（allow / block / degraded，block 時 message 作爲失敗原因），`context` 有 user_id、username、email、actor_id、actor_username、source（admin / self）。block 會中止刪除 |
| `user.deleted` | run | userId, username, email | 註銷未驗證帳號、刪除資料庫記錄之前；拿到的是刪除前的快照 |
| `user.email.changed` | run | userId, oldEmail, newEmail | 主要電子郵件切換成功之後 |
| `user.login.succeeded` | run | userId, username | 建立工作階段之後 |
| `user.logout` | run | userId, username | 清除工作階段之前 |
| `user.password.change.pre` | filter | screen, context | 密碼寫入新雜湊之前（設定頁改密、恢復流程改密、電子郵件驗證碼重設、管理員重設）。`screen` 是 `decision`（`allow` / `block` / `degraded`）/ `message` / `payload`；`context` 有 user_id、username、source（`settings` / `recovery` / `email_code` / `admin`）、new_password（明文的密碼）、ip、user_agent，管理員重設時還有 admin_id / admin_username。block 會中止寫入並回傳失敗回應 |
| `user.password.changed` | run | userId, source | 密碼寫入新雜湊之後；`source` 是 `settings`（設定頁改密）/ `recovery`（恢復流程）/ `email_code`（電子郵件驗證碼重設） |
| `user.profile.changed` | run | userId, profile, before | 個人資料（顯示名稱 / 簡介）儲存之後；`profile` 是新值，`before` 是舊值 |
| `user.registered` | run | userId, username, email（可能為 null） | 註冊成功、電子郵件記錄同步之後 |

## 觸發點

### auth.human_check

- 類型：filter
- 參數：check, context
- 時機：登入 / 註冊頁面渲染和送出時的人機驗證；`check` 是 `required`（要不要驗證碼）/ `verified`（是否已經通過），`context` 有 page (login / register)、stage (render / verify)、identifier、ip、user_agent。外掛可以用 PoW 等方案取代核心的算術驗證碼：`verified=true` 時不再要求驗證碼，`required=false` 時連輸入框都不顯示
- 觸發點：
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- 類型：filter
- 參數：accounts, identifier
- 時機：登錄解析出候選賬號之後、密碼 / 驗證碼 / 臨時密鑰校驗之前；`accounts` 只帶公開字段（id / username / display_name / email / avatar / status / role / 郵箱驗證與 2FA 狀態 / locale / skin / as_primary，故意不給 password_hash）。插件可按 id 刪掉或重排候選，未知 id 和重複 id 會被忽略，核心按原行回填
- 觸發點：
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- 類型：filter
- 參數：options, userId, context
- 時機：用戶名登錄需要用戶從多個已綁定郵箱裏選收信地址時；`options` 只有 id / 打碼地址 / is_primary，`context` 有 is_ajax。返回數組替換候選列表
- 觸發點：
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- 類型：filter
- 參數：options, accounts, context
- 時機：郵箱命中多個賬號、渲染「請選擇賬號」候選時；`options` 是下發給前端的 id / username / display_name / avatar / as_primary，`accounts` 是原始候選（不含哈希），`context` 有 identifier / is_ajax。返回數組替換候選列表
- 觸發點：
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- 類型：run
- 參數：message, userId, context
- 時機：統一的登入失敗出口（活動記錄寫完之後）；`context` 帶有 method、identifier、ip、is_ajax，風險篩查拒絕時還有 decision
- 觸發點：
  - `controllers/AuthController.php` (run)

### auth.login.pre

- 類型：filter
- 參數：screen, context
- 時機：帶憑證的登入入口在驗證憑證 / 建立工作階段之前（密碼、電子郵件驗證碼、第三方登入）。`screen` 是 `decision`（`allow` / `block` / `challenge` / `degraded`）/ `message` / `payload`，`context` 有 method、identifier、accounts（只有 id / username / email）、ip、user_agent、is_ajax。`challenge` 會讓下一次嘗試要求圖片驗證碼；外掛拿不到密碼，也不能替使用者免驗證通過
- 觸發點：
  - `controllers/AuthController.php` (filter)

### auth.notice

- 類型：filter
- 參數：html
- 時機：登入 / 註冊頁面頁首下方；回傳值原樣輸出，PHP 與 Vue 兩條渲染都生效
- 觸發點：
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- 類型：run
- 參數：page, context
- 時機：登入 / 註冊 / 臨時金鑰頁面渲染前；`page` 是 `login` / `register` / `fast-pass`，外掛可以在這一步設定裝置 Cookie、預置挑戰狀態
- 觸發點：
  - `controllers/AuthController.php` (run，3 處)

### auth.register.pre

- 類型：filter
- 參數：screen, context
- 時機：核心註冊頁和第三方建號寫入資料庫之前；`screen` 形狀同 `auth.login.pre`，`context` 有 username、email、ip、user_agent、data
- 觸發點：
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- 類型：run
- 參數：userId, oldAvatar, newAvatar
- 時機：頭像更換並寫入資料庫之後；兩個檔名都不帶 `/assets/avatars/` 前綴
- 觸發點：
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- 類型：filter
- 參數：screen, context
- 時機：刪號寫活動日誌和刪數據之前（後臺刪號、sudo `user delete`、未激活賬號自助註銷都走這裏）；`screen` 形狀同密碼 / 恢復安全鉤子（allow / block / degraded，block 時 message 作爲失敗原因），`context` 有 user_id、username、email、actor_id、actor_username、source（admin / self）。block 會中止刪除
- 觸發點：
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- 類型：run
- 參數：userId, username, email
- 時機：註銷未驗證帳號、刪除資料庫記錄之前；拿到的是刪除前的快照
- 觸發點：
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- 類型：run
- 參數：userId, oldEmail, newEmail
- 時機：主要電子郵件切換成功之後
- 觸發點：
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- 類型：run
- 參數：userId, username
- 時機：建立工作階段之後
- 觸發點：
  - `controllers/AuthController.php` (run)

### user.logout

- 類型：run
- 參數：userId, username
- 時機：清除工作階段之前
- 觸發點：
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- 類型：filter
- 參數：screen, context
- 時機：密碼寫入新雜湊之前（設定頁改密、恢復流程改密、電子郵件驗證碼重設、管理員重設）。`screen` 是 `decision`（`allow` / `block` / `degraded`）/ `message` / `payload`；`context` 有 user_id、username、source（`settings` / `recovery` / `email_code` / `admin`）、new_password（明文的密碼）、ip、user_agent，管理員重設時還有 admin_id / admin_username。block 會中止寫入並回傳失敗回應
- 觸發點：
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter，2 處)

### user.password.changed

- 類型：run
- 參數：userId, source
- 時機：密碼寫入新雜湊之後；`source` 是 `settings`（設定頁改密）/ `recovery`（恢復流程）/ `email_code`（電子郵件驗證碼重設）
- 觸發點：
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run，2 處)

### user.profile.changed

- 類型：run
- 參數：userId, profile, before
- 時機：個人資料（顯示名稱 / 簡介）儲存之後；`profile` 是新值，`before` 是舊值
- 觸發點：
  - `controllers/DashboardController.php` (run)

### user.registered

- 類型：run
- 參數：userId, username, email（可能為 null）
- 時機：註冊成功、電子郵件記錄同步之後
- 觸發點：
  - `controllers/AuthController.php` (run，2 處)
  - `controllers/IdentityController.php` (run)
