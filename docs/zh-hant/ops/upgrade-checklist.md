<h1>升級與發布檢查清單</h1>

程式碼改完了、套件打好了，真正容易出事的正是「部署」這一步。這份清單照著順序走，能擋下絕大多數事故。

## 一、發布前

- [ ] `git status` 乾淨，沒有陌生的臨時檔案（`.tmp_*`、除錯腳本）
- [ ] 版本號只改了一處：`config/app.php` 的 `version`
- [ ] `php code-scripts/docgen.php --check` 通過
- [ ] `php docs-internal/i18n/extract.php --check` 通過
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` 沒有語法錯誤
- [ ] 前端有改的話要建置過（`npm run build`），產物在 `public/assets/dist/`
- [ ] 打包：`php code-scripts/build-dist.php --priority=normal --min-supported=<最低支持版本>`（前端沒改可加 `--skip-frontend`）
- [ ] `dist/release.json` 已放到官方站 `data/releases.json`（自動更新的發布源讀它）
- [ ] 套件裡有 `vendor/` 和 `public/assets/dist/`（缺了套件會小很多，一眼就能看出來）
- [ ] 套件裡有 `.nomen-package.json`（自動更新用它核對檔案清單）
- [ ] 套件大小和上一個版本差不多（差太多表示漏了東西）

## 二、上傳

### 首選：讓程式自己裝（推薦）

```bash
# 傳包到服務器任意位置，然後：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆蓋什麼、跳過什麼、刪什麼
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 確認後執行
```

它和自動更新走同一套 `UpdatePackage`：同一份「哪些檔案不能碰」的規則、同一個預演、同一個備份和還原。 `--dry-run` 印出的「跳過」清單就是網站自己的東西（`config/`、`vendor/`、上傳目錄……）， 一個位元組都不會動。這條路徑**不需要你記排除清單**。

加 `--sha256=<值>` 可以順便驗證套件來源；不給就用本機實算的值，只保證套件完整。

### 備選：rsync（只在需要精細控制時用）

手工 rsync 唯一的坑是 `--delete` 會把「套件裡有、網站也有但版本不同」和「網站有、套件裡沒有」一起處理掉。排除清單**不要手抄**，用指令產生：

```bash
php bin/nomen deploy:exclude
```

輸出裡有一行可以直接用的 rsync 參數。規則來自 `src/PackageRules.php`，和自動更新共用一份， 不會漂移。核心就一條：`config/` 整個排除，只放行 `config/app.php`（版本號和新設定鍵靠它下發）。

不管走哪條路，上傳前都要：

- [ ] 備份線上：資料庫 + 檔案，**備份放 `/tmp`，不要放 web root**
- [ ] 網站開了自動更新的話，先確認 `data/updates/` 沒有正在跑的更新（`update.lock` / `maintenance.json`）， 或暫時關掉總開關，避免手動部署和自動更新撞在一起
- [ ] 比對線上檔案的 md5，確認沒有別人在改（並行修改很常見）

## 三、上傳順序

1. **先資源，後模板**。CSS/JS 全傳完，最後才傳引用新 `?v=` 的模板。反過來會出現「模板引用了新版本、 資源還是舊的」，訪客會拿到舊位元組。
1. 解壓出來的檔案是 666，傳完統一改：

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. 傳完逐個驗證 md5，別只看 rsync 的退出碼。

## 四、部署後

```bash
# 遷移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 版本
curl -s https://example.com/api/version

# 頁面
for u in / /login /w/download /special/version; do
  printf '%-20s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' https://example.com$u)"
done

# 錯誤日誌
tail -30 /www/wwwlogs/example.com.error.log
```

- [ ] `/api/version` 是新版本號
- [ ] 首頁 / 登入 / 文件 / 版本頁 都是 200
- [ ] 外掛資源 200（`/plugin-assets/<slug>/...`）
- [ ] 錯誤日誌沒有新的 `[nomen]` / `[Plugins]`
- [ ] 登入一次（真的登進去），不只是看頁面能開
- [ ] 後台能進，概覽頁資料正常

## 五、CDN

- [ ] 靜態資源的 `?v=` 換了，`cf-cache-status` 不是舊的 `HIT`
- [ ] HTML 頁面是 `DYNAMIC`（不快取）
- [ ] 同名檔案（比如 `nomen-x.y.z.zip`）覆蓋後，公網 sha256 和源站對得上；對不上就讓使用者去 CF 面板清那個 URL

## 六、回滾

動手前就要想好：

```bash
# 文件回滾
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 庫回滾
mysql <庫> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **遷移不一定能回滾**（加欄位能忍，刪欄位不行）。所以破壞性遷移要單獨一個版本，先發一輪「只加不刪」。
- 回滾後記得 `php bin/nomen upgrade` 把版本記錄對齊，不然 `/api/version` 會報錯號。

## 七、發布說明

給使用者看的更新日誌按「新增 / 改進 / 修復」分組，每條一句大白話說清**能感受到的變化**， 不寫 commit 標題、不寫內部模組名稱。

最後附上產物事實：檔案名稱、大小、SHA-256、下載位址。

## 常見事故與預防

| 事故 | 預防 |
| --- | --- |
| 網站私有檔案被刪（`config/home-*.php`、`vendor/` 裡手裝的依賴） | 先用 `php bin/nomen deploy --dry-run` 看；別用 `rsync --delete` 配手抄清單 |
| 上傳目錄被 `--delete` 刪掉 | 非要用 rsync 時：`php bin/nomen deploy:exclude` 產生參數，`--dry-run` 先看 would delete |
| `config/installed.php` / `config/plugins.php` 被覆蓋 | 這兩個在 `PackageRules::PROTECTED_FILES` 裡，裝套件時永遠不碰 |
| 部署後樣式全丟 | 先資源後模板；檢查 `/plugin-assets/` 放行 |
| 遷移跑到一半失敗 | 先備份；遷移寫成可重入 |
| 只在自己瀏覽器看是新的 | 檢查 CDN 和 `?v=` |
| 忘了跑遷移 | 用 `bin/nomen deploy` 會自動跑；手工傳的話固定加上，做完 curl 版本號 |
