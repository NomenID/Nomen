# config/sudo.php

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼重新產生即可；手改會被覆蓋。
>
> 來源：`config/sudo.php`

sudo 模式：工作階段閒置有效期、驗證嘗試限流，以及經典提示念幾次。Web 終端用驗證連結複核（TOTP 或密碼），CLI 仍收密碼。

共 4 項。

## 設定項目

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `ttl` | — | 900 | sudo 工作階段閒置多久後失效（秒），預設 900 = 15 分鐘。每條 sudo 指令把視窗往後推；介面上不顯示倒數計時。 |
| `max_attempts` | — | 5 | `window` 秒內允許失敗的密碼 / 驗證碼次數，預設 5。 |
| `window` | — | 600 | 限流視窗（秒），預設 600。 |
| `lecture` | — | until_success | 經典 sudo 提示念幾次：`until_success` 首次驗證成功前每次都念（預設）、`once` 每個帳戶只在第一次執行 sudo 時念、`always` 每次都念、`off` 不念。 |
