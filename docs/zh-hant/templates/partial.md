# 範本：通用片段

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：程式碼中的 `Response::view()` 呼叫點和 `docs-internal/docmeta/templates.json`

### _email_list

帳號電子郵件清單片段。在後台使用者詳情中渲染，顯示每個電子郵件的驗證狀態和主要電子郵件標記。

- 檔案：`templates/_email_list.php`
- 變數：`emails`、`maxEmails`、`recoveryMode`
- 注意：用 `Response::viewPartial` 渲染成字串塞進 JSON，不單獨出頁面。

### _lang_picker

語言選擇器。無 JS 時是一組指向 `/special/lang` 的普通連結，有 JS 才由腳本升級成下拉選單。

- 檔案：`templates/_lang_picker.php`
- 變數：無（由 `include` 直接引入，或渲染方用 `$props` 之類整體傳入）
- 注意：由皮膚佈局 `require` 引入，變數來自佈局作用域。

### _mobile_menu

行動端抽屜選單。語言入口只有 `/special/lang` 一種走法，首頁不帶 `rt` 參數。

- 檔案：`templates/_mobile_menu.php`
- 變數：無（由 `include` 直接引入，或渲染方用 `$props` 之類整體傳入）
- 注意：由皮膚佈局用 `viewPartial` 渲染。

### _site_sky

星空背景。預設皮膚用它鋪在頁面底層，沒有星空的皮膚不引入這個檔案。

- 檔案：`templates/_site_sky.php`
- 變數：無（由 `include` 直接引入，或渲染方用 `$props` 之類整體傳入）
- 注意：由皮膚佈局 `require` 引入，本身不接收變數。

