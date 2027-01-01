# config/account.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/account.php`

停用账号页与申诉的开关：是否向用户显示停用原因、是否允许已停用账号在验证身份后申诉。默认值在这里，后台「设置」可改。

共 2 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `show_disable_reason` | — | true | Show the reason written by the administrator on the disabled-account page. |
| `appeal_enabled` | — | false | Allow a disabled user to submit an appeal after verifying their identity. |

