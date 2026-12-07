# config/install-report.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/install-report.php`

安装完成时的一次性上报：站点主机名和 Nomen 版本，只在安装器跑完时发一次。本机、内网和保留地址不发；不想上报就把 `enabled` 关掉，或者把 `endpoint` 留空。

共 2 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `enabled` | — | true | 是否在安装完成后发送一次性上报，默认开。 |
| `endpoint` | — | https://nomenid.org/official-api/install | 接收上报的地址。留空或写成非法地址就不发；默认是官方站的 `/official-api/install`。 |

