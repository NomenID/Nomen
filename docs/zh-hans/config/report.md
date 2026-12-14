# config/report.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/report.php`

出站上报。安装完成和升级完成各报一次站点主机名、Nomen 版本和事件类型（`install` / `upgrade`）；本机、内网和保留地址不发。`enabled` 不写就是开，写 `false` 才关；`endpoint` 留空也关。

共 1 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `endpoint` | — | https://nomenid.org/official-api/install | 接收上报的地址。留空或写成非法地址就不发；默认是官方站的 `/official-api/install`。 |

