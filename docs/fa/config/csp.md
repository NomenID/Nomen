# config/csp.php

> این صفحه توسط `code-scripts/docgen.php` تولید می‌شود؛ پس از تغییر کد دوباره تولید کنید — ویرایش‌های دستی بازنویسی می‌شوند.
>
> منبع: `config/csp.php`

خط‌مشی امنیت محتوا: به‌صورت پیش‌فرض فقط گزارش می‌دهد (Content-Security-Policy-Report-Only)؛ پس از اینکه مدیر سایت لاگ‌های `/csp-report` را بررسی کرد، به enforce تغییر دهید. enforce اسکریپت‌های داخلی و ویژگی‌های `onclick` بدون nonce را در پوسته‌ها / افزونه‌ها مسدود می‌کند.

در مجموع ۴ مورد.

## موارد پیکربندی

| کلید | متغیر محیطی | پیش‌فرض | توضیح |
|---|---|---|---|
| `mode` | `NOMEN_CSP_MODE` | report | — |
| `report_uri` | — | /csp-report | نشانی URL گزارش نقض. خالی = بدون report-uri. |
| `script_src` | — | آرایهٔ خالی | منابع اضافی افزوده‌شده به `script-src`، مثلاً `['https://verify.example.com']`. خالی = فقط همین سایت و اسکریپت‌های داخلی با nonce درخواست. |
| `connect_src` | — | آرایهٔ خالی | منابع اضافی افزوده‌شده به `connect-src`، مثلاً `['https://api.example.com']`. خالی = فقط درخواست‌های same-origin. |
