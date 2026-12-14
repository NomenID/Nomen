# config/csp.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/csp.php`

内容安全策略：默认只上报（Content-Security-Policy-Report-Only），站长看过 `/csp-report` 的日志再切 enforce。enforce 会拦掉皮肤 / 插件里没带 nonce 的内联脚本和 `onclick` 属性。

共 2 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | Violation report URL. Empty = no report-uri. |

