# フック：メールと通知

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> 出典: `docs-internal/docmeta/hooks.json` とコード内の `Hooks::filter` / `Hooks::emit` 呼び出し箇所

## このグループのフック

| フック | 種類 | 引数 | タイミング |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` が `email.sending` の後、抑制フラグの確認と配信の前。`to` は現在の宛先アドレスで、空でない文字列を返すと宛先を変更できます（例: テスト環境ではすべて 1 つのメールボックスに集約） |
| `email.sending` | filter | payload (to / subject / body), embedded | 実際に SMTP で送信する前。返された配列で置き換えられます |
| `email.sent` | run | to, subject, ok, error | SMTP 送信が終了した後（成功・失敗どちらでも発火）。SMTP 未設定 / vendor 欠落も `ok=false` とみなされます |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` が文言を翻訳し HTML を組み立てる前。`opts` は title / subtitle / preheader / badge / blocks / button / footnote / prefs_url、`locale` は受信言語です。配列を返すとテンプレートデータが置き換わります |
| `notification.created` | run | userId, category, title, body, notificationId | サイト内通知が保存された後、メールを送信する前 |
| `notification.recipient` | filter | to, userId, context | システム通知のメール送信が行われるとき、宛先アドレスの解決後（未成年アカウントを保護者のメールへ転送する場合を含む）。`context` には category / title / email があります。空でない文字列を返すと宛先アドレスが置き換わります |

## 呼び出し箇所

### email.recipients

- 種類: filter
- 引数: to, subject
- タイミング: `Email::sendDetailed()` が `email.sending` の後、抑制フラグの確認と配信の前。`to` は現在の宛先アドレスで、空でない文字列を返すと宛先を変更できます（例: テスト環境ではすべて 1 つのメールボックスに集約）
- 呼び出し箇所:
  - `src/Email.php` (filter)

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

### email.template.data

- 種類: filter
- 引数: opts, locale
- タイミング: `EmailTemplate::render()` が文言を翻訳し HTML を組み立てる前。`opts` は title / subtitle / preheader / badge / blocks / button / footnote / prefs_url、`locale` は受信言語です。配列を返すとテンプレートデータが置き換わります
- 呼び出し箇所:
  - `src/EmailTemplate.php` (filter)

### notification.created

- 種類: run
- 引数: userId, category, title, body, notificationId
- タイミング: サイト内通知が保存された後、メールを送信する前
- 呼び出し箇所:
  - `src/NotificationHelper.php` (run)

### notification.recipient

- 種類: filter
- 引数: to, userId, context
- タイミング: システム通知のメール送信が行われるとき、宛先アドレスの解決後（未成年アカウントを保護者のメールへ転送する場合を含む）。`context` には category / title / email があります。空でない文字列を返すと宛先アドレスが置き換わります
- 呼び出し箇所:
  - `src/NotificationHelper.php` (filter)
