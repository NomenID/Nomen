# config/security.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/security.php`

共 8 项。

## 配置项

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `preset` | — | baseline | baseline keeps two-step verification off; standard asks on new devices; strict asks on every sign-in. |
| `locked` | — | false | When true, the admin settings page cannot change two-step verification or its methods. |
| `login_2fa` | — | null | off / new_device / every_login. null keeps the preset value. |
| `trust_device_days` | — | null | Days a trusted device skips the new-device prompt (1-365). null keeps the preset value. |

## methods

Second-step methods: true allows, false disallows, null keeps the preset value.

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `methods.password` | — | null | Account password. |
| `methods.email_code` | — | null | Email verification code. |
| `methods.totp` | — | null | Authenticator app (TOTP). |
| `methods.oauth` | — | null | Any linked third-party account; oauth:<slug> overrides one provider. |

