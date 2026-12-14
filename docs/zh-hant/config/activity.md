# config/activity.php

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`config/activity.php`

最後活躍與線上清單：寫入限流、後台線上卡片開關、線上判定時間窗（秒）。`user_activity` 表只存最後活躍時間與 IP，不改使用者資料的時間戳記。

共 3 項。

## 設定項目

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | 已登入使用者最後活躍寫入的間隔秒數。0 = 每個請求都寫；預設 30。 |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | 在後台儀表板顯示「線上使用者」卡片。 |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | 心跳在此秒數內視為線上；預設 900 = 15 分鐘。 |
