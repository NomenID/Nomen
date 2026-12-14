# フック：メールと通知

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> 出典: `docs-internal/docmeta/hooks.json` とコード内の `Hooks::filter` / `Hooks::emit` 呼び出し箇所

## このグループのフック

| フック | 種類 | 引数 | タイミング |
|---|---|---|---|
| `email.sending` | filter | payload (to / subject / body), embedded | 実際に SMTP で送信する前。返された配列で置き換えられます |
| `email.sent` | run | to, subject, ok, error | SMTP 送信が終了した後（成功・失敗どちらでも発火）。SMTP 未設定 / vendor 欠落も `ok=false` とみなされます |
| `notification.created` | run | userId, category, title, body, notificationId | サイト内通知が保存された後、メールを送信する前 |

## 呼び出し箇所

### email.sending

- 種類: filter
- 引数: payload (to / subject / body), embedded
- タイミング: 実際に SMTP で送信する前。返された配列で置き換えられます
- 呼び出し箇所:
  - `src/Email.php` (filter)

### email.sent

- 種類: run
- 引数: to, subject, ok, error
- タイミング: SMTP 送信が終了した後（成功・失敗どちらでも発火）。SMTP 未設定 / vendor 欠落も `ok=false` とみなされます
- 呼び出し箇所:
  - `src/Email.php` (run)

### notification.created

- 種類: run
- 引数: userId, category, title, body, notificationId
- タイミング: サイト内通知が保存された後、メールを送信する前
- 呼び出し箇所:
  - `src/NotificationHelper.php` (run)

