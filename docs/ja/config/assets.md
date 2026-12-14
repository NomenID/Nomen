# config/assets.php

> このページは `code-scripts/docgen.php` によって生成されます。コードを変更したら再生成してください。手動での編集は上書きされます。
>
> 出典：`config/assets.php`

アップロードリソース（アバター、アプリアイコン、ログインアイコン、アカウント復旧の添付ファイル）の URL 接頭辞。既定ではサイト相対の /assets/... パスを返します。外部ドメインを設定すると Nomen が出力するリンクだけが変わり、ファイルはこのサイトの public/assets/ に残るため、サイト管理者が自分でそのドメインへ同期またはリバースプロキシする必要があります。 `buckets` に列挙した種類は、新しいアップロードを 2 文字のハッシュサブディレクトリに保存します（現在対応しているのは avatars）。既存のファイルはそのままです。

全 3 項目。

## 設定項目

| キー | 環境変数 | 既定値 | 説明 |
|---|---|---|---|---|
| `base_url` | — | '' | すべてのアップロード種類の基底 URL。/assets/<type>/ パスは維持されます。例：https://static.example.com -> https://static.example.com/assets/avatars/a.png 空 = このサイトの相対 URL。 |
| `types` | — | 空配列 | 種類ごとの URL 接頭辞。その種類については /assets/<type>/ を置き換えます。例：'avatars' => 'https://avatars.example.com/u' |
| `buckets` | — | avatars | 2 文字のハッシュサブディレクトリに保存するアップロード種類（現在は avatars のみ対応）。例：['avatars'] -> /assets/avatars/ab/<unid>-<hash>.png 空 = フラットな /assets/<type>/ ディレクトリ。既存のファイルは移動されません。 |
