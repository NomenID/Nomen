# config/activity.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/activity.php`

最后活跃与在线列表：写入节流、后台在线卡片开关、在线判定窗口（秒）。`user_activity` 表只存最后活跃时间与 IP，不改用户资料的时间戳。

共 3 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `active_throttle` | `NOMEN_ACTIVITY_THROTTLE` | 30 | Seconds between last-active writes for signed-in users. 0 = every request; default 30. |
| `online_list` | `NOMEN_ACTIVITY_ONLINE_LIST` | 1 | Show the "Online users" card on the admin dashboard. |
| `online_window` | `NOMEN_ACTIVITY_ONLINE_WINDOW` | 900 | Seconds within which a heartbeat counts as online; default 900 = 15 minutes. |

