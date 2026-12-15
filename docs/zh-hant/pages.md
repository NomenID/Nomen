<h1>站內頁面（Pages）</h1>

在站點裡寫 Markdown 頁面，不用另外架設文件站。預設掛在 `/w`。

## 開啟

隨包附帶、預設啟用。掛載點：

```json
// config/plugins/pages.json
{"base_path": "/w", "history": "public", "html": true, "sitemap": true, "sitemap_interval": 3600}
```

後台的「接入點」可以改。`history` 可以是 `public`、`editors` 或 `admin`；設成 `admin` 時只有管理員能看頁面歷史， 一般訪客（包括能編輯的人）打開歷史網址會拿到 404。`html` 預設開啟，頁面正文裡的 HTML 走白名單過濾； 設成 `false` 就全部按文字轉義。`sitemap` 預設開啟，`sitemap_interval` 是重新產生的間隔（秒， 60–86400，預設 3600）；頁面一改快取鍵就換，下一次請求會立即重新產生。

## 寫頁面

後台 →「內容」→ 新增，或匯入目錄：

```bash
php bin/nomen plugins pages:sync                                        # 插件自帶 content/
php bin/nomen plugins pages:import docs --prefix=local-docs --update    # 導入目錄
```

- 頁面可以用 Markdown 或 NomenCode 寫，Pages 按正文判斷格式：單獨一行寫 `@nomencode` 是宣告，整頁按 NomenCode 轉譯；沒寫宣告時看特徵，Markdown 的 `#` 標題、清單、連結和 NomenCode 的 `::` 標題、行內標籤等誰先出現就按誰轉譯，都沒有的話按 Markdown 轉譯。標題和右側目錄照常產生。
- 正文可以直接寫 HTML：區塊級標籤（`<div>`、`<table>`、`<details>` 等）讀到空行結束，行內標籤（`<b>`、`<span>`、`<a>` 等） 照常混在文字裡。標籤和屬性都會過白名單，腳本、事件屬性、`javascript:` 網址會被丟掉。
- `@nomencode` 頁面和 `templates/` 範本同樣能用 HTML；範本參數展開後仍然會再過一遍過濾。
- `--prefix` 決定站內路徑（`local-docs/install`）。
- `--update` 覆蓋既有頁面；不加只補缺。
- 目錄**遞迴**，別把內部筆記放在被匯入的目錄下。
- 相對 `.md` 連結會被改寫成站內網址；跨目錄引用要寫絕對網址。

頁面網址後面加 `?view=nomenpagesraw` 可以看未轉譯的正文，輸出是 `text/plain`。草稿只有能編輯的人才拿得到。

## 歷史

每次儲存都會留一條版本，頁面右上角的「歷史」可以比對和還原。管理員在歷史頁能刪單條版本，也能清空整頁歷史； 頁面正文不受影響。刪除版本會寫進活動紀錄。

## 側邊欄

`page_menus` 有兩種模式：

- `manual`：後台手寫條目（舊站預設）。
- `auto`：按 slug 樹產生，子目錄成一組，目前頁面所在的組展開。新頁面自動出現。

## 資料

兩張表，插件自己建立（`CREATE TABLE IF NOT EXISTS`，不用跑遷移）：`pages`、`page_menus`。 舊站升級後第一次造訪會自動補上 `page_menus` 的新欄位。

## 詳細說明

網址清單、匯入細節、範本與皮膚的邊界、Markdown 能力的限制：見 [官方插件 / Pages](plugins/pages.nomen)。
