# config/nomencode.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/nomencode.php`

NomenCode 解析器的设置：用 PHP 还是常驻守护进程 / 本机装的 C 可执行文件、要不要展开文件模板、HTML 白名单开关，以及 `@redirect` 没写状态码时用的默认值。

共 9 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `engine` | — | php | 解析器：`php` 用核心自带的实现（默认），`c` 用常驻守护进程或 `binary` 指的 NomenCode 可执行文件，`auto` 有其中一种就走 C。 |
| `socket` | — | '' | `nomencode daemon --socket` 的 Unix socket 路径，如 `/run/nomencode/render.sock`。设了就优先走常驻进程，一次渲染只花一次本地往返；连不上自动回退 `binary` 和 PHP。 |
| `endpoint` | — | '' | 守护进程的 `host:port`，给 Windows 或另一台机器用；`socket` 优先。 |
| `binary` | — | '' | C 解析器的绝对路径；没有守护进程时用它起子进程。留空等于不用 C。宝塔主机要把这个目录加进 `open_basedir`。 |
| `templates` | — | true | 是否通过 `nomencode.template` 钩子展开 `{{Name\|arg}}`。核心自己不读文件，模板由 Pages 提供。 |
| `template_depth` | — | 16 | 模板最多嵌套几层，超了保留原文并写日志。 |
| `html` | — | true | 是否允许裸 HTML 和 `::html` 块。关掉后两种写法都按代码显示，内容一律转义。 |
| `timeout` | — | 1 | 单次 C 渲染（守护进程或子进程）最多等多少秒，超了当次回退 PHP。 |
| `redirect_status` | — | 301 | `@redirect` 没写 `code=` / `status=` / `permanent` / `temporary` 时用的状态码，只能是 301 或 302。Pages 默认 301；想和命令行 C 版一致就写 302。 |

