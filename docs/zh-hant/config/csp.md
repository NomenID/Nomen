# config/csp.php

> 本頁由 `code-scripts/docgen.php` 產生，改程式碼後重新產生即可；手動修改會被覆寫。
>
> 來源：`config/csp.php`

內容安全政策：預設只回報（Content-Security-Policy-Report-Only），站長看過 `/csp-report` 的日誌後再切換到 enforce。enforce 會攔截皮膚 / 外掛程式裡沒有 nonce 的內嵌指令碼和 `onclick` 屬性。

共 2 項。

## 設定項目

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | 違規回報 URL。空白 = 沒有 report-uri。 |
