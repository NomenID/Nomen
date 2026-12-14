# 鉤子：電子郵件與通知

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`docs-internal/docmeta/hooks.json` 與程式碼中的 `Hooks::filter` / `Hooks::emit` 呼叫點

## 本組鉤子

| 鉤子 | 類型 | 參數 | 時機 |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | 真正透過 SMTP 投遞之前；回傳的陣列可替換 |
| `email.sent` | run | to, subject, ok, error | SMTP 投遞結束後（成功或失敗都會觸發）；SMTP 未設定 / vendor 缺失也算 `ok=false` |
| `notification.created` | run | userId, category, title, body, notificationId | 站內通知入庫之後、寄信之前 |

## 觸發點

### email.sending

- 類型: filter
- 參數: payload (to / subject / body), embedded
- 時機: 真正透過 SMTP 投遞之前；回傳的陣列可替換
- 觸發點:
  - `src/Email.php` (filter)

### email.sent

- 類型: run
- 參數: to, subject, ok, error
- 時機: SMTP 投遞結束後（成功或失敗都會觸發）；SMTP 未設定 / vendor 缺失也算 `ok=false`
- 觸發點:
  - `src/Email.php` (run)

### notification.created

- 類型: run
- 參數: userId, category, title, body, notificationId
- 時機: 站內通知入庫之後、寄信之前
- 觸發點:
  - `src/NotificationHelper.php` (run)

