# هوکها: ورود به سیستم و حسابها

> این صفحه توسط `code-scripts/docgen.php` تولید میشود؛ پس از تغییر کد دوباره آن را تولید کنید — ویرایشهای دستی بازنویسی خواهند شد.
>
> منبع: `docs-internal/docmeta/hooks.json` و نقاط فراخوانی `Hooks::filter` / `Hooks::emit` در کد

## هوکهای این گروه

| هوک | نوع | آرگومانها | زمان |
|---|---|---|---|
| `auth.human_check` | filter | check, context | تأیید انسانی هنگام رندر و ارسال صفحات ورود به سیستم / ثبتنام؛ `check` مقدار `required` (آیا کپچا لازم است) / `verified` (آیا قبلاً تأیید شده) است، `context` شامل page (login / register)، stage (render / verify)، identifier، ip، user_agent است. افزونهها میتوانند کپچای محاسباتی اصلی را با روشهایی مانند PoW جایگزین کنند: وقتی `verified=true` دیگر کپچا لازم نیست و وقتی `required=false` حتی فیلد ورودی هم نمایش داده نمیشود |
| `auth.login.failed` | run | message, userId, context | خروجی یکپارچه شکست ورود (پس از نوشتن رکورد گزارش فعالیت)؛ `context` شامل method، identifier، ip، is_ajax است و در صورت رد تلاش توسط غربالگری ریسک، decision نیز دارد |
| `auth.login.pre` | filter | screen, context | نقاط ورود مبتنی بر اعتبارنامه قبل از تأیید اعتبارنامه / برقراری نشست (رمز عبور، کد ایمیل، ورود شخص ثالث). `screen` شامل `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload` است، `context` شامل method، identifier، accounts (فقط id / username / email)، ip، user_agent، is_ajax است. `challenge` باعث میشود تلاش بعدی کپچای تصویری بخواهد؛ افزونهها هرگز رمز عبور را نمیبینند و نمیتوانند کاربر را بدون تأیید عبور دهند |
| `auth.notice` | filter | html | زیر سربرگ صفحه ورود / ثبتنام؛ مقدار بازگشتی عیناً خروجی میشود و در هر دو مسیر رندر PHP و Vue اعمال میشود |
| `auth.page` | run | page, context | قبل از رندر صفحه ورود / ثبتنام / کلید موقت؛ `page` مقدار `login` / `register` / `fast-pass` است، افزونهها میتوانند در این مرحله کوکی دستگاه تنظیم کنند یا وضعیت چالش را از پیش تعیین کنند |
| `auth.register.pre` | filter | screen, context | قبل از نوشتن صفحه ثبتنام اصلی و ایجاد حساب شخص ثالث در پایگاه داده؛ شکل `screen` مانند `auth.login.pre` است، `context` شامل username، email، ip، user_agent، data است |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | پس از تغییر آواتار و نوشتن آن در پایگاه داده؛ هیچکدام از دو نام فایل پیشوند `/assets/avatars/` را ندارند |
| `user.deleted` | run | userId, username, email | قبل از حذف حساب تأییدنشده از پایگاه داده؛ عکس فوری گرفتهشده قبل از حذف را دریافت میکند |
| `user.email.changed` | run | userId, oldEmail, newEmail | پس از موفقیت تغییر ایمیل اصلی |
| `user.login.succeeded` | run | userId, username | پس از برقراری نشست |
| `user.logout` | run | userId, username | قبل از پاک کردن نشست |
| `user.password.change.pre` | filter | screen, context | قبل از نوشتن هش رمز عبور جدید (تغییر از صفحه تنظیمات، تغییر در جریان بازیابی، بازنشانی با کد ایمیل، بازنشانی توسط مدیر). `screen` شامل `decision` (`allow` / `block` / `degraded`) / `message` / `payload` است؛ `context` شامل user_id، username، source (`settings` / `recovery` / `email_code` / `admin`)، new_password (رمز عبور جدید بهصورت متن ساده)، ip، user_agent است و در بازنشانی توسط مدیر admin_id / admin_username نیز دارد. block نوشتن را متوقف کرده و پاسخ خطا برمیگرداند |
| `user.password.changed` | run | userId, source | پس از نوشتن هش رمز عبور جدید؛ `source` مقدار `settings` (تغییر از صفحه تنظیمات) / `recovery` (جریان بازیابی) / `email_code` (بازنشانی با کد ایمیل) است |
| `user.profile.changed` | run | userId, profile, before | پس از ذخیره نمایه (نام نمایشی / بیو)؛ `profile` مقدار جدید و `before` مقدار قدیمی است |
| `user.registered` | run | userId, username, email (ممکن است null باشد) | پس از ثبتنام موفق و همگامسازی رکورد ایمیل |

## نقاط فراخوانی

### auth.human_check

- نوع: filter
- آرگومانها: check, context
- زمان: تأیید انسانی هنگام رندر و ارسال صفحات ورود به سیستم / ثبتنام؛ `check` مقدار `required` (آیا کپچا لازم است) / `verified` (آیا قبلاً تأیید شده) است، `context` شامل page (login / register)، stage (render / verify)، identifier، ip، user_agent است. افزونهها میتوانند کپچای محاسباتی اصلی را با روشهایی مانند PoW جایگزین کنند: وقتی `verified=true` دیگر کپچا لازم نیست و وقتی `required=false` حتی فیلد ورودی هم نمایش داده نمیشود
- نقاط فراخوانی:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- نوع: run
- آرگومانها: message, userId, context
- زمان: خروجی یکپارچه شکست ورود (پس از نوشتن رکورد گزارش فعالیت)؛ `context` شامل method، identifier، ip، is_ajax است و در صورت رد تلاش توسط غربالگری ریسک، decision نیز دارد
- نقاط فراخوانی:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- نوع: filter
- آرگومانها: screen, context
- زمان: نقاط ورود مبتنی بر اعتبارنامه قبل از تأیید اعتبارنامه / برقراری نشست (رمز عبور، کد ایمیل، ورود شخص ثالث). `screen` شامل `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload` است، `context` شامل method، identifier، accounts (فقط id / username / email)، ip، user_agent، is_ajax است. `challenge` باعث میشود تلاش بعدی کپچای تصویری بخواهد؛ افزونهها هرگز رمز عبور را نمیبینند و نمیتوانند کاربر را بدون تأیید عبور دهند
- نقاط فراخوانی:
  - `controllers/AuthController.php` (filter)

### auth.notice

- نوع: filter
- آرگومانها: html
- زمان: زیر سربرگ صفحه ورود / ثبتنام؛ مقدار بازگشتی عیناً خروجی میشود و در هر دو مسیر رندر PHP و Vue اعمال میشود
- نقاط فراخوانی:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- نوع: run
- آرگومانها: page, context
- زمان: قبل از رندر صفحه ورود / ثبتنام / کلید موقت؛ `page` مقدار `login` / `register` / `fast-pass` است، افزونهها میتوانند در این مرحله کوکی دستگاه تنظیم کنند یا وضعیت چالش را از پیش تعیین کنند
- نقاط فراخوانی:
  - `controllers/AuthController.php` (run، 3 نقطه)

### auth.register.pre

- نوع: filter
- آرگومانها: screen, context
- زمان: قبل از نوشتن صفحه ثبتنام اصلی و ایجاد حساب شخص ثالث در پایگاه داده؛ شکل `screen` مانند `auth.login.pre` است، `context` شامل username، email، ip، user_agent، data است
- نقاط فراخوانی:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- نوع: run
- آرگومانها: userId, oldAvatar, newAvatar
- زمان: پس از تغییر آواتار و نوشتن آن در پایگاه داده؛ هیچکدام از دو نام فایل پیشوند `/assets/avatars/` را ندارند
- نقاط فراخوانی:
  - `controllers/DashboardController.php` (run)

### user.deleted

- نوع: run
- آرگومانها: userId, username, email
- زمان: قبل از حذف حساب تأییدنشده از پایگاه داده؛ عکس فوری گرفتهشده قبل از حذف را دریافت میکند
- نقاط فراخوانی:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- نوع: run
- آرگومانها: userId, oldEmail, newEmail
- زمان: پس از موفقیت تغییر ایمیل اصلی
- نقاط فراخوانی:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- نوع: run
- آرگومانها: userId, username
- زمان: پس از برقراری نشست
- نقاط فراخوانی:
  - `controllers/AuthController.php` (run)

### user.logout

- نوع: run
- آرگومانها: userId, username
- زمان: قبل از پاک کردن نشست
- نقاط فراخوانی:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- نوع: filter
- آرگومانها: screen, context
- زمان: قبل از نوشتن هش رمز عبور جدید (تغییر از صفحه تنظیمات، تغییر در جریان بازیابی، بازنشانی با کد ایمیل، بازنشانی توسط مدیر). `screen` شامل `decision` (`allow` / `block` / `degraded`) / `message` / `payload` است؛ `context` شامل user_id، username، source (`settings` / `recovery` / `email_code` / `admin`)، new_password (رمز عبور جدید بهصورت متن ساده)، ip، user_agent است و در بازنشانی توسط مدیر admin_id / admin_username نیز دارد. block نوشتن را متوقف کرده و پاسخ خطا برمیگرداند
- نقاط فراخوانی:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter، 2 نقطه)

### user.password.changed

- نوع: run
- آرگومانها: userId, source
- زمان: پس از نوشتن هش رمز عبور جدید؛ `source` مقدار `settings` (تغییر از صفحه تنظیمات) / `recovery` (جریان بازیابی) / `email_code` (بازنشانی با کد ایمیل) است
- نقاط فراخوانی:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run، 2 نقطه)

### user.profile.changed

- نوع: run
- آرگومانها: userId, profile, before
- زمان: پس از ذخیره نمایه (نام نمایشی / بیو)؛ `profile` مقدار جدید و `before` مقدار قدیمی است
- نقاط فراخوانی:
  - `controllers/DashboardController.php` (run)

### user.registered

- نوع: run
- آرگومانها: userId, username, email (ممکن است null باشد)
- زمان: پس از ثبتنام موفق و همگامسازی رکورد ایمیل
- نقاط فراخوانی:
  - `controllers/AuthController.php` (run، 2 نقطه)
  - `controllers/IdentityController.php` (run)
