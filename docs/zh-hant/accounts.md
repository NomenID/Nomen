<h1>帳號與登入</h1>

一個帳號從註冊到註銷，中間涉及的所有入口和資料結構。維運要知道的都在這裡。

## 註冊流程

```
填表 → 存 pending_registrations → 发激活邮件 → 点链接 → 建 users 行 → 自动登录
```

- 表單先過信箱策略（`config/email-policy.php`），保留域名和保留 TLD 直接拒。
- 同意年齡按 `config/consent-age.php` 判定，低於門檻的帳號需要監護人。
- 帳號在 `pending_registrations` 裡最多留 `pending_registrations` 的過期時間，過期自動清。
- **啟用連結裡是一次性 token**，驗證通過才建帳號。

啟用頁是 `/activate`，重發是 `POST /activate/send`。

## 登入方式

五種核心方式，後台「登入方式」頁可以逐項開關，存在 `site_settings` 的 `login.method_*`：

| 方式 | 入口 | 依賴 |
| --- | --- | --- |
| 密碼 | `POST /login` | 無 |
| 信箱驗證碼 | `POST /login/send-code` → `/login/code` | SMTP + 已驗證信箱 |
| 臨時金鑰 | `GET /fast-pass`、`POST /login/temp-key` | 使用者先在自己的設定頁產生 |
| 生物辨識 | `/biometric/auth/options` → `verify` | 瀏覽器支援 WebAuthn，使用者註冊過憑證 |
| 第三方 | `/auth/<slug>/redirect` | 後台建了提供者 |

外掛也能註冊新的登入方式（`login.methods` 鉤子，比如 api-code 的介面發碼登入）。外掛方式出現在登入頁的「更多登入選項」裡，和核心方式一樣可以被設為預設；外掛沒設定好入口時不會註冊，不會留一個點不動的選項。

**預設登入方式**：後台「登入方式」頁可以指定（`site_settings` 的 `login.default`），登入頁優先推薦它。值失效時（方式被關、提供者停用、外掛停用）按「開啟的核心方式 → 外掛方式」自動遞補。

**至少留一種可用方式**：關到沒有可用方式時，儲存會 422。第三方登入要算「可用」， 必須至少有一個已啟用的提供者。

被關掉的方式：頁面上不顯示，介面直接拒絕，不會繞道。

## 工作階段

| 情境 | 有效期限 |
| --- | --- |
| 未登入訪客 | 2 小時（`session_lifetime`） |
| 正常登入 | 30 天滑動，每次造訪續期（`login_ttl`） |
| 從登入算起 | 最多 90 天（`login_max_ttl`） |
| 勾選「這是公共裝置」 | 瀏覽器工作階段 cookie，關瀏覽器失效 |

**沒有「記住我」這個選項**（1.4.1 起）。預設就是長期工作階段，公共裝置才降級——這樣所有登入方式行為一致。

`last_login_at` 只在登入成功的入口寫（`AuthController::touchLogin()`），後台顯示的「從未登入」就是沒寫過。

## 設定頁

`/settings` 會跳到 `/settings/profile`，一共四個子頁，登入後可達：

| 子頁 | 放什麼 |
| --- | --- |
| `/settings/profile` | 個人資料、頭像、帳號資訊、家庭 |
| `/settings/security` | 信箱、密碼、驗證碼重設、兩步驟驗證、TOTP、復原碼、生物辨識 |
| `/settings/access` | 第三方登入綁定、活躍裝置、臨時金鑰、所有裝置 |
| `/settings/prefs` | 語言、外觀、通知 |

舊的 `/settings#sec-xxx` 會對應到相應子頁的錨點；OAuth 綁定回來落在 `/settings/access#sec-identities`。

介面還是原來那些，按功能分：

| 功能 | 地址 |
| --- | --- |
| 個人資料（顯示名稱、簡介） | `POST /settings/profile` |
| 頭像 | `POST /settings/avatar` |
| 密碼 | `POST /settings/password`（可發驗證碼代替舊密碼） |
| 信箱管理 | `/settings/emails/{add,primary,remove,resend,verify}` |
| 裝置 | `POST /settings/devices/revoke`、`revoke-all` |
| 生物辨識 | `/settings/biometrics`、`/delete` |
| 臨時金鑰 | `/settings/temp-keys`、`/generate`、`/delete` |
| 兩步驟驗證 | `/settings/two-factor/policy`、`/2fa/*` |
| 通知開關 | `POST /settings/notifications` |
| 語言 | `POST /settings/locale` |
| 皮膚 | `POST /settings/skin` |
| 第三方綁定 | `POST /settings/identities/unlink` |

## 多信箱

一個帳號可以掛多個信箱，其中一個是主要信箱：

- 主要信箱決定登入、通知的預設地址。
- `users.email` 是**舊欄位**，真實資料在 `user_emails`。
- 換主要信箱要驗證新地址，驗證通過才切。
- 改信箱分兩步：`pending_email` 暫存新地址，驗證通過後寫進 `user_emails`。

**判斷「有沒有驗證過的信箱」兩邊都要看**：`users.email_verified` 只管主要信箱，兒童帳號可能一個都沒有。

## 裝置

登入過的裝置記在 `user_devices`：`device_id`、名稱、IP、UA、首次／最後出現時間、是否被信任。

- 使用者可以在設定頁撤銷單台或全部裝置。
- `trusted_at` 非空表示信任過——兩步驟驗證策略是 `new_device` 時，可信裝置不要求第二因素。

## 註銷帳號

`POST /activate/delete-account`：刪帳號、清工作階段。**關聯資料按資料表分別處理**：

- 信箱、裝置、兩步驟驗證、復原碼、臨時金鑰：一起刪。
- 活動紀錄、通知：保留（稽核需要），但不再關聯具體的人。
- 第三方綁定：刪。
- 外掛自己的表：外掛自己處理（核心不知道）。

要「徹底清」的站點，刪完還要清外掛表裡的 `user_id` 參照。

## 疑難排解

| 現象 | 原因 |
| --- | --- |
| 登入後立刻被彈到 `/activate` | 沒有任何已驗證的信箱 |
| 密碼對但登入失敗 | pepper 變了（資料庫和 `installed.php` 不是同一套） |
| 收不到驗證碼 | SMTP 沒設定，或信箱被策略擋了 |
| 裝置清單裡同一個瀏覽器出現多次 | `device_id` 存在 cookie 裡，清過 cookie 就是新裝置 |
| 後台顯示「從未登入」 | 該帳號從沒走過 `touchLogin()`（註冊後直接登入、點啟用連結的路徑也會寫） |

## 檢查清單

- [ ] 至少一種登入方式開著
- [ ] SMTP 可用（信箱驗證碼和啟用都靠它）
- [ ] 未驗證信箱的帳號會被攔到啟用頁（不是直接可用）
- [ ] 公共裝置的工作階段不會長期留著
- [ ] 註銷流程清掉了兩步驟驗證和復原碼
