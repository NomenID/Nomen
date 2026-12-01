# config/recovery.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/recovery.php`

共 3 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `require_reset` | — | true | 恢复完成后必须改密码，或新增并验证一个邮箱；改成 false 就完全不拦。 |
| `extra_methods` | — | off | 额外登录方式的要求，可写 off / advise / require / 数字 / 数组 / 闭包，详见上方说明。 |
| `min_methods` | — | 3 | require 模式下的最少登录方式数（密码 / 邮箱 / 恢复码 / 验证器 APP）。 |

