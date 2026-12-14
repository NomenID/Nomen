# config/passwords.php

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼重新產生即可；手改會被覆蓋。
>
> 來源：`config/passwords.php`

密碼雜湊。預設依主機能力自動選 Argon2id，PHP 沒有 Argon2 或 `memory_limit` 放不下時自動改用 bcrypt。改動只影響以後寫入的新雜湊；既有雜湊在使用者下次登入時依 `upgrade` 自動改寫。

共 3 項。

## 設定項目

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | 空陣列 | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
