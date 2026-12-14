# 钩子：邮件与通知

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`docs-internal/docmeta/hooks.json` 和代码里的 `Hooks::filter` / `Hooks::emit` 调用点

## 本组钩子

| 钩子 | 类型 | 参数 | 时机 |
|---|---|---|---|
| `email.recipients` | filter | to, subject | `Email::sendDetailed()` 在 `email.sending` 之后、抑制标记检查与投递之前；`to` 是当前收件地址，返回非空字符串可改投（例如测试环境统一改到一个邮箱） |
| `email.sending` | filter | payload（to / subject / body）, embedded | 真正投递 SMTP 之前；返回数组可替换 |
| `email.sent` | run | to, subject, ok, error | SMTP 投递结束（成功或失败都触发）；SMTP 未配置 / vendor 缺失也算 `ok=false` |
| `email.template.data` | filter | opts, locale | `EmailTemplate::render()` 翻译文案和拼 HTML 之前；`opts` 是 title / subtitle / preheader / badge / blocks / button / footnote / prefs_url，`locale` 是收件语言。返回数组替换模板数据 |
| `notification.created` | run | userId, category, title, body, notificationId | 站内通知入库之后、发邮件之前 |
| `notification.recipient` | filter | to, userId, context | 系统通知要发邮件、收件地址已解析（含未成年账号转监护人邮箱）之后；`context` 有 category / title / email。返回非空字符串替换收件地址 |

## 触发点

### email.recipients

- 类型：filter
- 参数：to, subject
- 时机：`Email::sendDetailed()` 在 `email.sending` 之后、抑制标记检查与投递之前；`to` 是当前收件地址，返回非空字符串可改投（例如测试环境统一改到一个邮箱）
- 触发点：
  - `src/Email.php`（filter）

### email.sending

- 类型：filter
- 参数：payload（to / subject / body）, embedded
- 时机：真正投递 SMTP 之前；返回数组可替换
- 触发点：
  - `src/Email.php`（filter）

### email.sent

- 类型：run
- 参数：to, subject, ok, error
- 时机：SMTP 投递结束（成功或失败都触发）；SMTP 未配置 / vendor 缺失也算 `ok=false`
- 触发点：
  - `src/Email.php`（run）

### email.template.data

- 类型：filter
- 参数：opts, locale
- 时机：`EmailTemplate::render()` 翻译文案和拼 HTML 之前；`opts` 是 title / subtitle / preheader / badge / blocks / button / footnote / prefs_url，`locale` 是收件语言。返回数组替换模板数据
- 触发点：
  - `src/EmailTemplate.php`（filter）

### notification.created

- 类型：run
- 参数：userId, category, title, body, notificationId
- 时机：站内通知入库之后、发邮件之前
- 触发点：
  - `src/NotificationHelper.php`（run）

### notification.recipient

- 类型：filter
- 参数：to, userId, context
- 时机：系统通知要发邮件、收件地址已解析（含未成年账号转监护人邮箱）之后；`context` 有 category / title / email。返回非空字符串替换收件地址
- 触发点：
  - `src/NotificationHelper.php`（filter）

