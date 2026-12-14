# config/report.php

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください — 手動の変更は上書きされます。
>
> ソース: `config/report.php`

送信レポート。インストール完了後に 1 回、各アップグレードの後に 1 回、サイトのホスト名、Nomen バージョン、イベント種別 (`install` / `upgrade`) が報告されます。localhost、プライベート、予約済みのアドレスは送信されません。`enabled` は省略すると有効、`false` にすると無効になります。空の `endpoint` も無効にします。

合計 1 項目。

## 設定項目

| キー | 環境変数 | 既定値 | 説明 |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | レポートを受け取るアドレス。空または無効なアドレス = 送信されません。既定は公式サイトの `/official-api/install` です。 |
