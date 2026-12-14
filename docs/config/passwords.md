# config/passwords.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/passwords.php`

密码哈希。默认按主机能力自动选 Argon2id，PHP 没有 Argon2 或 `memory_limit` 放不下时自动改用 bcrypt。改动只影响以后写入的新哈希；已有哈希在用户下次登录时按 `upgrade` 自动改写。

共 3 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | 空数组 | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |

