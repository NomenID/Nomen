<h1>自動更新</h1>

自動更新預設開啟：更新來源指向官方發布來源，後台總開關預設開啟，後台排程器跑起來後每 12 小時檢查一次。預設只自動裝最後一位（patch）版本，第二位 / 第一位只提示。`config/autoupdate.php` 屬於站點自己，自動更新和升級包都不會覆蓋已存在的版本。

> ⚠️ **有特殊需求時先關自動更新。** 例如站點有自訂目錄、非標準資料庫、額外的上傳目錄、特殊備份需求：先在後台關掉總開關，改好 `config/autoupdate.php`，跑 `php bin/nomen update check` 確認能讀到發布來源，再決定要不要重新開啟，或改更新流程。不要一邊跑自動更新一邊改設定。

## 更新來源

`feed` 留空就用官方發布來源；填 `'off'` 才是完全不檢查更新：

```php
// config/autoupdate.php
return [
    'feed' => 'off', // 關掉更新檢查；刪掉這一項或留空則用官方源
    // ...
];
```

升級前的舊站點如果檔案裡還是 `'feed' => ''`，升級後也會依官方來源檢查，不需要手動改。

也可以用環境變數覆蓋：

```env
NOMEN_UPDATE_FEED=https://nomenid.org/official-api/releases/latest
NOMEN_UPDATE_SCOPE=patch
```

`/api/version` 只回報本站實際在跑的版本。官方發布資訊由 `official` 外掛在官方站提供 `/official-api/releases/latest`，它讀官方站的 `data/releases.json`；一般站點預設沒有這個介面，只要把 `feed` 指向官方位址即可（也可以指向任何同格式的靜態 JSON）。官方站要安裝並啟用 `official` 外掛，一般站不需要。這個外掛**不隨核心發布包分發**，介面和回傳檔案在官方站自己的 `config/plugins/official.json` 裡手寫：

```json
{
    "base_path": "/official-api",
    "routes": {
        "releases/latest": "data/releases.json"
    }
}
```

發版時只改 `data/releases.json`，外掛本身不用動。

## 允許自動更新的範圍

`scope` 預設 `patch`：**只允許最後一位變動**（`1.7.0 → 1.7.1`）。

| 值 | 允許自動安裝 |
| --- | --- |
| `patch`（預設） | 只允許 `x.y.z → x.y.z+1` |
| `minor` | 第二位也允許（`1.7 → 1.8`） |
| `major` | 第一位也允許（`1.x → 2.0`） |

第二位 / 第一位變動預設只提示、不自動裝；要放開就在設定裡顯式改 `scope`，或設環境變數 `NOMEN_UPDATE_SCOPE`。這跟 WordPress「安全 / 小版本預設自動，大版本 opt-in」是同一個思路，只是預設更保守。

## 優先級

發布來源給每次發布帶一個 `priority`：

| 優先級 | 意義 | 行為 |
| --- | --- | --- |
| `security` | 安全修復 | 繞過維護視窗，立即安裝 |
| `critical` | 嚴重問題 | 繞過維護視窗，立即安裝 |
| `normal`（預設） | 一般修復 | 在維護視窗內安裝 |
| `feature` | 功能更新 | 預設只提示；`min_priority` 設成 `feature` 才自動裝 |

`min_priority` 預設 `normal`，所以 `feature` 不會自動裝。

## 每站自己的計畫

都寫在 `config/autoupdate.php`：

```php
'interval' => 43200,      // 每 12 小時檢查一次（秒）
'check_at' => '03:30',    // 也可以改成每天固定時間；設置後優先於 interval
'window'   => '03:00-05:00', // 維護窗口；支持 23:00-02:00 跨午夜
'window_mode' => 'allow', // allow = 只在窗口內裝（白名單）；deny = 窗口內不裝（黑名單）
```

`window` 留空時兩種模式都不限制安裝時間（預設就是隨時可裝）。`window_mode` 預設 `allow`， 想反過來用就寫 `deny`，例如 `window => '09:00-18:00', window_mode => 'deny'` 表示上班時間不裝。

時間依 PHP 時區（`date_default_timezone_get()`）算。`security` / `critical` 不受視窗限制。

排程器本身每小時叫一次 `update.check`，由它決定這次該不該真的去查；沒配 cron 就不會自動跑，後台會提示。

## 備份：備份失敗就不更新

更新前會做兩份備份，任何一份失敗都直接中止，不動站點檔案：

- **資料庫**：呼叫 `php bin/nomen backup` 的邏輯（SQLite 用 `VACUUM INTO`，MySQL 用 `mysqldump`），檔案落在 `data/backups/`，權限 `0600`。逾時（預設 300 秒）也會中止。
- **檔案**：`data/updates/backup-<舊版本>-<時間>.zip`，至少包含：
  - 會被覆蓋 / 刪除的程式檔案；
  - 整個 `config/`（含 `installed.php`、`plugins.php`、`skins.php`、`autoupdate.php`）；
  - `.env`、`public/.user.ini`、`public/assets/brand/`；
  - `plugins/`、`skins/`、`templates/`；
  - 頭像 / 證明材料 / 開發者圖示（可在 `backup.uploads` 關掉）；
  - `data/oidc-key.json`、`data/build.json` 等。
- 備份包會重新打開做完整性驗證，條目數和檔案清單都要對得上；體積超過 `backup.max_mb`（預設 512 MB）就中止，避免把磁碟寫滿。
- 站點自己的額外檔案用 `backup.extra` 加進來，用 `backup.exclude` 排除。

### 保護站點自己的檔案：`protect`

更新只認識兩類檔案：**程式檔案**跟著版本走，**站點私有檔案**永遠不碰。後者在 `src/PackageRules.php` 裡定義， 包括 `.env`、`config/installed.php`、`config/plugins.php`、`config/skins.php`、`data/`、`config/plugins/`、 `public/nomen-install/`、上傳目錄、`public/.user.ini`。自動更新和 `bin/nomen deploy` 用的是同一份規則。

在這之外，如果你在站點上放了程式不知道的東西——自訂首頁範本 `config/home-<slug>.php`、手動安裝的 PHP 依賴、 自己寫的靜態頁——**寫進 `config/autoupdate.php` 的 `protect`**：

```php
'protect' => [
    'config/home-acme.php',
    'public/assets/enterprise',
],
```

寫目錄就整棵子樹都受保護。`protect` 裡的路徑更新時既不覆蓋也不刪除。

`vendor/`、`composer.json`、`composer.lock`、`config/` 下的其他檔案、`public/assets/brand/` 屬於「已存在就保留」， 缺的才補——所以手動安裝的依賴不會因為一次更新消失。唯一跟著新版走的是 `config/app.php`（版本號和新設定鍵靠它下發）。

**這些規則是給裝包邏輯用的。** 如果你繞過 `bin/nomen deploy`、改用 `rsync --delete`，它不認識 `protect`， 站點私有檔案照樣會被刪。要嘛用 `bin/nomen deploy`，要嘛用 `php bin/nomen deploy:exclude` 生成 rsync 參數。

**回滾只恢復程式檔案。** 資料庫遷移是增量的，不會自動回退；遷移失敗時從 `data/backups/` 裡更新前那份資料庫備份恢復。備份裡可能含密碼雜湊和密鑰，不要放進 web root，也不要外傳。資料庫備份不會自動清理，定期手動清 `data/backups/`。

## 一次更新做了什麼

1. 讀 `config/autoupdate.php` 和發布來源，比較版本、範圍、優先級。
1. 拉一次更新策略（`policy_url`，預設官方站），確認這個版本要不要簽章、信哪幾把公鑰。
1. 下載發布包到 `data/updates/`，驗證 SHA-256；沒有可用的雜湊值就拒絕。 需要簽章的話，接著取同目錄的 `.sig` 驗簽，驗不過就停在這一步。
1. 安全解包（拒絕 `..`、絕對路徑、反斜線、符號連結、超大包），核對包內版本。
1. 打檔案備份、匯出資料庫；任何一步失敗就停在這裡。
1. 進入維護模式，訪客看到 503；覆蓋檔案、跑核心和外掛遷移、清快取。
1. 退出維護模式，回訪 `/api/version` 確認新版本確實生效。
1. 成功：寫更新清單、記活動日誌、發成功郵件；失敗：自動回滾檔案、發失敗郵件。

覆蓋時會跳過站點自己的東西。完整清單在 `src/PackageRules.php`，這裡只給個輪廓——文件裡再抄一份，就等於多一個會漂移的地方：

- **永遠不覆蓋、不刪除**：`.env`、`config/installed.php`、`config/plugins.php`、`config/skins.php`、`public/.user.ini`、`data/`、`config/plugins/`、`public/nomen-install/`、頭像 / 證明材料 / 開發者圖示目錄
- **已存在就保留**：`vendor/`、`composer.json`、`composer.lock`、`config/` 下除 `app.php` 的其他檔案、`public/assets/brand/`
- **跟著新版走**：`config/app.php`，以及上面之外的其餘程式檔案

## 發布包簽章

發布包旁邊可以放一個 `<包名>.sig`，內容是 Ed25519 簽章：

```json
{"key_id": "nomen-2026", "alg": "ed25519", "sig": "<base64，64 字節>"}
```

簽章覆蓋的是包的 SHA-256 摘要，不是整份 zip。公鑰兩處來源：核心內建的官方公鑰，和 `config/autoupdate.php` 的 `trusted_keys`（`key_id => base64` 的 32 位元組公鑰）。

官方內建兩把：`nomen-2026`（主用，指紋 `9e806c401ddbb82a`）、`nomen-2027`（備用，指紋 `a03b4a1b6818728c`），指紋是公鑰 SHA-256 的前 16 位。備用鑰平時不用，主鑰外洩時依 下一節「換鑰 / 撤銷」接手。

- 公鑰一把都沒配時跳過驗簽，只記一條日誌——自建來源不至於被卡住。
- 配了公鑰但更新來源沒給 `.sig`，或驗不過，這次更新中止，不動站點檔案。
- 想徹底關掉：`verify_signature` 設 `false`（或環境變數 `NOMEN_UPDATE_VERIFY_SIGNATURE=0`）。關了之後只看 SHA-256，等於把信任全交給更新來源。
- 哪些版本必須帶簽章、哪些公鑰算數，還可以由下一節的「更新策略」調整（策略也簽章，改不了就是改不了）。

發布方簽署，兩種方式：

```bash
# 打包時順手籤（NOMEN_SIGNING_KEY_ID 不給就是 nomen-2026）
NOMEN_SIGNING_KEY=/path/to/secret.txt NOMEN_SIGNING_KEY_ID=nomen-2026 \
  php code-scripts/build-dist.php

# 或者給已經打好的包補籤
php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
```

`build-dist.php` 沒拿到 `NOMEN_SIGNING_KEY` 時會提示「未簽章」並繼續打包；這樣的包發出去，配了公鑰的站點會拒絕更新。

私鑰走 `NOMEN_SIGNING_KEY` 指的檔案（base64 的 64 位元組私鑰），不要放進倉庫和 CI。生成一對新密鑰：

```bash
php -r '$k = sodium_crypto_sign_keypair();
echo "public: ", base64_encode(sodium_crypto_sign_publickey($k)), "\n";
echo "secret: ", base64_encode(sodium_crypto_sign_secretkey($k)), "\n";'
```

公鑰填進 `trusted_keys`（或核心內建），私鑰存到 `NOMEN_SIGNING_KEY` 指的檔案裡。

## 更新策略：要不要簽章、信哪幾把鑰

有些事不該等使用者升級才能改：某個版本想放寬成「不要求簽章」，或者某把私鑰外洩了要立刻停用。 所以更新前會拉一份很小、**也簽了章**的策略：

```
GET https://nomenid.org/api/update-policy
```

回傳的就是簽好的那份檔案，`Cache-Control: public, max-age=1800`，帶 ETag；站點沒簽過策略時回傳 404， 用戶端依本地預設處理。換位址改 `config/autoupdate.php` 的 `policy_url`（留空或 `off` = 不拉）。

### 策略裡有什麼

`php bin/nomen policy:sign` 讀 `data/update-policy.source.json`，寫 `data/update-policy.json`：

```json
{
  "signed_from": "1.11.3",
  "unsigned": [],
  "revoked_keys": [],
  "add_keys": {},
  "expires_at": "2027-12-02T00:00:00Z"
}
```

| 欄位 | 作用 |
| --- | --- |
| `signed_from` | 這個版本及以後必須帶 `.sig`；更低的舊版本不追著要 |
| `unsigned` | 例外：明確允許不帶簽章的版本（例如來不及簽的快照版） |
| `revoked_keys` | 撤銷的 `key_id`，它簽的包和策略都不再接受 |
| `add_keys` | 新增公鑰 `key_id => base64`，不用發新版就能加 |
| `expires_at` | 過期時間，不寫預設一年；過期後依本地預設判斷 |

簽章覆蓋的是 `payload`（一段 base64 的規範 JSON），外面套 `{"payload": "...", "sig": {...}}`。 驗簽只用**內建公鑰 + `trusted_keys`**，不用策略自己新增的鑰——信任不能自己給自己發。

### 站點怎麼用它

- 拉到、驗過、沒過期：依 `signed_from` / `unsigned` 判斷這個版本要不要簽章，公鑰依 `add_keys` / `revoked_keys` 增減。
- 拉不到、驗不過、過期：退回本地預設（配了公鑰就要求簽章），日誌裡留一條。**不會因為介面掛了就把驗證關掉。**
- 本地快取 6 小時（`data/updates/policy.json`），不會每次檢查都連官方站。

### 換鑰 / 撤銷

1. 生成新鑰（見上一節），把新公鑰寫進 `add_keys`，用**還沒撤銷的舊鑰**簽一份新策略。
1. 站點拉到之後，新鑰就進信任清單了；下一個包可以用新鑰簽。
1. 舊鑰外洩時，用新鑰再簽一份，把舊 `key_id` 寫進 `revoked_keys`。舊鑰簽的包和策略從此都不認。

順序不能反：先加新鑰、再發新鑰簽的包、最後撤銷舊鑰。反過來會讓還停在舊策略的站點驗不過新包。

### 自建來源

自建鏡像用官方包，內建公鑰就能驗，什麼都不用改。完全自己打包發布時，兩種做法：

- 自己簽策略：`policy_url` 指向自己的站，`trusted_keys` 填自己的公鑰，用 `php bin/nomen policy:sign` 簽；
- 乾脆不拉：`policy_url` 設 `off`，回到「有公鑰就要求簽章」的本地判斷。

## 日誌與狀態

都在 `data/updates/`：

| 檔案 | 內容 |
| --- | --- |
| `state.json` | 上次檢查、待安裝版本、失敗記錄、停止更新提醒、最近 10 次結果 |
| `update.log` | 每一步的 JSON 行日誌，超過 2 MB 轉成 `.1` |
| `manifest.json` | 上一次自動更新裝了哪些檔案（下次據此清理舊檔案） |
| `backup-*.zip` | 檔案備份，預設保留最近 5 份 |
| `update.lock` | 同一時間只允許一個更新程序 |

後台「設定 → 更新日誌」是獨立一張卡片：依 ERROR / WARNING / INFO 篩選（標籤上帶條數）、 關鍵字搜尋（同時搜步驟名稱和內容）、100 條一頁、新的在最前面；「Download」拿到的是原始 `update.log`（含輪轉出去的 `.1`），頁面上篩不動的時候直接拿去 grep。更新正在跑時面板會 自動重新整理，日誌兩分鐘沒再寫就停下來，不會一直空轉。

CLI 用 `php bin/nomen update status` 看最近 10 條。

## 停止更新提醒

發布來源可以帶 `min_supported`（全域底線）、`support`（依分支）和 `active_until` / `security_until`（功能支援、安全支援截止日）。目前版本低於 `min_supported`，或是它所在的分支到了 `eol`，後台設定卡和「站點健康」都會提示。安全支援期的分支在「站點健康」的「Nomen 支援」一項裡顯示為黃色，並帶上截止日期；功能支援期是綠色；更新來源連不上、自建版本或站長關了更新來源時顯示「無法判斷」，不會標紅。

停止更新的分支不會直接跳到最新版：

- 本分支還有更高的版本（通常是最後一版修補程式）→ 先把那一版裝上，裝完下一次檢查才提示跨分支。
- 跨分支的升級**永遠不自動裝**，後台會給一條建議路徑，例如 `1.7.3 → 1.8.5`，由管理員點「立即更新」或跑 `php bin/nomen update run`。

## 失敗與重試

- **下載失敗、雜湊不對、解包失敗、磁碟滿**：暫時性失敗，第一次不發郵件，一小時後自動重試；連續兩次失敗才發失敗郵件。
- **備份失敗 / 備份過大 / 資料庫匯出失敗**：直接中止，不動檔案。
- **覆蓋失敗、遷移失敗、回訪發現站點沒起來**：自動解壓備份回滾，發失敗郵件。
- **回滾也失敗**：發緊急郵件，後台保留失敗記錄並暫停同一版本的自動重試。
- 處理完可以在後台點「清除失敗記錄」，或執行 `php bin/nomen update reset`。

## 手動操作

後台「設定 → 自動更新」發現新版本後會顯示「立即更新到 x.y.z」。點它只是**排隊**，由排程器在下一分鐘執行（核心任務 `update.manual`），頁面會輪詢進度。管理員手動安裝會繞過自動開關、`scope`、`min_priority` 和維護視窗，但仍然走 preflight、檔案 / 資料庫備份和失敗記憶；上次失敗過的版本要先「清除失敗記錄」。排隊請求 10 分鐘沒被排程器接手就作廢。

```bash
php bin/nomen update status   # 看狀態、上次結果、最近日誌
php bin/nomen update check    # 只查版本，不安裝
php bin/nomen update run      # 立即查並安裝（仍受自動開關、scope、優先級、窗口限制）
php bin/nomen update reset    # 清除失敗記錄
```

## PHP 沒有 CA / 伺服器連不上更新來源

有些 PHP 環境沒裝 CA 憑證，伺服器自己請求發布來源會失敗（`update.log` 裡是 `更新源不可達`）。後台「設定 → 自動更新」的「用瀏覽器檢查」可以讓瀏覽器直接讀發布來源：只發一個 GET，把版本號顯示在頁面上。**結果只留在頁面的記憶體裡，不向本站寫回任何內容，也不會啟用「立即更新」**——安裝仍然需要伺服器能存取更新來源。要根治就修 PHP 的 CA：更新系統的 `ca-certificates`，或在 `php.ini` 裡設定 `openssl.cafile` / `curl.cainfo`。

發布來源（官方站的 `official` 外掛）對這條 GET 回傳 `Access-Control-Allow-Origin: *`；第三方發布來源也要允許跨域，瀏覽器才讀得到。

## 發布來源格式

兩種形狀都認，用戶端看 `support` 在不在來決定用哪套規則。

**單條**（舊格式，只有一個「最新版本」）：

```json
{
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

**依分支列**（同時維護多個分支時用）：

```json
{
  "version": "1.9.0",
  "min_supported": "1.8.0",
  "support": {
    "1.9": { "active_until": "2027-01-08", "security_until": "2027-06-08" },
    "1.8": { "active_until": "2026-12-20", "security_until": "2027-05-20", "last": "1.8.5" },
    "1.7": { "status": "eol", "last": "1.7.3" }
  },
  "releases": [
    { "version": "1.9.0", "branch": "1.9", "download": "https://dl.caellab.com/file/nomen/nomen-1.9.0.zip", "sha256": "<64 位>", "priority": "feature" },
    { "version": "1.8.5", "branch": "1.8", "download": "https://dl.caellab.com/file/nomen/nomen-1.8.5.zip", "sha256": "<64 位>", "priority": "security" }
  ]
}
```

`status` 只有三個值：`active`（正常發版）、`maintenance`（只收安全修復）、`eol`（停止支援，可帶 `last` 指向最後一版）。從 1.20 起，分支可以只寫 `active_until` / `security_until`（`YYYY-MM-DD`），用戶端依日期現算階段：安全期過了算 `eol`，功能期過了算 `maintenance`，到期日當天仍算支援。顯式寫 `status: eol` 可以提前終止；沒有日期時才用 `status`。`until` 等同於 `security_until`，留給舊用戶端。沒列出來的分支依 `eol` 處理。

用戶端怎麼挑：

| 目前情況 | 裝哪個 | 會不會自動裝 |
| --- | --- | --- |
| 本分支有更高版本 | 本分支最高 | 依 `scope` 判斷（預設只裝最後一位） |
| 分支 `active` / `maintenance`，沒有更高版本 | 不動 | — |
| 分支 `eol` 或不在 `support` 裡 | 最近的高一級受支援分支，附升級路徑 | **不會**，只提示 |
| 沒有 `support` 表（舊格式） | 全域最高版本 | 依 `scope` 判斷 |

發版時用 `build-dist.php --feed=<現有 releases.json>`：它會把這一條合併進 `releases`、保留 `support`，並給每條發布帶上 `min_supported`。日期過了不用改檔案，用戶端依日期降級；要提前終止分支就手寫 `status: eol`。

舊用戶端（1.9.0 及更早）讀清單時只取版本最高的一條，行為和單條格式一樣，不會被新格式帶崩。

## 兩個環境注意點

- **cron 用 root 跑也可以**：覆蓋出來的檔案會依 `public/index.php` 的擁有者自動改回去，不會變成 root 擁有者。
- **opcache 關了時間戳驗證時**（`opcache.validate_timestamps=0`），檔案更新後 FPM 還在跑舊程式碼，回訪會看到舊版本並觸發回滾。要嘛打開時間戳驗證（建議），要嘛在更新後手動 reload PHP-FPM。

## 排錯

- **後台提示更新檢查已關閉**：`config/autoupdate.php` 的 `feed` 被設成了 `'off'`，或填的位址不是 http(s) 位址。改回官方位址（或刪掉 `feed` 這一項）即可。
- **一直「已是最新」但官方已經發版**：檢查 feed 是否可達，或執行 `update check` 看具體錯誤。
- **伺服器報「更新來源不可達」但瀏覽器能打開**：PHP 缺 CA，先修 CA；暫時可以用後台「用瀏覽器檢查」看版本，但它只能提示，不能安裝。
- **收不到郵件**：後台「設定」裡的郵件狀態會顯示是否已設定；`update.log` 裡也有 `email` 步驟。
- **更新後站點 503**：先看 `data/maintenance.json` 是否還在（正常更新結束會刪掉，最多 15 分鐘自動過期）；再看 PHP 錯誤日誌和 `data/updates/update.log`。
- **想徹底關掉**：後台關總開關，或把 `feed` 設成 `'off'`；已經安裝的版本不會回退。
