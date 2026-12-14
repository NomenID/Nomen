# config/report.php

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼重新產生即可；手改會被覆蓋。
>
> 來源：`config/report.php`

出站上報。安裝完成和升級完成各報一次站點主機名稱、Nomen 版本和事件類型（`install` / `upgrade`）；本機、內網和保留位址不發。`enabled` 不寫就是開，寫 `false` 才關；`endpoint` 留空也關。

共 1 項。

## 設定項目

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | 接收上報的位址。留空或寫成非法位址就不發；預設是官方站的 `/official-api/install`。 |
