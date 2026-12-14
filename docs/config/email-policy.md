# config/email-policy.php

> 本页由 `code-scripts/docgen.php` 生成，改代码后重新生成即可；手改会被覆盖。
>
> 来源：`config/email-policy.php`

邮箱域名黑名单。注册和换邮箱时按这里拦截，拦下来统一回同一句文案，不按域名区分理由——分开说等于告诉对方只差一个域名就过了。

共 11 项。

## reserved_domains

Reserved domains (RFC 2606): never deliverable, only used for made-up or placeholder addresses.

- `example.com`
- `example.net`
- `example.org`
- `example.edu`

## reserved_tlds

Reserved suffixes: entire TLDs / special-use suffixes (RFC 2606 / 6761 / 7686).

- `test`
- `example`
- `invalid`
- `localhost`
- `local`
- `onion`

## 其他

| 键 | 环境变量 | 默认值 | 说明 |
|---|---|---|---|
| `blocked_domains` | — | 空数组 | Add extra blocked domains here; the message stays the same. |

