# config/activity.php

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> 出典：`config/activity.php`

最終アクティブの追跡とオンライン一覧：書き込みのスロットリング、管理画面の「オンラインユーザー」カードのオン／オフ、オンライン判定の時間窓（秒）。`user_activity` テーブルは最終アクティブ時刻と IP だけを保存し、ユーザープロフィールのタイムスタンプは変更しません。

全 3 項目。

## 設定項目

| キー | 環境変数 | 既定値 | 説明 |
|---|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | ログイン中のユーザーの最終アクティブ書き込み間隔（秒）。0 = すべてのリクエスト。デフォルトは 30。 |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | 管理ダッシュボードに「オンラインユーザー」カードを表示します。 |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | ハートビートがオンラインとみなされる秒数。デフォルトは 900 = 15 分。 |
