<h1>安全策略</h1>

這一頁是「出廠設定裡哪些是安全相關的、別亂動」。部署層面的（nginx、權限、備份）在 [反向代理](integrate/reverse-proxy.nomen) 和 [備份還原](integrate/backup-restore.nomen)。

## 密碼雜湊

演算法和參數在 `config/passwords.php`，預設 `auto`：主機有 Argon2id 且 `memory_limit` 放得下 （PHP 預設要 64 MiB）就用 Argon2id，否則自動改用 bcrypt。

- 低記憶體主機不必直接換 bcrypt：把 Argon2id 降到 OWASP 的最低參數 `'memory_cost' => 19456, 'time_cost' => 2, 'threads' => 1` 更划算。 注意這只影響新雜湊；已有 Argon2id 雜湊驗證時仍要按它自己的 `memory_cost` 分配記憶體。
- 完全沒編 Argon2 的 PHP 會退到 bcrypt，日誌裡有一條 `[SECURITY] 密码哈希配置已降级`； 站點健康會把它標成 `recommended`。
- bcrypt 路徑的 pepper 走 HMAC-SHA-384 預雜湊，不會撞上 bcrypt 的 72 位元組截斷。
- 換演算法 / 換參數**不會讓老用戶登不上**：驗證按資料庫那條雜湊自己的演算法走。
- 老雜湊在登入成功時自動改寫（`upgrade => 'on_login'`）；無 pepper 的歷史雜湊也走這條路。 改成 `off` 就只等用戶自己改密碼。
- **別在控制器裡直接呼叫 `password_hash`**，統一走 `Nomen\Src\Password`，否則換演算法時會有漏網的。

## pepper

pepper 拼在明文後面（Argon2id）或作為 HMAC 金鑰（bcrypt），不存庫。

- 存在 `.env` 的 `APP_PEPPER`（或 `installed.php` 的 `pepper`）。
- **有用戶之後絕不能改**：改了所有密碼都驗不過，而且無法回滾。
- 沒設定時啟動會往日誌寫 `[SECURITY] APP_PEPPER 未配置`。

## CSRF

所有 POST 表單都帶 token，`Csrf::field()` 輸出，`Csrf::verify()` 校驗。

- 外掛自己的 POST 處理函式要自己呼叫 `Csrf::verify()`，路由層不做。
- 站點 API 的寫模組也要自己校驗（核心只管讀權限）。
- 後台的表單用 `data-admin-ajax` 時，token 由外層接管，但**表單裡仍然要有 `Csrf::field()`**。

## 登入防護

| 設定 | 預設 | 作用 |
| --- | --- | --- |
| `login_captcha_threshold` | 5 | 單 IP 每分鐘登入嘗試超過這個值才要驗證碼 |
| `login_ip_hard_limit` | 20 | 單 IP 每分鐘硬上限，超過了直接拒 |
| `login_failed_method_ttl` | 900 | 「剛才這個方式沒成功」的提醒保留多久 |
| `two_factor_pending_ttl` | 600 | 二驗待驗證工作階段的有效期 |

限流按 **IP** 算。前面有 CDN 時必須透傳真實 IP，否則一個辦公室共用一個限流桶。

## API 限流

| 端點 | 限制 |
| --- | --- |
| `POST /oauth/token` | 30 次 / 分鐘 / IP |
| `GET /api/userinfo` | 60 次 / 分鐘 / IP |
| `GET /api/token-info` | 30 次 / 分鐘 / IP |
| `GET /api/version` | 60 次 / 分鐘 / IP |
| `GET /auth/<slug>/redirect` | 120 次 / 分鐘 / IP |

超過了回 429，帶 `Retry-After`。

## 工作階段

| 項目 | 值 |
| --- | --- |
| 未登入訪客 | `session_lifetime`（2 小時） |
| 登入後滑動有效期 | `login_ttl`（30 天，每次訪問續期） |
| 登入後硬上限 | `login_max_ttl`（90 天，從登入時刻算） |
| 公共設備 | 瀏覽器工作階段 cookie，關瀏覽器即失效 |

PHP 的 `gc_maxlifetime` 提到 90 天（PHP 只能全域設定），所以匿名工作階段的伺服器端資料也留 90 天。

## 權杖

- access / refresh token **只存雜湊**，明文只在簽發那一次返回。
- 授權碼 10 分鐘、access 1 小時、refresh 180 天。
- refresh 一次舊的立刻失效（輪換）。
- `sub` 按應用程式生成，應用程式之間無法串號。

## 回應標頭

`public/index.php` 裡全域設定：

```
X-Content-Type-Options: nosniff
X-Frame-Options: DENY
Referrer-Policy: strict-origin-when-cross-origin
Content-Security-Policy: frame-ancestors 'none'; base-uri 'self'; object-src 'none'
```

HSTS 交給 nginx 統一加，程式碼裡不重複。**別把 CSP 收緊到禁止內嵌指令碼**——版型裡有防閃的內嵌指令碼， 會白屏。

## 上傳

- 頭像 135×135、2MB 上限，落在 `public/assets/avatars/`。
- 證明材料落在 `public/assets/recovery/`，單張 1MB、最多 5 張。
- 外掛靜態資源只發白名單類型（css/js/圖片/字型/json），路徑不能跳出 `assets/`。
- **上傳目錄不能執行 PHP**：`public/assets/*` 下的 `.php` 應該由 nginx 拒絕執行。

## 除錯開關

`.env` 的 `APP_DEBUG`：開著時 500 頁面帶例外類型、檔案行號和呼叫堆疊。

**線上永遠關著。** 交付前檢查：

```bash
grep -i '^APP_DEBUG' .env
```

## 外掛和皮膚

外掛跑的是全權限 PHP，皮膚模板也是直接 `require`。**安裝第三方擴充等於把站點程式碼權限交給它**， 只裝信得過的。核心的幾個不變量（密碼、二防、恢復審核）**不做成可改結果的鉤子**。

## 密碼策略

沒有強制的複雜度規則（長度、字元種類）——這類規則實際收益低，還催生 `Password1!`。 真正起作用的是：

- Argon2id（主機不支援時 bcrypt）+ pepper；
- 登入限流 + 驗證碼；
- 可選的兩步驗證；
- 帳號恢復流程要人工審核。

要加自己的規則，在 `handleRegister` 裡加校驗；雜湊統一走 `Nomen\Src\Password`， 別在控制器裡直接呼叫 `password_hash`。

## 自查清單

- [ ] `APP_PEPPER` 是隨機的、備份過、從沒改過
- [ ] `APP_DEBUG` 線上關閉
- [ ] CDN 透傳真實 IP（限流才有意義）
- [ ] 上傳目錄不執行 PHP
- [ ] 裝了外掛 / 皮膚的都是信得過的
- [ ] 兩步驗證按需開啟，且 SMTP 可用
- [ ] 備份檔案不在 web root
