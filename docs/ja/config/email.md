# config/email.php

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください — 手動の変更は上書きされます。
>
> ソース: `config/email.php`

SMTP 送信設定。ブロック全体を空にするとメールは送信されません。登録アクティベーション、パスワード再発行、通知メールは静かにスキップされ、機能自体には影響しません。

合計 7 項目。

## 設定項目

| キー | 環境変数 | 既定値 | 説明 |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
