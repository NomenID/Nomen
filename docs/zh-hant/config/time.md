# config/time.php

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`config/time.php`

時間與時區：網站時區（IANA 名稱或固定偏移）、是否允許使用者自選時區、舊資料轉 UTC 用的來源時區，以及需要特殊規則時的 `resolver` 回呼。資料庫一律存 UTC。

共 4 項。

## 設定項目

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | 升級時把舊資料依這個時區一次性轉成 UTC。老站升級前設成舊資料實際使用的時區；新安裝的站不用管。留空先用 `timezone`，仍是預設 UTC 時用 PHP 啟動前的預設時區兜底；MySQL 伺服器時區和 PHP 不一致時必須明確填寫。轉換前會自動備份資料庫，並在 `app_meta` 記下標記，只執行一次。 |
| `resolver` | — | null | 自訂時區規則：回傳 `DateTimeZone` 或時區名稱 / 偏移字串，參數是目前的 UTC 時刻。適合依歷史日期、特殊夏令時間寫邏輯；回傳 null / 非法值時退回 `timezone`。 |

