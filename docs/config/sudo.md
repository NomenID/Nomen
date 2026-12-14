# config/sudo.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/sudo.php`

sudo 模式：会话空闲有效期、验证尝试限流，以及经典提示念几次。Web 终端用验证链接复核（TOTP 或密码），CLI 仍收密码。

共 4 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `ttl` | — | 900 | sudo 会话空闲多久后失效（秒），默认 900 = 15 分钟。每条 sudo 命令把窗口往后推；界面上不显示倒计时。 |
| `max_attempts` | — | 5 | `window` 秒内允许失败的密码 / 验证码次数，默认 5。 |
| `window` | — | 600 | 限流窗口（秒），默认 600。 |
| `lecture` | — | until_success | 经典 sudo 提示念几次：`until_success` 首次验证成功前每次都念（默认）、`once` 每个账户只在第一次运行 sudo 时念、`always` 每次都念、`off` 不念。 |

