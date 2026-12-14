# config/passwords.php

> این صفحه توسط `code-scripts/docgen.php` تولید می‌شود؛ بعد از تغییر کد دوباره تولیدش کنید — تغییرات دستی بازنویسی می‌شوند.
>
> منبع: `config/passwords.php`

هش کردن رمز عبور. به‌طور پیش‌فرض بر اساس توانایی میزبان، Argon2id به‌صورت خودکار انتخاب می‌شود؛ وقتی PHP Argon2 نداشته باشد یا `memory_limit` جا نیاورد، به‌صورت خودکار از bcrypt استفاده می‌شود. تغییر فقط روی هش‌های جدیدی که از آن به بعد نوشته می‌شوند اثر دارد؛ هش‌های موجود در ورود بعدی کاربر طبق `upgrade` به‌صورت خودکار بازنویسی می‌شوند.

در مجموع ۳ مورد.

## موارد پیکربندی

| کلید | متغیر محیطی | مقدار پیش‌فرض | توضیح |
|---|---|---|---|
| `algorithm` | — | auto | auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt |
| `options` | — | آرایهٔ خالی | Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12). |
| `upgrade` | — | on_login | on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change) |
