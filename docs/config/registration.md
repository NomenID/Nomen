# config/registration.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/registration.php`

共 8 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `email_required` | — | true | Require an email address to finish signing up. |
| `email_optional_confirm` | — | true | Confirm the consequences before an optional email is skipped. |
| `email_required_for_privileged` | — | true | Require a verified email for administrators and privileged accounts. |
| `min_methods` | — | 1 | Minimum primary sign-in methods at sign-up (1-2). |

## methods

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `methods.password` | — | true | Allow password sign-up. |
| `methods.email` | — | true | Allow email-code sign-up (needs outgoing mail and email-code sign-in on). |
| `methods.oauth` | — | true | Allow creating new accounts with third-party sign-in. |

## 其他

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `trust_oauth_email` | — | never | How far to trust a provider-reported email: never / verified / full. |

