# config/csp.php

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> ソース: `config/csp.php`

コンテンツセキュリティポリシー: 既定ではレポートのみ（Content-Security-Policy-Report-Only）。サイト管理者が `/csp-report` のログを確認してから enforce に切り替えます。enforce は nonce のないインラインスクリプトと `onclick` 属性をスキン / プラグイン内でブロックします。

合計 2 項目。

## 設定項目

| キー | 環境変数 | 既定値 | 説明 |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | 違反レポートの URL。空 = report-uri なし。 |
