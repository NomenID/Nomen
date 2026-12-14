# config/app.php

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼重新產生即可；手改會被覆寫。
>
> 來源：`config/app.php`

框架主設定：版本號、安全參數、工作階段有效期、限流門檻、選用功能開關、資料庫和 Redis 連線。大部分鍵可以由 `.env` 或安裝程式產生的 `config/installed.php` 覆寫，表格中的「預設值」是這兩者都沒寫時使用的備用值。

共 59 項。

## Basics

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `name` | — | ← brand.name | 取自 `config/brand.php` 的 `name` |
| `version` | — | 1.17.3 | 版本號，整個儲存庫只有這一處；發版改這裡，打包腳本從它取套件名稱 |
| `base_url` | — | ← brand.base_url | 取自 `config/brand.php` 的 `base_url` |

## Security

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | 警告：pepper 是所有密碼雜湊的一部分。正式上線後絕不能改；改了會讓所有既有密碼都無法驗證，而且無法復原。 |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | 目前未使用；保留給未來使用。 |
| `csrf_enabled` | — | true | 是否驗證 CSRF token。正常別關，關了所有表單都沒有跨站防護 |

## Session

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `session_lifetime` | — | 7200 | 未登入訪客的 cookie 有效期：2 小時 |
| `session_name` | — | ← brand.session_name | 取自 `config/brand.php` 的 `session_name` |
| `login_ttl` | — | 2592000 | 登入後的預設有效期：30 天沒活動就要重新登入；每次造訪都會延長。 |
| `login_max_ttl` | — | 7776000 | 從登入那一刻起算的硬上限：90 天，之後必須重新登入。 |
| `login_captcha_threshold` | — | 5 | 登入保護：每分鐘每 IP 的登入嘗試次數超過此值就要求輸入驗證碼 |
| `login_ip_hard_limit` | — | 20 | 每分鐘每 IP 登入嘗試次數的硬上限；超過就拒絕 |
| `two_factor_pending_ttl` | — | 600 | 待完成的第二因素工作階段有效期（秒） |
| `login_failed_method_ttl` | — | 900 | 登入頁記住「這個方法已經試過」多久（秒）；之後提示會消失，隔天再來不會覺得莫名其妙。 |
| `support_email` | — | ← brand.support_email | 給使用者看的公開聯絡信箱；這裡別放個人管理信箱。 |
| `admin_notify_email` | — | ← brand.admin_notify_email | 「新工單」管理員通知的收件人：管理員自己的信箱，和 support_email 分開。通知按下面的 admin_notify_window 分批寄，不是一張工單一封信。 |
| `recovery_ctx_ttl` | — | 7200 | 申訴頁上帳號復原的帳號情境有效期（秒） |
| `recovery_submit_limit` | — | 5 | 每 IP 可提交的申訴次數 |
| `recovery_submit_window` | — | 3600 | 上面那個限制的統計窗口（秒） |
| `recovery_token_ttl` | — | 604800 | 復原登入連結的有效期（秒） |
| `recovery_attach_max_bytes` | — | 1048576 | 每張圖片的佐證上限（1 MB；更大的檔案會被拒絕） |
| `recovery_attach_max_count` | — | 5 | 每次申訴最多附幾張圖片 |
| `recovery_attach_tmp_ttl` | — | 7200 | 還沒提交的暫存圖片會保留多久（秒） |
| `recovery_upload_limit` | — | 40 | 每 IP 每小時可上傳次數 |
| `recovery_upload_window` | — | 3600 | 上面那條上傳次數上限的統計窗口（秒） |
| `admin_notify_window` | — | 86400 | 「新工單」管理員通知的限流窗口（秒）。窗口全站共用：窗口內第一張工單會立刻寄一封摘要信，同窗口內後面的工單先存著不寄信，併入下一個窗口。86400 = 一天最多一封（要求的預設值）；想加快通知就調小。 |

## OAuth

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | 授權碼有效期：10 分鐘 |
| `access_token_ttl` | — | 3600 | 存取權杖有效期：1 小時 |
| `refresh_token_ttl` | — | 15552000 | 重新整理權杖有效期：180 天 |
| `token_hash_algorithm` | — | sha512 | 權杖雜湊演算法（讓舊的 SHA-256 紀錄仍可驗證） |

## features

選用功能：全部預設關閉，站點只開啟自己需要的。guardians 家族與未成年監護（家長同意、家長信箱、家庭頁）country 註冊時填寫國家 / 地區（含按 IP 預填）。安裝程式的「擴充功能」步驟可以開啟它們；之後改 config/installed.php 的 features 區段，或用環境變數。

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `features.guardians` | — | 關（用 FEATURE_* 或 `installed.php` 開啟） | 家族與未成年監護：家長同意、家長信箱、家庭頁 |
| `features.country` | — | 關（用 FEATURE_* 或 `installed.php` 開啟） | 註冊時填寫國家 / 地區（含按 IP 預填） |
| `features.botkeys` | — | 關（用 FEATURE_* 或 `installed.php` 開啟） | — |

## 其他

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | 未登入且瀏覽器語言對不上任何語言時的語言備援；安裝程式的「站點」步驟會設定它。 |
| `language_allow_switch` | — | true | 關掉時站點永遠用預設語言：語言選擇器、?lang=、每個帳號的語言偏好都會失效。 |

## Database

driver 是 mysql / mariadb / sqlite；SQLite 用 path，相對專案根目錄；其他欄位會被忽略。

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite`；寫 `sqlite` 時只看 `path` |
| `db.host` | `DB_HOST` | 127.0.0.1 | MySQL 主機名稱或 IP |
| `db.port` | `DB_PORT` | 3306 | MySQL 連接埠 |
| `db.name` | `DB_NAME` | nomen | 資料庫名稱 |
| `db.user` | `DB_USER` | nomen | 資料庫帳號。每個資料庫用自己專屬的帳號，別用 root |
| `db.pass` | `DB_PASS` | '' | 資料庫密碼 |
| `db.path` | `DB_PATH` | database/nomen.sqlite | SQLite 檔案路徑，相對路徑以專案根目錄為準 |

## Redis

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Redis 主機名稱或 IP |
| `redis.port` | `REDIS_PORT` | 6379 | Redis 連接埠 |
| `redis.db` | `REDIS_DB` | 0 | Redis 資料庫編號，和別的程式共用實例時錯開 |
| `redis.password` | `REDIS_PASSWORD` | '' | Redis 密碼，沒設密碼就留空 |

## Cache

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | 檔案快取目錄上限；最舊的項目先被逐出。0 = 無上限。 |

## OAuth scopes

可用的 OAuth scopes

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `scopes.openid` | — | 基本個人資料 | 只給 `sub`，身分識別 |
| `scopes.profile` | — | 使用者名稱、顯示名稱、頭像 | 顯示名稱和頭像 |
| `scopes.email` | — | 已驗證的信箱 | 已驗證的信箱 |
| `scopes.gender` | — | 性別 | — |
| `scopes.birthdate` | — | 出生日期 | — |
| `scopes.bot.keys` | — | 代你建立和管理 Bot 金鑰 | — |

## scope_risks

授權頁的風險檔位（low / medium / high）。沒寫的走核心預設（見 OAuthClients）：身分類低、聯絡方式和資料類中、能替使用者動手的高。外掛補的 scope 預設 high。

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |

## 其他

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | WebAuthn 的 RP ID，必須和瀏覽器網址列的站點一致 |
| `webauthn_rp_name` | — | ← brand.name | WebAuthn 彈窗裡顯示的站點名稱 |
