# 鉤子：OAuth 與 OIDC

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`docs-internal/docmeta/hooks.json` 和程式碼裡的 `Hooks::filter` / `Hooks::emit` 呼叫點

## 本組鉤子

| 鉤子 | 類型 | 參數 | 時機 |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | 授權碼發出之後；`silent` 表示這次沒經過確認頁（已授權過、`prompt=none` 或外掛核准了快速通道） |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | 授權請求判定階段；傳回非空字串 = 該請求免確認直接發碼，回呼帶上 `spicallogin=<返回值>`（傳回 `null` 走一般確認流程）。已經授權過的應用直接重新導向；還沒授權過的走中間頁（打勾動畫 + 自動送出）。這是產品策略鉤子，跳不跳確認由外掛自己判斷 |
| `oauth.authorize.quick.settings` | filter | '', userId, client | 外掛核准了快速登入、但應用還沒授權過、要渲染中間頁時觸發；傳回站內路徑（以 / 開頭）作為「在哪關閉快速登入」的連結，傳回空字串則不顯示連結（只接受站內路徑，外部位址會被忽略） |
| `oauth.scopes` | filter | scopes | 讀取可授予的 OAuth scope 表（授權頁、應用登記、OIDC 探索文件）時；外掛依「scope => 描述」補自己的條目，對應資料要在 `userinfo.claims` / `oidc.claims` 裡自己加 |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | 發出 access token 之後（`authorization_code` / `refresh_token`） |
| `oauth.token.revoked` | run | tokenTypeHint | 撤銷端點處理完 |
| `oidc.claims` | filter | claims, user, scopes | id_token 的 claims 組裝完；`/api/userinfo` 不走這個鉤子 |
| `userinfo.claims` | filter | claims, user, scopes | `/api/userinfo` 組裝完 claims 之後 |

## 觸發點

### oauth.authorize.approved

- 類型：run
- 參數：userId, clientId, scope, silent
- 時機：授權碼發出之後；`silent` 表示這次沒經過確認頁（已授權過、`prompt=none` 或外掛核准了快速通道）
- 觸發點：
  - `controllers/OAuthController.php`（run，2 處）

### oauth.authorize.quick

- 類型：filter
- 參數：null, userId, client, scopes
- 時機：授權請求判定階段；傳回非空字串 = 該請求免確認直接發碼，回呼帶上 `spicallogin=<返回值>`（傳回 `null` 走一般確認流程）。已經授權過的應用直接重新導向；還沒授權過的走中間頁（打勾動畫 + 自動送出）。這是產品策略鉤子，跳不跳確認由外掛自己判斷
- 觸發點：
  - `controllers/OAuthController.php`（filter）

### oauth.authorize.quick.settings

- 類型：filter
- 參數：'', userId, client
- 時機：外掛核准了快速登入、但應用還沒授權過、要渲染中間頁時觸發；傳回站內路徑（以 / 開頭）作為「在哪關閉快速登入」的連結，傳回空字串則不顯示連結（只接受站內路徑，外部位址會被忽略）
- 觸發點：
  - `controllers/OAuthController.php`（filter）

### oauth.scopes

- 類型：filter
- 參數：scopes
- 時機：讀取可授予的 OAuth scope 表（授權頁、應用登記、OIDC 探索文件）時；外掛依「scope => 描述」補自己的條目，對應資料要在 `userinfo.claims` / `oidc.claims` 裡自己加
- 觸發點：
  - `src/OAuthClients.php`（filter）

### oauth.token.issued

- 類型：run
- 參數：userId, clientId, scopes, grantType
- 時機：發出 access token 之後（`authorization_code` / `refresh_token`）
- 觸發點：
  - `controllers/OAuthController.php`（run，2 處）

### oauth.token.revoked

- 類型：run
- 參數：tokenTypeHint
- 時機：撤銷端點處理完
- 觸發點：
  - `controllers/OAuthController.php`（run）

### oidc.claims

- 類型：filter
- 參數：claims, user, scopes
- 時機：id_token 的 claims 組裝完；`/api/userinfo` 不走這個鉤子
- 觸發點：
  - `src/Oidc.php`（filter）

### userinfo.claims

- 類型：filter
- 參數：claims, user, scopes
- 時機：`/api/userinfo` 組裝完 claims 之後
- 觸發點：
  - `controllers/ApiController.php`（filter）
