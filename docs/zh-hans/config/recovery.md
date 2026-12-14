# config/recovery.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/recovery.php`

共 3 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `require_reset` | — | true | Require a password change, or a newly added and verified email, after recovery. false disables. |
| `extra_methods` | — | off | Requirement for extra sign-in methods; see above. |
| `min_methods` | — | 3 | Minimum number of sign-in methods under require (password / email / recovery codes / authenticator). |

