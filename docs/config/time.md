# config/time.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/time.php`

时间与时区：站点时区（IANA 名或固定偏移）、是否允许用户自选时区、旧数据转 UTC 用的来源时区，以及需要特殊规则时的 `resolver` 回调。数据库里一律存 UTC。

共 4 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `timezone` | `NOMEN_TIME_ZONE` | UTC | Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows. |
| `user_timezone` | `NOMEN_TIME_USER_ZONE` | 1 | Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere. |
| `legacy_timezone` | `NOMEN_TIME_LEGACY_ZONE` | null | 升级时把旧数据按这个时区一次性转成 UTC。老站升级前设成旧数据实际用的时区；新装站不用管。留空先用 `timezone`，仍是默认 UTC 时用 PHP 启动前的默认时区兜底；MySQL 服务器时区和 PHP 不一致时必须显式写。转换前会自动备份数据库，并在 `app_meta` 记标记，只跑一次。 |
| `resolver` | — | null | 自定义时区规则：返回 `DateTimeZone` 或时区名 / 偏移字符串，参数是当前 UTC 时刻。适合按历史日期、特殊夏令时写逻辑；返回 null / 非法值时回退到 `timezone`。 |

