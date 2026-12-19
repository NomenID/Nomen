# config/app.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/app.php`

框架主配置：版本号、安全参数、会话有效期、限流阈值、可选功能开关、数据库和 Redis 连接。大部分键可以由 `.env` 或安装器生成的 `config/installed.php` 覆盖，表里的「默认值」是这两者都没写时用的兜底。

共 65 项。

## Basics

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `name` | — | ← brand.name | 取自 `config/brand.php` 的 `name` |
| `version` | — | 1.21.0 | 版本号，整个仓库只有这一处；发版改这里，打包脚本从它取包名 |
| `base_url` | — | ← brand.base_url | 取自 `config/brand.php` 的 `base_url` |

## Security

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `pepper` | `APP_PEPPER` | change-me-to-another-random-string | WARNING: the pepper is part of every password hash. Once live it must never change; changing it makes every existing password unverifiable, with no rollback. |
| `secret_key` | `APP_SECRET` | change-me-to-a-random-string | Currently unused; kept for future use. |
| `csrf_enabled` | — | true | 是否校验 CSRF token。正常别关，关了所有表单都没有跨站防护 |

## Session

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `session_lifetime` | — | 7200 | cookie lifetime for signed-out visitors: 2 hours |
| `session_name` | — | ← brand.session_name | 取自 `config/brand.php` 的 `session_name` |
| `login_ttl` | — | 2592000 | Default lifetime after sign-in: sign in again after 30 days of inactivity; each visit extends it. |
| `login_max_ttl` | — | 7776000 | Hard cap from the moment of sign-in: 90 days, then a new sign-in is required. |
| `login_captcha_threshold` | — | 5 | Login protection per-IP login attempts per minute above which a captcha is required |
| `login_ip_hard_limit` | — | 20 | per-IP login attempts per minute hard limit; above this, reject |
| `two_factor_pending_ttl` | — | 600 | lifetime of a pending second-factor session (seconds) |
| `login_failed_method_ttl` | — | 900 | How long the sign-in page remembers "already tried this method" (seconds); after that the hint is dropped so returning the next day is not confusing. |
| `support_email` | — | ← brand.support_email | Public contact address shown to users; do not use a personal admin mailbox here. |
| `admin_notify_email` | — | ← brand.admin_notify_email | Recipient for "new ticket" admin notices: the admin's own mailbox, separate from support_email. Notices are batched according to admin_notify_window below; not one mail per ticket. |
| `recovery_ctx_ttl` | — | 7200 | Account recovery lifetime of the account context on the appeal page (seconds) |
| `recovery_submit_limit` | — | 5 | per-IP appeal submissions |
| `recovery_submit_window` | — | 3600 | window for the limit above (seconds) |
| `recovery_token_ttl` | — | 604800 | lifetime of the recovery sign-in link (seconds) |
| `recovery_attach_max_bytes` | — | 1048576 | per-image proof limit (1MB; larger files are rejected) |
| `recovery_attach_max_count` | — | 5 | maximum images per appeal |
| `recovery_attach_tmp_ttl` | — | 7200 | how long unsubmitted staged images are kept (seconds) |
| `recovery_upload_limit` | — | 40 | per-IP uploads per hour |
| `recovery_upload_window` | — | 3600 | 上面那条上传次数上限的统计窗口（秒） |
| `admin_notify_window` | — | 86400 | Throttle window for "new ticket" admin notices (seconds). One window is shared site-wide: the first ticket in a window sends a summary mail immediately, later tickets in the same window are stored without mail and included in the next window. 86400 = at most one mail per day (the requested default); lower it for faster notices. |

## OAuth

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `auth_code_ttl` | — | 600 | authorization code lifetime: 10 minutes |
| `access_token_ttl` | — | 3600 | access token lifetime: 1 hour |
| `refresh_token_ttl` | — | 15552000 | refresh token lifetime: 180 days |
| `device_token_ttl` | — | 2592000 | 移动应用经 /api/mobile/device-token 换来的长期访问令牌（设备令牌）有效期：30 天 |
| `token_hash_algorithm` | — | sha512 | token hash algorithm (keeps old SHA-256 rows verifiable) |
| `oauth_redirect_schemes` | — | — | Extra redirect_uri schemes allowed for mobile apps (empty by default; https and loopback http are always allowed). |

## features

Optional features: all off by default, so sites only opt in to what they need. guardians  family and minor supervision (parental consent, parent email, family page) country    ask for country / region at sign-up (with IP prefill) The installer's "Extensions" step can enable them; afterwards edit the features section in config/installed.php or use the environment variables.

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `features.guardians` | — | 关（用 FEATURE_* 或 `installed.php` 打开） | 家庭与未成年监护：家长同意、家长邮箱、家庭页 |
| `features.country` | — | 关（用 FEATURE_* 或 `installed.php` 打开） | 注册时填写国家 / 地区（含按 IP 预填） |
| `features.botkeys` | — | 关（用 FEATURE_* 或 `installed.php` 打开） | — |

## 其他

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `language_default` | `APP_LANGUAGE` | zh-hans | Languages Fallback when signed out and the browser language matches nothing; the installer's "Site" step sets it. |
| `language_allow_switch` | — | true | When off, the site always uses the default language: language picker, ?lang=, and per-account preference stop working. |

## Database

driver is mysql / mariadb / sqlite SQLite uses path, relative to the project root; the other fields are ignored.

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `db.driver` | `DB_DRIVER` | mysql | `mysql` / `mariadb` / `sqlite`；写 `sqlite` 时只看 `path` |
| `db.host` | `DB_HOST` | 127.0.0.1 | MySQL 主机名或 IP |
| `db.port` | `DB_PORT` | 3306 | MySQL 端口 |
| `db.name` | `DB_NAME` | nomen | 库名 |
| `db.user` | `DB_USER` | nomen | 库账号。每个库用自己的专用账号，别用 root |
| `db.pass` | `DB_PASS` | '' | 库密码 |
| `db.path` | `DB_PATH` | database/nomen.sqlite | SQLite 文件路径，相对路径按项目根算 |

## Redis

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `redis.host` | `REDIS_HOST` | 127.0.0.1 | Redis 主机名或 IP |
| `redis.port` | `REDIS_PORT` | 6379 | Redis 端口 |
| `redis.db` | `REDIS_DB` | 0 | Redis 库编号，和别的程序共用实例时错开 |
| `redis.password` | `REDIS_PASSWORD` | '' | Redis 密码，没设密码就留空 |

## Cache

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `cache.file_max_mb` | `CACHE_FILE_MAX_MB` | 64 | File cache directory limit; oldest entries are evicted first. 0 = unlimited. |

## OAuth scopes

Available OAuth scopes

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `scopes.openid` | — | Basic profile | 只给 `sub`，身份标识 |
| `scopes.profile` | — | username, display name, avatar | 昵称和头像 |
| `scopes.email` | — | Verified email | 已验证的邮箱 |
| `scopes.gender` | — | Gender | — |
| `scopes.birthdate` | — | Date of birth | — |
| `scopes.country` | — | Country / Region | — |
| `scopes.bot.keys` | — | Create and manage bot keys for you | — |
| `scopes.mobile.status` | — | Read summarized status for mobile apps | — |

## scope_risks

授权页的风险档位（low / medium / high）。没写的走核心默认（见 OAuthClients）：身份类低、联系方式和资料类中、能替用户动手的高。插件补的 scope 默认 high。

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `scope_risks.email` | — | medium | — |
| `scope_risks.gender` | — | medium | — |
| `scope_risks.birthdate` | — | medium | — |
| `scope_risks.country` | — | medium | — |
| `scope_risks.bot.keys` | — | high | — |
| `scope_risks.mobile.status` | — | medium | — |

## 其他

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `webauthn_origin` | — | ← brand.base_url | WebAuthn 的 RP ID，必须和浏览器地址栏的站点一致 |
| `webauthn_rp_name` | — | ← brand.name | WebAuthn 弹窗里显示的站点名 |

