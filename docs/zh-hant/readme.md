<p>
  <img src="https://nomenid.org/assets/brand/nomen-icon.svg" alt="Nomen" width="96" loading="lazy">
</p>

<h1>Nomen</h1>

自由的帳號星系。

Nomen 是一個自由軟體，用來給你的網站做帳號系統：註冊、登入、授權，它都管。你部署一份，名下的幾個站點就能共用同一套帳號，使用者只記一個身分，不用在每個站點重新註冊。

帳號資料存在你自己的伺服器上，不經過第三方。程式碼以 GPL-3.0-only 發布，可以自己部署、修改和分發。

技術棧是 PHP + MySQL / MariaDB / SQLite。

## 官方實例

- [nomenid.org](https://nomenid.org/)：官方站，帶站內文件（`/w`）、下載和版本資訊
- [id.caellab.com](https://id.caellab.com/)

兩個實例用的是同一個核心。

## 它是怎麼運作的

Nomen 只管帳號和身分，接入的站點各管各的業務。使用者在站點 A 點登入，會跳到 Nomen 完成認證，再帶著結果回到站點 A；去站點 B 時，已經登入過的身分可以直接用。

站點透過 OAuth 2.0 跟 Nomen 對接。標準的 OIDC 用戶端讀一下發現文件（`/.well-known/openid-configuration`）也能直接接入。

```
            Nomen
        （帳號 / 身分）
             │
     ┌───────┼───────┐
   站點 A   站點 B   應用 C
```

站點用不用 Nomen、是否和別的站點共用帳號，都由站點自己的管理者決定。

## 快速開始

1. 從[發布包](https://dl.caellab.com/file/nomen/)下載對應版本，解壓到站點目錄
1. 把 Web Root 指向 `public/`
1. 造訪站點，按安裝嚮導走完

也可以用命令列安裝：`php bin/nomen install`。

安裝完成和每次升級完成後，會向 nomenid.org 回報一次站點主機名稱、版本號和事件類型（安裝 / 升級），本機或內網安裝的站點不會發送。不想回報，就把 `config/report.php` 裡的 `enabled` 設成 `false`，安裝前或升級前設定都行。

Nginx 要加偽靜態，伺服器環境、定時任務和升級見下面的[部署](#部署)，其餘細節在 [INSTALL.nomen](INSTALL.nomen)。

## 功能

**帳號**

- 一個使用者名稱可以綁最多 5 個信箱，其中一個設為首選
- 六種登入方式：密碼、信箱驗證碼、臨時金鑰、Passkey（WebAuthn）、第三方登入、掃碼登入
- 第三方登入支援 GitHub、Google、Microsoft、CaelLabID，也能接任意標準 OAuth 2.0 提供方
- 登入狀態預設保持 30 天，每次使用順延，最長 90 天。勾選「這是公共裝置」後只在瀏覽器工作階段內有效
- 可以查看使用中的裝置，並單獨踢掉某個工作階段
- 頭像、語言、皮膚偏好，信箱管理，改密碼，註銷帳號

**安全**

- Passkey 無密碼登入；兩步驗證可以用 TOTP、信箱驗證碼、帳號密碼或已啟用的第三方登入，復原碼始終可用
- 登入方式和兩步驗證方式都能在後台逐個開關，也可以給站點指定預設登入方式，外掛還能註冊新的登入方式
- 忘記憑證時走申訴流程：使用者提交，管理員審核，通過後發一次性復原連結
- 算術驗證碼、登入和介面限流、CSP 等安全回應標頭

**對外提供身分與介面**

- OAuth 2.0 授權碼流程，PKCE 只接受 S256
- OpenID Connect：`/oidc/jwks.json`，id\_token 帶 nonce
- `/api/userinfo` 按 scope 返回 `sub`、使用者名稱、暱稱、頭像和信箱
- 開發者可以在開放平台上自己建立應用程式，設定回呼位址和 scope
- 唯讀的站點 API：`/nomen-api`
- Bot 金鑰（選用）：給指令碼、CI 和接入的站點簽發受限金鑰，按平台和 scope 授權，可以設站點白名單和有效期限，隨時撤銷

**家庭與未成年人保護（選用）**

- 家長同意機制，需要填家長信箱
- 家長可以重設孩子的密碼、暫時鎖定帳號，但看不到孩子的其他個人資料
- 按註冊時選擇的國家或地區，套用當地的同意年齡規則

**文件與搜尋**

- 內建文件頁：內文可以寫 Markdown，也可以寫 NomenCode；帶目錄、頁面樹側邊欄和上一頁/下一頁，改動都留快照，可以逐行比對。可匯入文件，自動產生 sitemap
- 站內搜尋預設查資料庫，也可以換成 Meilisearch、OpenSearch 或 Elasticsearch
- 站內通知

**管理與維運**

- Vue 單頁的管理後台：使用者、應用程式、接入點、復原工單、權限、日誌、終端、站點設定和外掛頁面
- 後台權限按群組分配：在「權限」頁給群組配能力，使用者詳情裡勾群組，選單和介面一起生效
- 裝更新、跑定時任務、清日誌、刪任意帳號、開啟終端這幾項能力，`*` 萬用字元帶不上，要單獨勾給群組；`superadmin` 群組全都有，安裝時建的管理員就在裡面
- 有終端權限的管理員，在後台「終端」頁敲 `sudo` 進入 Nomen Sudo Mode：打開驗證連結，Passkey、TOTP、信箱驗證碼、密碼都行。伺服器上用 `php bin/nomen sudo` 進的是同一套命令
- 後台可以直接建號、重設密碼，也能關掉某個帳號的兩步驗證；自己建、還沒滿 3 天的帳號可以刪，其餘的在 Nomen Sudo Mode 裡刪
- 活動日誌按輕重分成四檔，可按檔位、類型、執行者、目標篩選，能看欄位前後比對，也能匯出 CSV
- 站點健康檢查：PHP 與擴充、資料庫、目錄權限、cron、郵件、快取、更新、磁碟等，外掛可以追加檢查項
- 總覽頁的活動 / 新聞卡片可以上下排序，按管理員保存
- 定時任務只需要一條 cron。沒配 cron 也不影響使用，只是定時任務不會按點跑
- 後台自動更新：預設開啟，只自動裝修補版本；更新前備份資料庫和檔案，失敗自動回滾，官方發布包帶簽章校驗
- 快取支援 Redis、檔案、資料庫，Redis 連不上會自動降級
- 首頁的標題、按鈕、範本都能在後台改，也可以直接指定某個站內頁面當首頁

**介面與擴充**

- 25 種介面語言，預設語言和是否允許使用者切換由站長決定
- 皮膚可替換，隨包帶兩套，也可以自己寫；使用者可以在設定裡選擇用哪個
- 功能以外掛形式擴充
- 站點名稱、圖示、版權、頁尾、法律連結都能設定

部分功能預設關閉，可以在安裝時選，也可以裝完後改 `config/installed.php`。

---

## 部署

### 環境

| 元件 | 要求 |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| 資料庫 | MySQL 8+、MariaDB 10.6+ 或 SQLite 3.35+，三選一 |
| Composer | 只有從原始碼部署時才需要，發布包已經帶了 `vendor/` |
| Redis | 選用，用於限流、快取和多裝置踢出工作階段 |
| Node.js | 20.19+ 或 22.12+，只有改前端時才需要 |

### Nginx

需要加偽靜態規則：

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

少了這條，一般就是只有首頁能打開。伺服器改不了偽靜態的話，可以在安裝嚮導裡關掉「短位址」，改用 `index.php?page=…` 形式的位址。

資料庫準備、目錄權限、郵件、GeoIP 和疑難排解，見 [INSTALL.nomen](INSTALL.nomen)。

### 定時任務

不配 cron 也能用，但 Pages 的 sitemap 預先產生、外掛的定時任務和自動更新檢查都依賴它。加一行就行：

```cron
* * * * * php /path/to/nomen/bin/nomen schedule run >/dev/null 2>&1
```

寶塔面板在「計畫任務 → Shell 指令碼」裡新增，週期選每分鐘。

沒有 cron 的話，sitemap 會在請求時現算，外掛任務可以在後台手動執行。

### 升級

從 1.9.1 起推薦用 `bin/nomen deploy` 裝本機套件：它會先預演，確認後自動備份、跳過站點私有檔案、跑遷移。

```bash
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip
```

手動覆蓋也可以，注意保留這幾項：

- `config/installed.php`
- `.env`
- `data/`
- 上傳目錄

用 Git 部署的話，`git pull` 即可。更新完程式碼後執行：

```bash
php bin/nomen upgrade
php bin/nomen doctor
```

原始碼部署還要先跑一次 `composer install --no-dev`。`upgrade` 會執行核心和外掛的資料庫遷移，升級前的備份要求見[升級文件](INSTALL.nomen#升级)。

開了自動更新的站點，這些步驟後台會自己完成。

### 版本支援

從 1.20 起，每個次版本（x.y）有固定的支援週期，從 x.y.0 發布當天算：

| 階段 | 收什麼更新 | 時長 |
| --- | --- | --- |
| 功能支援 | 修復、小功能、安全修復 | 1 個月 |
| 安全支援 | 只收安全修復 | 到發布後 6 個月 |

日期在發布時就定下來，只會順延，不會提前。次版本大約每月一個。

1.11 到 1.17 的功能支援已經結束，安全支援到各自發布後 6 個月；1.11 之前的版本已全部停止支援。每條線的日期見[版本支援週期](docs/ops/version-lifecycle.nomen)。

停在不再支援的版本上收不到安全修復。後台「站點健康」的「Nomen 支援」一項會顯示目前版本的狀態。

---

## 維運

`bin/nomen` 是命令列入口，不依賴 Web 環境。完整說明見 [docs/cli.nomen](docs/cli.nomen)，下面是常用的幾個：

| 命令 | 作用 |
| --- | --- |
| `install` | 互動式安裝：建庫、匯入資料表、建管理員、寫 `config/installed.php` |
| `upgrade` | 覆蓋新版本檔案之後執行：核心遷移 + 外掛遷移 |
| `plugins enable <外掛>` | 啟用外掛：跑遷移、執行安裝回呼、寫 `config/plugins.php` |
| `deploy <套件.zip> [--dry-run]` | 裝本機發布套件：預演、備份、跳過站點私有檔案、跑遷移 |
| `doctor` | 自檢：擴充、目錄可寫、設定、資料庫連線、待執行的遷移 |
| `backup [目錄]` | 備份資料庫，預設放在 `data/backups/` |
| `restore <檔案>` | 從備份還原，還原前會先把目前資料庫再備份一次 |
| `user:passwd <帳號>` | 直接改密碼，同時撤銷該使用者的令牌 |
| `auth:reset` | 登入方式全關、進不去後台時，用它恢復預設 |
| `sudo [--as <帳號>]` | 進 Nomen Sudo Mode 的命令列終端，和後台終端共用一套命令 |
| `schedule run` / `schedule list` | 執行到點的任務 / 查看任務和下次執行時間 |
| `hooks [事件]` | 看鉤子被誰訂閱、外掛宣告了哪些鉤子 |
| `update status` / `check` / `run` / `reset` | 自動更新：查狀態、查新版、立即安裝、清除失敗記錄 |

另外還有 `migrate`、`user:grant-superadmin` / `user:revoke-superadmin`、`group:assign` / `group:remove`、`perms:list` 等，見命令列文件。

資料庫用 `php bin/nomen backup` 匯出，檔案直接備份站點目錄，快取和暫存檔可以排除，完整流程見[備份與還原](docs/integrate/backup-restore.nomen)。

健康檢查在後台「站點健康」頁，也可以請求 `GET /api/admin/site-health`。日誌位置和探針位址見[日常維運](docs/ops/maintenance.nomen)與[日誌與監控](docs/ops/logs.nomen)。

---

## 開發與擴充

加功能寫外掛，換介面寫皮膚，都不用動核心程式碼。

### 外掛

外掛放在 `plugins/<slug>/`，用 `plugin.json` 描述。放好目錄後跑 `php bin/nomen plugins enable <slug>`，它會跑遷移、執行安裝回呼並寫進 `config/plugins.php`；`plugins list`、`plugins disable`、`plugins uninstall` 同理。

外掛透過鉤子接入核心，清單裡可以宣告權限、設定、靜態資源、定時任務和生命週期回呼；`php bin/nomen hooks` 能看目前訂閱關係。

發布包自帶七個：

| 外掛 | 安裝時預設勾選 | 用途 |
| --- | --- | --- |
| [`pages`](https://github.com/NomenID/plugin-pages) | 是 | 站內文件 |
| [`open-platform`](https://github.com/NomenID/plugin-open-platform) | 是 | 開發者開放平台 |
| [`qr-login`](https://github.com/NomenID/plugin-qr-login) | 是 | 掃碼登入：拿手機上已登入的帳號，掃電腦上的 QR Code |
| [`totp-qr`](https://github.com/NomenID/plugin-totp-qr) | 是，命令列安裝除外 | 在本機產生兩步驗證 QR Code |
| [`geoip`](https://github.com/NomenID/plugin-geoip) | 否 | 按 IP 查國家和地點（需要自己裝 geoip2 和 mmdb） |
| [`search`](https://github.com/NomenID/plugin-search) | 否 | 站內搜尋 |
| [`api-code`](https://github.com/NomenID/plugin-api-code) | 否 | 識別碼綁定，透過 HTTP 介面發碼登入 |

還有三個不隨套件分發，需要時自己裝：`attribution`（記錄註冊來源）、`quick-central-login`（第一方應用程式免確認登入）、`site-notice`（登入 / 註冊頁提示條）。

開發文件：[外掛開發](docs/plugin-dev/index.nomen)

### 皮膚

皮膚放在 `skins/<slug>/`，用 `skin.json` 描述，可以覆蓋任何範本，整個帳號系統的外觀都能換。官方皮膚單獨發版，發布包裡帶了兩套：

| 皮膚 | 說明 |
| --- | --- |
| [`nomen-2026`](https://github.com/NomenID/skin-nomen-2026) | 預設皮膚（隨包） |
| [`nomen-2027`](https://github.com/NomenID/skin-nomen-2027) | 隨包，裝好就能在設定裡選；淺色 / 深色跟隨系統，帶星空背景 |
| [`nomen-ssr`](https://github.com/NomenID/skin-nomen-ssr) | 輕量皮膚（需要手動安裝） |

開發文件：[皮膚開發](docs/skin-dev/index.nomen)

### 前端與測試

前端用 Vue 3 + Vite，原始碼在 `frontend/`，建置產物輸出到 `public/assets/dist/`。從發布包部署的話不需要自己建置。

```bash
cd frontend
npm install
npm run build
```

測試不需要裝 Composer 依賴，涵蓋 TOTP、UNID、驗證碼、OIDC 等核心邏輯：

```bash
php tests/run.php
```

### 目錄結構

| 路徑 | 內容 |
| --- | --- |
| `src/` | 核心類別：路由、工作階段、資料庫、郵件、i18n、快取、活動日誌 |
| `controllers/` `templates/` | 請求處理和 PHP 範本 |
| `frontend/` | Vue + Vite 前端原始碼 |
| `public/` | Web 根目錄 |
| `bin/nomen` | 命令列工具 |
| `database/` | 資料表結構、遷移、種子資料 |
| `config/` | 應用程式、品牌、郵件、開放平台等設定 |
| `locales/` | 核心的 25 種語言詞條（外掛和皮膚的詞條在各自的 `i18n/` 裡） |
| `plugins/` `skins/` | 外掛和皮膚 |
| `docs/` | 隨包文件 |
| `tests/` | 測試 |
| `code-scripts/` | 建置和文件產生指令碼（不進發布包） |
| `scripts/` | 後台指令碼：通知郵件佇列、工作階段索引回填 |

---

## 文件

- [站內文件](https://nomenid.org/w)：安裝、設定、擴充開發、維運
- [docs/README.nomen](docs/README.nomen)：隨包文件的目錄和閱讀順序
- [INSTALL.nomen](INSTALL.nomen)：安裝、部署、升級
- [Bot 金鑰](docs/ops/bot-keys.nomen)：給指令碼和外部站點簽發受限金鑰
- [更新日誌](https://nomenid.org/w/changelog)和 [GitHub Releases](https://github.com/NomenID/Nomen/releases)：每個版本改了些什麼，以及下載
- [SECURITY.nomen](SECURITY.nomen)：安全漏洞回報

文件的來源檔用 NomenCode 寫（`README.nomen` 和 `docs/**/*.nomen`），倉庫裡的 `.md` 由 `php code-scripts/docs-build.php` 產生。

## 回饋與參與

問題、建議、文件勘誤，可以直接提 Issue，也可以透過[這個頁面](https://caellab.org/who-we-are/contact/)聯絡我們。

如果是安全問題，請先看 [SECURITY.nomen](SECURITY.nomen)，不要公開發布。

---

## 授權條款

| 範圍 | 授權條款 |
| --- | --- |
| 程式碼、範本、設定、語言詞條（核心倉庫和發布包） | [GPL-3.0-only](LICENSE) |
| 文件和說明文字（`docs/`、`README.md`、`INSTALL.md` 等） | [CZS v1](LICENSES/CZS-v1.txt) |
| 官方站 [nomenid.org](https://nomenid.org/) 的頁面內容（另有聲明的除外） | [CC BY-SA 4.0](https://creativecommons.org/licenses/by-sa/4.0/) |

軟體採用 GPL-3.0-only，僅限第 3 版，不含「或任何更新版本」。文件和說明文字採用 CaelLab Zero Subject License, Version 1（CZS v1），官方站的站內文件（`/w`）也按它授權。

程式碼、外掛、皮膚、文件和語言詞條由 NomenID Team 和其他貢獻者共同完成。版權行寫的是版權持有人，不是完整的作者名單。

### 關於 NOTICE

[NOTICE](NOTICE) 不是授權，也不附加任何條件，只是一些建議：

- 保留版權聲明、授權聲明和作者署名。分發時 GPLv3 本來就要求，自己部署的話只是建議。
- 保留 `/special/version` 版本頁，它列出了程式、PHP、資料庫、相依程式庫、外掛和皮膚的署名。外掛和皮膚各自的授權條款可能要求展示聲明，這一點需要你自己核對。
- 沒改過的 Nomen 可以繼續叫 Nomen；改過程式碼的 fork 建議換個名字。名字和 logo 不在 GPLv3 的授權範圍內，這只是請求，不是商標授權。
- 一旦分發，GPLv3 的全部要求重新生效：提供原始碼、保留版權和授權聲明、標註修改。改名不算分發，也不能免除這些義務。

頁面上的「Powered by Nomen」可以在 `config/brand.php` 裡關掉，隨你。

---

Copyright (C) 2025–2026 Yunyun (Wang Yaoze)
