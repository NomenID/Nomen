# هوک: OAuth و OIDC

> این صفحه توسط `code-scripts/docgen.php` تولید میشود؛ پس از تغییر کد، فقط دوباره تولید کنید — تغییرات دستی بازنویسی میشوند.
>
> منبع: `docs-internal/docmeta/hooks.json` و نقاط فراخوانی `Hooks::filter` / `Hooks::emit` در کد

## هوکهای این گروه

| هوک | نوع | پارامترها | زمان |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | پس از صدور کد مجوز؛ `silent` یعنی این بار از صفحه تأیید عبور نشده است (قبلاً مجوز داده شده، `prompt=none`، یا یک افزونه مسیر سریع را تأیید کرده است) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | در مرحله قضاوت درخواست مجوز؛ برگرداندن رشته غیرتهی = درخواست بدون تأیید مستقیم کد دریافت میکند و بازخوانی `spicallogin=<مقدار بازگشتی>` را همراه دارد (برگرداندن `null` مسیر تأیید عادی را طی میکند). برنامههایی که قبلاً مجوز گرفتهاند مستقیماً هدایت میشوند؛ برنامههای بدون مجوز از صفحهای میانی (انیمیشن تیک + ارسال خودکار) عبور میکنند. این یک هوک استراتژی محصول است؛ اینکه تأیید رد شود یا نه را خود افزونه تعیین میکند |
| `oauth.authorize.quick.settings` | filter | '', userId, client | وقتی فعال میشود که یک افزونه ورود سریع را تأیید کرده ولی برنامه هنوز مجوز نگرفته و باید صفحه میانی رندر شود؛ مسیری داخل سایت (شروعشونده با /) را بهعنوان پیوند «کجا میتوان ورود سریع را غیرفعال کرد» برمیگرداند؛ اگر رشته خالی برگرداند، پیوندی نمایش داده نمیشود (فقط مسیرهای داخلی پذیرفته میشوند و آدرسهای خارجی نادیده گرفته میشوند) |
| `oauth.scopes` | filter | scopes | هنگام خواندن جدول اسکوپهای OAuth قابل اعطا (صفحه مجوز، ثبت برنامه، سند کشف OIDC)؛ افزونهها ورودیهای خود را به شکل «scope => توضیح» اضافه میکنند و دادههای مربوطه باید خودشان در `userinfo.claims` / `oidc.claims` اضافه کنند |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | پس از صدور access token (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | پس از پایان پردازش نقطه پایانی ابطال |
| `oidc.claims` | filter | claims, user, scopes | پس از تکمیل مونتاژ claims مربوط به id_token؛ `/api/userinfo` از این هوک عبور نمیکند |
| `userinfo.claims` | filter | claims, user, scopes | پس از آنکه `/api/userinfo` claims را مونتاژ کرد |

## نقاط فعالشدن

### oauth.authorize.approved

- نوع: run
- پارامترها: userId, clientId, scope, silent
- زمان: پس از صدور کد مجوز؛ `silent` یعنی این بار از صفحه تأیید عبور نشده است (قبلاً مجوز داده شده، `prompt=none`، یا یک افزونه مسیر سریع را تأیید کرده است)
- نقاط فعالشدن:
  - `controllers/OAuthController.php` (run، ۲ مکان)

### oauth.authorize.quick

- نوع: filter
- پارامترها: null, userId, client, scopes
- زمان: در مرحله قضاوت درخواست مجوز؛ برگرداندن رشته غیرتهی = درخواست بدون تأیید مستقیم کد دریافت میکند و بازخوانی `spicallogin=<مقدار بازگشتی>` را همراه دارد (برگرداندن `null` مسیر تأیید عادی را طی میکند). برنامههایی که قبلاً مجوز گرفتهاند مستقیماً هدایت میشوند؛ برنامههای بدون مجوز از صفحهای میانی (انیمیشن تیک + ارسال خودکار) عبور میکنند. این یک هوک استراتژی محصول است؛ اینکه تأیید رد شود یا نه را خود افزونه تعیین میکند
- نقاط فعالشدن:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- نوع: filter
- پارامترها: '', userId, client
- زمان: وقتی فعال میشود که یک افزونه ورود سریع را تأیید کرده ولی برنامه هنوز مجوز نگرفته و باید صفحه میانی رندر شود؛ مسیری داخل سایت (شروعشونده با /) را بهعنوان پیوند «کجا میتوان ورود سریع را غیرفعال کرد» برمیگرداند؛ اگر رشته خالی برگرداند، پیوندی نمایش داده نمیشود (فقط مسیرهای داخلی پذیرفته میشوند و آدرسهای خارجی نادیده گرفته میشوند)
- نقاط فعالشدن:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- نوع: filter
- پارامترها: scopes
- زمان: هنگام خواندن جدول اسکوپهای OAuth قابل اعطا (صفحه مجوز، ثبت برنامه، سند کشف OIDC)؛ افزونهها ورودیهای خود را به شکل «scope => توضیح» اضافه میکنند و دادههای مربوطه باید خودشان در `userinfo.claims` / `oidc.claims` اضافه کنند
- نقاط فعالشدن:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- نوع: run
- پارامترها: userId, clientId, scopes, grantType
- زمان: پس از صدور access token (`authorization_code` / `refresh_token`)
- نقاط فعالشدن:
  - `controllers/OAuthController.php` (run، ۲ مکان)

### oauth.token.revoked

- نوع: run
- پارامترها: tokenTypeHint
- زمان: پس از پایان پردازش نقطه پایانی ابطال
- نقاط فعالشدن:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- نوع: filter
- پارامترها: claims, user, scopes
- زمان: پس از تکمیل مونتاژ claims مربوط به id_token؛ `/api/userinfo` از این هوک عبور نمیکند
- نقاط فعالشدن:
  - `src/Oidc.php` (filter)

### userinfo.claims

- نوع: filter
- پارامترها: claims, user, scopes
- زمان: پس از آنکه `/api/userinfo` claims را مونتاژ کرد
- نقاط فعالشدن:
  - `controllers/ApiController.php` (filter)
