<h1>Pages：站內文件</h1>

直接在站點裡寫 Markdown 頁面，不必另外架一個文件站。預設掛在 `/w`。

## 安裝

隨包附帶、預設啟用：

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr'],
```

## 設定

`config/plugins/pages.json`：

```json
{
    "base_path": "/w",
    "sitemap": true,
    "sitemap_interval": 3600
}
```

`base_path` 是掛載點。後台的「接入點」頁面也能改（改的是同一個檔案）。外掛會把 `/` 和空值兜底成 `/w`， 所以別指望用它把文件放到根路徑——那會跟首頁衝突。

## 開放了哪些位址

| 位址 | 誰 | 做什麼 |
| --- | --- | --- |
| `GET /w` | 公開 | 目錄首頁，按目錄分組列出頁面 |
| `GET /w/{slug}` | 公開 | 單一頁面，slug 支援層級（`local-docs/install`） |
| `GET /w/{slug}/edit` | 管理員 | Markdown 編輯器（舊版是直接輸出表單，後台現在是 SPA） |
| `POST /w/{slug}/edit` | 管理員 | 儲存 |
| `POST /w/{slug}/delete` | 管理員 | 刪除 |
| `POST /w/-/nav` | 管理員 | 儲存側邊欄 |
| `GET /w/sitemap` | 公開 | 文件的 sitemap（自動產生；`/w/sitemap.xml` 同義） |
| `GET /w/assets/pages` | 公開 | 文件樣式表 |

後台在「內容」下面：「全部 / 已發佈 / 草稿」三個分頁，外加一個「目錄」頁面管理側邊欄和目錄記錄。

## Sitemap

`/w/sitemap`（別名 `/w/sitemap.xml`）依照資料庫裡已發佈的頁面產生；新建、修改、刪除頁面後不用 手動更新。草稿不會出現；目錄的 `index` 頁按目錄位址輸出（`/w/local-docs`），只有目錄本身也存在 同名頁面時才保留 `/w/local-docs/index`。頁面條目帶 `lastmod`，回應帶 `ETag` 和 `Cache-Control: public, max-age=...`（最長 3600 秒）。

`sitemap` 預設開啟；`sitemap_interval` 是重新產生的間隔（秒，60–86400，預設 3600）。 頁面新建、修改、刪除、匯入後快取鍵會跟著換，下一次請求就會重新產生，不會繼續拿舊的 sitemap。

站點配了[排程任務](../ops/schedule.nomen)的話，`pages.sitemap` 會按 `sitemap_interval` 預先產生； 沒配 cron 的站點在請求時現算，快取同樣時長。`sitemap` 設成 `false` 後 `/w/sitemap` 回傳 404， 核心的 `/sitemap.xml` 也會輸出一個空的 `urlset`。

站點根部的 `/sitemap.xml` 由核心提供，是指向這份文件 sitemap 的索引；`/robots.txt` 也已經指向它。

## 快取

頁面列表快取 10 分鐘，正文 HTML 和本頁目錄依正文雜湊快取 7 天，sitemap 快取 `sitemap_interval`（預設 1 小時，由排程任務重新整理，請求時發現沒有就現算並快取同樣時長）。 新建、編輯、刪除、匯入、改目錄選單都會讓代次號 +1，舊鍵立刻不再命中；正文改一個字就是新的雜湊。 後台「設定 → 快取 → 清除快取」可以整體清掉。

## 資料

兩張表，由外掛自己建立（`CREATE TABLE IF NOT EXISTS`，不需要跑遷移）：

| 表 | 存什麼 |
| --- | --- |
| `pages` | 頁面：slug、標題、正文（Markdown）、狀態、排序、摘要、更新時間 |
| `page_menus` | 目錄記錄：路徑、標題、摘要、排序、`mode`（`auto` / `manual`） |

`page_menus` 的欄是**自動補上的**：舊站升級到 1.2.0 之後第一次造訪，外掛自己 `ALTER TABLE` 補 `title` / `summary` / `sort_order` / `mode`，不用手動跑遷移。

## 側邊欄兩種模式

- `manual`：在後台手寫一份條目清單，舊站預設這個，行為沒變。
- `auto`：按 slug 樹當場產生。子目錄成一組，**只有目前頁面所在的那條鏈展開**，其餘收起； 葉節點按 `sort_order` 再依標題排。組標題是連到組內第一個文件（優先 `index`）的連結——沒有 JS 時直接跳轉，有 JS 時點擊只展開或收合，Ctrl / 中鍵點擊照常開新分頁。

改成 auto 之後，新加的頁面會自動出現在側邊欄，不用每次手動加一條。

## 閱讀導覽

- **本頁目錄**：由正文的 h2 / h3 產生目錄，寬螢幕時掛在右側，窄螢幕收成正文上方一塊可摺疊的 「本頁目錄」；沒有 h2 / h3 的頁面不顯示。標題都帶錨點（`## 安装` → `#安装`）， 可以直接連到某一節。
- **麵包屑**：正文上方一行 `文档 / 目录 / 子目录 / 当前页`。目錄名取目錄記錄裡的標題， 沒有就用該目錄 `index` 頁的標題，再沒有就把 slug 的連字號換成空格。
- **上一頁 / 下一頁**：按目前側邊欄的順序排（auto 和手寫選單一樣），沒掛側邊欄的頁面 按同目錄的 `sort_order` 排。
- **收合側欄**：寬螢幕時左側欄和右邊目錄各有一個「隱藏」，收走後正文頂上留一個小按鈕可以展開； 摺疊狀態記在 cookie 裡（`nomen_docs_panes`），換頁和重新整理都會保持。1080px 以下不顯示這兩個按鈕。

## 匯入 Markdown

```bash
php bin/nomen plugins pages:sync                                # 导入插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs     # 导入某个目录
php bin/nomen plugins pages:import docs-internal/x --prefix=oauth --update
```

- `--prefix` 是匯入到站內的路徑前綴，決定 slug（`local-docs/install`）。
- 標題先看 frontmatter 的 `title`，沒有就取正文第一個 H1（並從正文刪掉那一行），都沒有才用檔名。
- `--update` 覆蓋已存在的頁面；不加就只補缺漏，站內改過的不會被蓋。檔案裡沒寫 `sort:` 時保留站內排好的順序。
- 目錄是**遞迴**的：別把不想匯入的目錄放進被匯入的目錄裡（例如把內部筆記放在 `docs/` 下面）。
- 相對 `.md` 連結會被自動改寫成 `/w/<前缀>/xxx`；跨出目錄的引用要寫絕對位址，不然會是死鏈。

## 模板與皮膚

正文模板（`templates/page.php`、`templates/index.php`）在外掛自己的目錄裡，**直接 `require`，皮膚覆蓋不了**。 外面那層用的是核心的 `templates/special.php`，皮膚可以覆蓋它，所以頁頭頁腳跟站點一致。

想改文件頁的版面：

- 改樣式表：`GET /w/assets/pages` 那支 CSS（外掛自帶），或在自己的皮膚裡加覆蓋規則。
- 改外殼：覆蓋核心的 `special` 模板，注意它會帶 `hideTitle` / `pageClass` / `extraCss` 三個變數。

## 踩坑

- **slug 裡的 `README`**：Pages 的 `/w/*` 有 nginx 白名單（`pages-mount.conf`），敏感詞當 slug 不會 404； 但別用 `..` 之類的路徑穿越嘗試。
- **改了 `base_path` 舊位址不跳轉**：舊連結直接 404，站內連結會被改寫，外部的自己處理。
- **正文只存在資料庫裡**：`/w/readme`、`/w/download` 這些頁在後台改，不在倉庫裡；倉庫裡的 `docs/` 只是匯入來源。
- **Markdown 不支援裸 HTML**：先 `htmlspecialchars` 再渲染，寫 `<div>` 會原樣顯示成文字。

## 檢查清單

- [ ] `base_path` 沒和別的路由撞
- [ ] 匯入用了對的 `--prefix`
- [ ] 側邊欄模式選對了（新站建議 auto）
- [ ] 站內連結點過一遍，沒有 `/w/../` 這種
