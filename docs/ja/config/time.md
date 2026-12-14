# config/time.php

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> 出典: `config/time.php`

時間とタイムゾーン：サイトのゾーン（IANA 名または固定オフセット）、ユーザーが自分のタイムゾーンを選べるかどうか、旧データを UTC に変換するときに使うソースタイムゾーン、そして特殊なルールが必要な場合の `resolver` コールバック。データベースには常に UTC で保存されます。

全部で 4 項目です。

## 設定項目

| キー | 環境変数 | デフォルト | 説明 |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | アップグレード時に、旧データをこのタイムゾーンで一度だけ UTC に変換します。既存サイトのアップグレード前には、旧データが実際に使っていたタイムゾーンに設定してください。新規インストールでは気にする必要はありません。空欄の場合はまず `timezone` を使い、それがデフォルトの UTC のままなら PHP 起動前のデフォルトタイムゾーンをフォールバックとして使います。MySQL サーバーのタイムゾーンと PHP が一致しない場合は必ず明示的に書いてください。変換前にデータベースは自動でバックアップされ、`app_meta` にマーカーが記録されます。実行は一度だけです。 |
| `resolver` | — | null | カスタムのタイムゾーンルール：現在の UTC 時刻を受け取り、`DateTimeZone` またはゾーン名 / オフセット文字列を返します。履歴日付や特殊な夏時間に基づくロジックに適しています。null / 不正な値を返した場合は `timezone` にフォールバックします。 |

