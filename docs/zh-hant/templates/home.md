# 範本：首頁

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：程式碼中的 `Response::view()` 呼叫點與 `docs-internal/docmeta/templates.json`

### home

預設首頁。純 PHP 輸出，標題、副標題、按鈕從站台設定讀取，正文區塊由 `homepage.sections` 掛鉤決定。

- 檔案：`templates/home.php`
- 變數：`home`、`brand`、`urls`、`links`

### home-page

首頁指向某個 Pages 頁面時的包裝。把頁面正文套進站台外殼，不另外排版。

- 檔案：`templates/home-page.php`
- 變數：`page`、`html`

### home-custom

自訂首頁範本的包裝。`config/home-*.php` 回傳的 HTML 直接嵌入，官方站用它掛 `home-nomenid.php`。

- 檔案：`templates/home-custom.php`
- 變數：`body`
