# جدول دادهها: ورود از طریق شخص ثالث

> این صفحه توسط `code-scripts/docgen.php` تولید میشود؛ پس از تغییر کد دوباره تولید کنید؛ ویرایش دستی بازنویسی میشود.
>
> منبع: `database/schema.sql` و `docs-internal/docmeta/tables.json`

## ورود از طریق شخص ثالث

### identity_providers

پیکربندی ارائهدهندگان ورود از طریق شخص ثالث. GitHub / Google / Microsoft / CaelLabID از پیش تنظیم شدهاند؛ همچنین میتوانید ارائهدهنده OAuth2 خود را اضافه کنید.

| فیلد | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `slug` | VARCHAR(32) | خیر | — | — |
| `name` | VARCHAR(64) | خیر | — | — |
| `logo` | VARCHAR(255) | خیر | '' | — |
| `type` | VARCHAR(16) | خیر | oauth2 | — |
| `client_id` | VARCHAR(255) | خیر | '' | برنامهای که به آن تعلق دارد (`oauth_clients.client_id`) |
| `client_secret` | VARCHAR(255) | خیر | '' | — |
| `authorize_url` | VARCHAR(500) | خیر | '' | — |
| `token_url` | VARCHAR(500) | خیر | '' | — |
| `userinfo_url` | VARCHAR(500) | خیر | '' | — |
| `emails_url` | VARCHAR(500) | خیر | '' | — |
| `scopes` | VARCHAR(500) | خیر | '' | — |
| `subject_field` | VARCHAR(64) | خیر | sub | — |
| `email_field` | VARCHAR(64) | خیر | email | — |
| `name_field` | VARCHAR(64) | خیر | name | — |
| `avatar_field` | VARCHAR(64) | خیر | picture | — |
| `email_verified_field` | VARCHAR(64) | خیر | '' | — |
| `token_auth` | VARCHAR(8) | خیر | post | — |
| `extra_authorize_params` | VARCHAR(500) | خیر | '' | — |
| `enabled` | TINYINT(1) | خیر | 1 | — |
| `sort_order` | INT | خیر | 0 | — |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |
| `updated_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان آخرین تغییر |

ایندکسها: کلید اصلی `PRIMARY` (id)؛ یکتا `uk_identity_providers_slug` (slug)

### user_identities

رابطه پیوند بین کاربر و هویت شخص ثالث. یک حساب میتواند به چندین ارائهدهنده پیوند بخورد؛ فقط هویتهایی با ایمیل تأییدشده بهطور خودکار با حساب همان ایمیل ادغام میشوند.

| فیلد | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | BIGINT | خیر | — | کلید اصلی خودافزاینده |
| `user_id` | INT | خیر | — | حسابی که به آن تعلق دارد (`users.id`) |
| `provider_id` | INT | خیر | — | — |
| `subject` | VARCHAR(191) | خیر | — | — |
| `email` | VARCHAR(255) | بله | NULL | — |
| `display_name` | VARCHAR(191) | بله | NULL | — |
| `avatar_url` | VARCHAR(500) | بله | NULL | — |
| `raw` | MEDIUMTEXT | بله | — | — |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |
| `updated_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان آخرین تغییر |

ایندکسها: کلید اصلی `PRIMARY` (id)؛ یکتا `uk_user_identities_provider_subject` (provider_id, subject)؛ یکتا `uk_user_identities_user_provider` (user_id, provider_id)؛ عادی `idx_user_identities_user` (user_id)
