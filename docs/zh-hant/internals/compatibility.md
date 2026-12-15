<h1>相容性與升級</h1>

## 版本號在哪

只有一處：`config/app.php` 的 `version`。`build-dist.php` 從它取套件名稱，`/special/version` 顯示它， `/api/version` 回報它。

`/api/version` **只回報本站實際在跑的版本**（quickbuild 的 `+qb` 後綴也原樣回傳），不再分「最新正式版 / 本站版本」兩檔。

判斷有沒有新版看發布源：官方網站由 `official` 外掛提供 `/official-api/releases/latest`（讀 `data/releases.json`）， 一般網站預設沒有這個介面，只在 `config/autoupdate.php` 裡把 `feed` 指向官方位址。發布源帶下載位址、 SHA-256、優先順序和最低支援版本。

## 升級流程

最穩的是讓程式自己裝——它認識網站私有檔案，會自己備份、自己跑遷移：

```bash
# 1. 备份（库 + 文件），备份别放 web root
mysqldump --single-transaction -u<用户> -p <库> > /tmp/nomen-$(date +%Y%m%d).sql
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot <站点目录>

# 2. 装包：先预演，再执行
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip

# 3. 验版本
curl -s https://<域名>/api/version
```

`deploy` 和自動更新走同一個 `UpdatePackage`：同一份規則、同一個預演、同一個檔案備份。 `--dry-run` 印出的「跳過」清單就是網站自己的東西，一個位元組都不動。

`upgrade` 做四件事：跑核心遷移、補 UNID（分批 500 行）、更新版本紀錄、清暫存快取。 **它不會**改 `config/` 裡的東西，也不會動外掛。

外掛單獨跑：

```bash
php bin/nomen plugins migrate
```

### 手動替換檔案時

排除清單別手抄，用指令產生：

```bash
php bin/nomen deploy:exclude
```

輸出一行現成的 rsync 參數，規則和裝套件邏輯同源。

## 檔案分三類

裝套件時每個檔案按三類處理，規則只在 `src/PackageRules.php` 寫一份：

| 類別 | 例子 | 裝套件時 |
| --- | --- | --- |
| 網站私有 | `.env`、`config/installed.php`、`config/plugins.php`、`config/skins.php`、`data/`、`config/plugins/`、上傳目錄、`public/.user.ini` | 不覆蓋、不刪除 |
| 已存在就保留 | `vendor/`、`composer.json`、`composer.lock`、`config/` 下除 `app.php` 的其他檔案、`public/assets/brand/` | 缺的補上，有的不動 |
| 程式檔案 | `src/`、`controllers/`、`templates/`、`locales/`、`public/`、`plugins/`、`skins/`…… | 覆蓋；新版不要的按清單刪除 |

`config/app.php` 是唯一的例外：它跟著新版走，版本號和新設定鍵靠它傳遞。

網站上如果加了程式不知道的檔案（自訂首頁模板、手裝的依賴），寫進 `config/autoupdate.php` 的 `protect`， 裝套件時一樣不碰。

**為什麼這件事要寫進程式碼而不是寫進文件**：以前打包腳本、部署指令、維運文件各有一份排除清單， 加一個網站私有檔案要改三處。漏一處就在下一次部署時把檔案刪掉——不是沒記錄，是記錄了三份、然後漂移了。

## 什麼算破壞性變更

| 變更 | 破壞性 | 為什麼 |
| --- | --- | --- |
| 加表 / 加欄（可空） | 否 | 舊資料不用動 |
| 加鉤子 / 加參數（附加在末尾） | 否 | 舊回呼忽略多出來的參數 |
| 改鉤子參數順序 / 刪鉤子 | 是 | 外掛回呼會拿到錯位的資料 |
| 改核心表結構（刪欄、改型別） | 是 | 外掛可能讀那一欄 |
| 改 `plugin.json` 必需欄位 | 是 | 舊外掛載入不了 |
| 改模板變數名稱 | 是 | 皮膚覆蓋的模板會拿到 undefined |
| 加模板變數 | 否（但皮膚用不到） | 舊模板忽略新變數 |
| 改 `config/` 鍵名 | 是 | 舊站設定失效，靜默回落預設值 |

破壞性變更要落在 `major` 位，並且在升級文件裡寫清怎麼遷移。

## 舊站升級時的靜默差異

比當機更麻煩的是「不報錯但行為變了」：

- `config/installed.php` 裡缺的新鍵會用預設值。多數情況下沒問題，但 `pretty_urls` 這種**沒寫等於 true**的鍵 要留意。
- 外掛的 `requires.Nomen` 不滿足時會被**靜默跳過**，只在 `error_log` 裡記一行。升級後一定跑 `php bin/nomen plugins list` 看一遍有沒有 `未启用` 的。
- 皮膚缺佈局時會回退到預設皮膚，看著「樣式怪怪的」而不是報錯。
- `data/build.json` 是快速建置版的標記，正式套件不帶它；從快速建置版切到正式套件時要刪掉它， 否則版本頁一直顯示建置資訊。

## 無偽靜態模式

`config/installed.php` 的 `app.pretty_urls`：

| 值 | 行為 |
| --- | --- |
| `true` / 沒寫 | 正常路徑（`/login`） |
| `false` | 查詢字串模式（`index.php?page=login`） |

沒開偽靜態的網站，`Router` 從 `$_GET['page']` 取路徑，`Response::redirect()` 和模板裡的站內連結會被 `Url::filterHtml()` 改寫。**外掛和皮膚不用為此改程式碼**，但手寫的絕對位址要過 `Url::to()`：

```php
$url = \Nomen\Src\Url::to('/example/list', ['page' => 2]);
```

自寫的 `<a href="/example">` 在查詢字串模式下會被 `filterHtml()` 改掉（只改 `public/` 下不存在真實檔案的位址）， 所以一般不用管；但用 JS 拼的位址改不了，得自己調 `window.Nomen.url()`。

## 執行環境

| 項目 | 要求 |
| --- | --- |
| PHP | 8.1.X~PHP 8.5.X |
| 擴充 | `openssl`、`mbstring`、`pdo_mysql` 或 `pdo_sqlite`；可選 `gd`、`fileinfo`、`curl`、`redis` |
| MySQL | 5.7+ / 8.0 / MariaDB 10.3+ |
| SQLite | 3.35+ |

沒有 `openssl` 時 OIDC 只發一般 OAuth（不發 id\_token）；沒有 `gd` 時上傳頭像降級成填連結； 沒有 `fileinfo` 時上傳走副檔名判斷；沒有 `redis` 時工作階段和快取回退到檔案 / 資料庫。

**這些降級都是靜默的**，`php bin/nomen doctor` 會把目前環境的能力列出來。

## 遷移的相容寫法

寫遷移時假設「這個站的版本可能很老」：

```sql
-- 好：可空列，老数据不用回填
ALTER TABLE `bookmarks` ADD COLUMN `note` text NULL;

-- 坏：非空列没有默认值，老数据直接违反约束
ALTER TABLE `bookmarks` ADD COLUMN `note` text NOT NULL;
```

不可逆的變更（刪欄、改型別）要單獨一個版本，並且先讓所有讀它的程式碼停止讀它，再刪。

## 檢查清單

- [ ] 升級前備份了資料庫和檔案，備份不在 web root
- [ ] `upgrade` 和 `plugins migrate` 都跑了
- [ ] `plugins list` 裡沒有被靜默跳過的外掛
- [ ] `/api/version` 是新號
- [ ] 版本頁沒有殘留的 `data/build.json`
- [ ] 無偽靜態網站抽查過站內連結
