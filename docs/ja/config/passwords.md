# config/passwords.php

> このページは `code-scripts/docgen.php` が生成します。コードを変更したら再生成してください — 手で直しても上書きされます。
>
> 出典: `config/passwords.php`

パスワードのハッシュ化。デフォルトではホストの能力に応じて Argon2id が自動で選ばれ、PHP に Argon2 がない場合や `memory_limit` が足りない場合は自動で bcrypt に切り替わります。変更は以降に書き込まれる新しいハッシュにのみ影響し、既存のハッシュはユーザーの次回ログイン時に `upgrade` に従って自動で書き直されます。

全3項目。

## 設定項目

| キー | 環境変数 | デフォルト値 | 説明 |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | 空配列 | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
