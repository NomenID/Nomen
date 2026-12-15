# 鉤子：電子郵件與通知

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼後重新產生即可；手動修改會被覆蓋。
>
> 來源：`docs-internal/docmeta/hooks.json` 與程式碼中的 `Hooks::filter` / `Hooks::emit` 呼叫點

## 本組鉤子

| 鉤子 | 類型 | 參數 | 時機 |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` 在 `email.sending` 之後、抑制標記檢查與投遞之前；`to` 是當前收件地址，返回非空字符串可改投（例如測試環境統一改到一個郵箱） |
| `email.sending` | filter | payload (to / subject / body), embedded | 真正透過 SMTP 投遞之前；回傳的陣列可替換 |
| `email.sent` | run | to, subject, ok, error | SMTP 投遞結束後（成功或失敗都會觸發）；SMTP 未設定 / vendor 缺失也算 `ok=false` |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` 翻譯文案和拼 HTML 之前；`opts` 是 title / subtitle / preheader / badge / blocks / button / footnote / prefs_url，`locale` 是收件語言。返回數組替換模板數據 |
| `notification.created` | run | userId, category, title, body, notificationId | 站內通知入庫之後、寄信之前 |
| `notification.recipient` | filter | to, userId, context | 系統通知要發郵件、收件地址已解析（含未成年賬號轉監護人郵箱）之後；`context` 有 category / title / email。返回非空字符串替換收件地址 |

## 觸發點

### email.recipients

- 類型: filter
- 參數: to, subject
- 時機: `Email::sendDetailed()` 在 `email.sending` 之後、抑制標記檢查與投遞之前；`to` 是當前收件地址，返回非空字符串可改投（例如測試環境統一改到一個郵箱）
- 觸發點:
  - `src/Email.php` (filter)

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

### email.template.data

- 類型: filter
- 參數: opts, locale
- 時機: `EmailTemplate::render()` 翻譯文案和拼 HTML 之前；`opts` 是 title / subtitle / preheader / badge / blocks / button / footnote / prefs_url，`locale` 是收件語言。返回數組替換模板數據
- 觸發點:
  - `src/EmailTemplate.php` (filter)

### notification.created

- 類型: run
- 參數: userId, category, title, body, notificationId
- 時機: 站內通知入庫之後、寄信之前
- 觸發點:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- 類型: filter
- 參數: to, userId, context
- 時機: 系統通知要發郵件、收件地址已解析（含未成年賬號轉監護人郵箱）之後；`context` 有 category / title / email。返回非空字符串替換收件地址
- 觸發點:
  - `src/NotificationHelper.php` (filter)
