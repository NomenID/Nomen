# config/skins.php

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼重新產生即可；手改會被覆蓋。
>
> 來源：`config/skins.php`

外觀（Skins）：站點預設用哪一個、允許使用者選哪些。使用者自己的選擇存在 `users.skin`，未登入裝置用 `default`。

共 2 項。

## 設定項目

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `default` | `DEFAULT_SKIN` | nomen-2026 | 站點預設外觀（DEFAULT_SKIN 環境變數優先）。 |
| `enabled` | — | nomen-2027 | 啟用的外觀。移除某個項目即可停用該外觀；省略此鍵則允許全部。 |
