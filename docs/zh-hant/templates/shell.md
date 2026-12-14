# 模板：頁面外殼

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼重新產生即可；手動修改會被覆蓋。
>
> 來源：程式碼裡的 `Response::view()` 呼叫點和 `docs-internal/docmeta/templates.json`

### app-shell

前台 Vue 應用程式的外殼。只輸出掛載點和初始資料，頁面內容由前端路由接管。

- 檔案：`templates/app-shell.php`
- 變數：`appProps`、`title`

### admin-shell

後台 Vue 應用程式的外殼。和前台一樣是掛載點 + 初始資料，佈局由皮膚的 `admin-app.php` 提供。

- 檔案：`templates/admin-shell.php`
- 變數：`appProps`

### special

特殊頁的外殼。版本頁、許可頁、外掛頁這些 `/special/<slug>` 都套這一層。

- 檔案：`templates/special.php`
- 變數：`title`、`body`、`n`、`name`、`extraCss`
  - `hideTitle`：傳 true 就不渲染頁面標題（Pages 外掛用它）
  - `pageClass`：追加到容器上的 class，例如 `special-page--docs`
  - `extraCss`：額外的樣式位址陣列
