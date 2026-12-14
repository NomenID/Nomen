# config/email-policy.php

> این صفحه توسط `code-scripts/docgen.php` تولید می‌شود؛ بعد از تغییر کد دوباره تولیدش کنید — تغییرات دستی بازنویسی می‌شوند.
>
> منبع: `config/email-policy.php`

لیست سیاه دامنه‌های ایمیل. ثبت‌نام و تغییر ایمیل این‌جا مسدود می‌شود؛ همهٔ درخواست‌های مسدودشده یک متن واحد می‌گیرند و دلیل بر اساس دامنه جدا نمی‌شود — جداکردن دلیل یعنی به طرف مقابل بگوید فقط یک دامنه مانده است.

در مجموع ۱۱ مورد.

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

## سایر

| کلید | متغیر محیطی | مقدار پیش‌فرض | توضیح |
|---|---|---|---|
| `blocked_domains` | — | آرایهٔ خالی | Add extra blocked domains here; the message stays the same. |
