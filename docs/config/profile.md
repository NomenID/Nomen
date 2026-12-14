# config/profile.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/profile.php`

个人资料字段的编辑范围：普通用户能不能自己改性别 / 出生日期。管理员不受限制；家庭里由家长管理孩子的这两项。

共 2 项。

## editable

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `editable.gender` | — | true | Whether regular users may change their own gender. Admins bypass this; parents manage children in a family. |
| `editable.birth_date` | — | true | Whether regular users may change their own date of birth. Admins bypass this; parents manage children in a family. |

