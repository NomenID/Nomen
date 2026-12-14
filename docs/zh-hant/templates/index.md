# 模板參考

核心模板在 `templates/`，外觀可以覆蓋同名檔案（`skins/<slug>/templates/`）。變數欄只統計**核心程式碼**裡的 `Response::view('<模板>', [...])` 呼叫點：外掛呼叫同一個模板時會傳它自己的變數，那些不算在內。清單裡少一個鍵，頁面上就會變成 undefined。

| 分組 | 模板 |
|---|---|
| 登入與註冊頁 | [login](auth.md) |
| 登入與註冊頁 | [register](auth.md) |
| 登入與註冊頁 | [register-verify](auth.md) |
| 登入與註冊頁 | [activate](auth.md) |
| 登入與註冊頁 | [2fa-verify](auth.md) |
| 登入與註冊頁 | [authorize](auth.md) |
| 登入與註冊頁 | [fast-pass](auth.md) |
| 帳號恢復頁 | [recovery](recovery.md) |
| 帳號恢復頁 | [recovery-family](recovery.md) |
| 帳號恢復頁 | [recovery-secure](recovery.md) |
| 帳號恢復頁 | [recovery-sent](recovery.md) |
| 頁面外殼 | [app-shell](shell.md) |
| 頁面外殼 | [admin-shell](shell.md) |
| 頁面外殼 | [special](shell.md) |
| 首頁 | [home](home.md) |
| 首頁 | [home-page](home.md) |
| 首頁 | [home-custom](home.md) |
| 公共片段 | [_email_list](partial.md) |
| 公共片段 | [_lang_picker](partial.md) |
| 公共片段 | [_mobile_menu](partial.md) |
| 公共片段 | [_site_sky](partial.md) |
