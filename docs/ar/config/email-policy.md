# config/email-policy.php

> تُنشأ هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد إنشاءها بعد تعديل الكود — أي تعديل يدوي سيُستبدل.
>
> المصدر: `config/email-policy.php`

قائمة حظر نطاقات البريد الإلكتروني. يُحظر هنا التسجيل وتغيير البريد الإلكتروني، وتُرد المحاولات المحجوبة برسالة واحدة موحدة دون تمييز حسب النطاق — فالتفصيل يعني إخبار الطرف أنه على بُعد نطاق واحد فقط من النجاح.

إجمالًا 11 عنصرًا.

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

## أخرى

| المفتاح | متغير البيئة | القيمة الافتراضية | الوصف |
|---|---|---|---|
| `blocked_domains` | — | مصفوفة فارغة | Add extra blocked domains here; the message stays the same. |
