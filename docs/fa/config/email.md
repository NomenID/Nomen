# config/email.php

> این صفحه توسط `code-scripts/docgen.php` تولید می‌شود؛ پس از تغییر کد دوباره تولید کنید — تغییرات دستی بازنویسی می‌شوند.
>
> منبع: `config/email.php`

پیکربندی ارسال SMTP. اگر کل بلاک خالی بماند، هیچ ایمیلی ارسال نمی‌شود: فعال‌سازی ثبت‌نام، بازیابی رمز عبور و ایمیل‌های اطلاع‌رسانی بی‌صدا رد می‌شوند و خود قابلیت‌ها تحت تأثیر قرار نمی‌گیرند.

در مجموع 7 مورد.

## موارد پیکربندی

| کلید | متغیر محیطی | مقدار پیش‌فرض | توضیح |
|---|---|---|---|
| `host` | `SMTP_HOST` | '' | — |
| `port` | `SMTP_PORT` | 587 | — |
| `username` | `SMTP_USERNAME` | '' | — |
| `password` | `SMTP_PASSWORD` | '' | — |
| `from_email` | `SMTP_FROM_EMAIL` | '' | — |
| `from_name` | `SMTP_FROM_NAME` | — | — |
| `encryption` | `SMTP_ENCRYPTION` | tls | — |
