# config/email-policy.php

> 本頁由 `code-scripts/docgen.php` 產生，改完程式碼重新產生即可；手改會被覆蓋。
>
> 來源：`config/email-policy.php`

電子郵件網域黑名單。註冊和換電子郵件時按這裡攔截，攔下來統一回同一句文案，不依網域區分理由——分開說等於告訴對方只差一個網域就過了。

共 11 項。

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

| 鍵 | 環境變數 | 預設值 | 說明 |
|---|---|---|---|
| `blocked_domains` | — | 空陣列 | Add extra blocked domains here; the message stays the same. |
