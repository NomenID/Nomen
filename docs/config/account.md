# config/account.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/account.php`

停用账号页与申诉的开关：显示停用原因、是否允许申诉、用户能否继续回复、每轮消息上限。默认值在这里，后台「设置」可改。

共 4 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `show_disable_reason` | — | true | Show the reason written by the administrator on the disabled-account page. |
| `appeal_enabled` | — | false | Allow a disabled user to submit an appeal after verifying their identity. |
| `appeal_user_replies` | — | true | Let a disabled user keep replying in the appeal ticket. An administrator reply starts a new round. |
| `appeal_message_limit` | — | 10 | Maximum user messages per round (the opening message counts). 0 means no limit. |

