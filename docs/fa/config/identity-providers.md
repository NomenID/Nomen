# config/identity-providers.php

> این صفحه توسط `code-scripts/docgen.php` تولید میشود؛ پس از تغییر کد آن را دوباره تولید کنید — تغییرات دستی بازنویسی میشوند.
>
> منبع: `config/identity-providers.php`

پیشتنظیمهای ورود از طریق شخص ثالث. هر فیلد را میتوان در پنل مدیریت، در بخش «روشهای ورود»، بازنویسی کرد؛ این جدول فقط مقادیر اولیهای است که هنگام ایجاد یک ارائهدهندهٔ جدید استفاده میشود. نام فیلدها با کلیدهای JSON که userinfo هر ارائهدهنده برمیگرداند مطابقت دارد.

در مجموع 56 مورد.

## github

| کلید | متغیر محیطی | مقدار پیشفرض | توضیح |
|---|---|---|---|
| `github.logo` | — | /assets/providers/github.svg | آدرس آیکون روی دکمه؛ اگر خالی باشد، از حرف اول استفاده میشود |
| `github.name` | — | GitHub | نام نمایشی |
| `github.type` | — | oauth2 | نوع پروتکل؛ در حال حاضر فقط `oauth2` |
| `github.authorize_url` | — | https://github.com/login/oauth/authorize | آدرس صفحهٔ مجوز؛ جایی که مرورگر به آن هدایت میشود |
| `github.token_url` | — | https://github.com/login/oauth/access_token | آدرس تعویض توکن |
| `github.userinfo_url` | — | https://api.github.com/user | آدرس دریافت اطلاعات کاربر |
| `github.emails_url` | — | https://api.github.com/user/emails | آدرس دریافت فهرست ایمیلها؛ اگر خالی باشد، پرسوجو نمیشود |
| `github.scopes` | — | read:user user:email | scopeهای درخواستی، جدا شده با فاصله |
| `github.subject_field` | — | id | فیلدی در اطلاعات کاربر که بهعنوان شناسهٔ یکتا استفاده میشود |
| `github.email_field` | — | email | فیلد ایمیل |
| `github.name_field` | — | name | فیلد نام نمایشی |
| `github.avatar_field` | — | avatar_url | فیلد آواتار |
| `github.email_verified_field` | — | '' | فیلد «آیا ایمیل تأیید شده است»؛ اگر خالی باشد، به ایمیل برگشتی از ارائهدهنده اعتماد میشود |
| `github.token_auth` | — | post | محل قرارگیری اعتبارنامه هنگام تعویض توکن: `post` در فرم، `basic` در هدر Authorization |

## google

| کلید | متغیر محیطی | مقدار پیشفرض | توضیح |
|---|---|---|---|
| `google.logo` | — | /assets/providers/google.svg | آدرس آیکون روی دکمه؛ اگر خالی باشد، از حرف اول استفاده میشود |
| `google.name` | — | Google | نام نمایشی |
| `google.type` | — | oidc | نوع پروتکل؛ در حال حاضر فقط `oauth2` |
| `google.authorize_url` | — | https://accounts.google.com/o/oauth2/v2/auth | آدرس صفحهٔ مجوز؛ جایی که مرورگر به آن هدایت میشود |
| `google.token_url` | — | https://oauth2.googleapis.com/token | آدرس تعویض توکن |
| `google.userinfo_url` | — | https://openidconnect.googleapis.com/v1/userinfo | آدرس دریافت اطلاعات کاربر |
| `google.emails_url` | — | '' | آدرس دریافت فهرست ایمیلها؛ اگر خالی باشد، پرسوجو نمیشود |
| `google.scopes` | — | openid profile email | scopeهای درخواستی، جدا شده با فاصله |
| `google.subject_field` | — | sub | فیلدی در اطلاعات کاربر که بهعنوان شناسهٔ یکتا استفاده میشود |
| `google.email_field` | — | email | فیلد ایمیل |
| `google.name_field` | — | name | فیلد نام نمایشی |
| `google.avatar_field` | — | picture | فیلد آواتار |
| `google.email_verified_field` | — | email_verified | فیلد «آیا ایمیل تأیید شده است»؛ اگر خالی باشد، به ایمیل برگشتی از ارائهدهنده اعتماد میشود |
| `google.token_auth` | — | post | محل قرارگیری اعتبارنامه هنگام تعویض توکن: `post` در فرم، `basic` در هدر Authorization |

## microsoft

| کلید | متغیر محیطی | مقدار پیشفرض | توضیح |
|---|---|---|---|
| `microsoft.logo` | — | /assets/providers/microsoft.svg | آدرس آیکون روی دکمه؛ اگر خالی باشد، از حرف اول استفاده میشود |
| `microsoft.name` | — | Microsoft | نام نمایشی |
| `microsoft.type` | — | oidc | نوع پروتکل؛ در حال حاضر فقط `oauth2` |
| `microsoft.authorize_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/authorize | آدرس صفحهٔ مجوز؛ جایی که مرورگر به آن هدایت میشود |
| `microsoft.token_url` | — | https://login.microsoftonline.com/common/oauth2/v2.0/token | آدرس تعویض توکن |
| `microsoft.userinfo_url` | — | https://graph.microsoft.com/oidc/userinfo | آدرس دریافت اطلاعات کاربر |
| `microsoft.emails_url` | — | '' | آدرس دریافت فهرست ایمیلها؛ اگر خالی باشد، پرسوجو نمیشود |
| `microsoft.scopes` | — | openid profile email | scopeهای درخواستی، جدا شده با فاصله |
| `microsoft.subject_field` | — | sub | فیلدی در اطلاعات کاربر که بهعنوان شناسهٔ یکتا استفاده میشود |
| `microsoft.email_field` | — | email | فیلد ایمیل |
| `microsoft.name_field` | — | name | فیلد نام نمایشی |
| `microsoft.avatar_field` | — | picture | فیلد آواتار |
| `microsoft.email_verified_field` | — | '' | فیلد «آیا ایمیل تأیید شده است»؛ اگر خالی باشد، به ایمیل برگشتی از ارائهدهنده اعتماد میشود |
| `microsoft.token_auth` | — | post | محل قرارگیری اعتبارنامه هنگام تعویض توکن: `post` در فرم، `basic` در هدر Authorization |

## caellabid

| کلید | متغیر محیطی | مقدار پیشفرض | توضیح |
|---|---|---|---|
| `caellabid.logo` | — | /assets/providers/caellabid.svg | آدرس آیکون روی دکمه؛ اگر خالی باشد، از حرف اول استفاده میشود |
| `caellabid.name` | — | CaelLabID | نام نمایشی |
| `caellabid.type` | — | oidc | نوع پروتکل؛ در حال حاضر فقط `oauth2` |
| `caellabid.authorize_url` | — | https://id.caellab.com/oauth/authorize | آدرس صفحهٔ مجوز؛ جایی که مرورگر به آن هدایت میشود |
| `caellabid.token_url` | — | https://id.caellab.com/oauth/token | آدرس تعویض توکن |
| `caellabid.userinfo_url` | — | https://id.caellab.com/api/userinfo | آدرس دریافت اطلاعات کاربر |
| `caellabid.emails_url` | — | '' | آدرس دریافت فهرست ایمیلها؛ اگر خالی باشد، پرسوجو نمیشود |
| `caellabid.scopes` | — | openid profile | scopeهای درخواستی، جدا شده با فاصله |
| `caellabid.subject_field` | — | sub | فیلدی در اطلاعات کاربر که بهعنوان شناسهٔ یکتا استفاده میشود |
| `caellabid.email_field` | — | email | فیلد ایمیل |
| `caellabid.name_field` | — | display_name | فیلد نام نمایشی |
| `caellabid.avatar_field` | — | avatar | فیلد آواتار |
| `caellabid.email_verified_field` | — | '' | فیلد «آیا ایمیل تأیید شده است»؛ اگر خالی باشد، به ایمیل برگشتی از ارائهدهنده اعتماد میشود |
| `caellabid.token_auth` | — | post | محل قرارگیری اعتبارنامه هنگام تعویض توکن: `post` در فرم، `basic` در هدر Authorization |
