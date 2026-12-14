# جدولهای داده: OAuth و پلتفرم باز

> این صفحه توسط `code-scripts/docgen.php` تولید میشود؛ پس از تغییر کد، کافی است دوباره تولید شود؛ تغییرات دستی بازنویسی میشوند.
>
> منبع: `database/schema.sql` و `docs-internal/docmeta/tables.json`

## OAuth و پلتفرم باز

### oauth_clients

برنامههای OAuth. `client_id` / `client_secret`، فهرست سفید نشانیهای بازگشت، محدودههای مجاز و توسعهدهنده متعلق — همه در این جدول قرار دارند.

| فیلد | نوع | قابل NULL بودن | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `client_id` | VARCHAR(64) | خیر | — | شناسه عمومی برنامه که در پیوند مجوزدهی ظاهر میشود |
| `client_secret` | VARCHAR(128) | خیر | — | کلید امنیتی برنامه؛ فقط بهصورت هش ذخیره میشود؛ هنگام ایجاد یک بار به مدیر سایت نمایش داده میشود |
| `client_type` | VARCHAR(20) | خیر | confidential | — |
| `pkce_required` | TINYINT(1) | خیر | 0 | — |
| `name` | VARCHAR(128) | خیر | — | — |
| `icon` | VARCHAR(255) | بله | NULL | — |
| `description` | TEXT | بله | — | — |
| `homepage_url` | VARCHAR(512) | بله | NULL | — |
| `logo_url` | VARCHAR(512) | بله | NULL | — |
| `redirect_uris` | TEXT | خیر | — | فهرست سفید نشانیهای بازگشت؛ چند نشانی با خط جدید از هم جدا میشوند و باید بایتبهبایت یکسان باشند |
| `scopes` | VARCHAR(512) | خیر | openid profile email | — |
| `owner_id` | INT | بله | NULL | — |
| `developer_id` | INT | بله | NULL | توسعهدهنده متعلق (`developers.id`) |
| `created_by_bot_key` | CHAR(26) | بله | NULL | توسط کدام BotKey ایجاد شده است (در `bot_keys.key_uid` ذخیره میشود)؛ «محتوای ایجادشده توسط این BotKey» بر اساس آن نسبت داده میشود |
| `status` | TINYINT(1) | خیر | 1 | نشان وضعیت |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |
| `updated_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان آخرین تغییر |

فهرستها: کلید اصلی `PRIMARY` (id)؛ یکتا `client_id` (client_id)؛ عادی `idx_client_id` (client_id)؛ عادی `owner_id` (owner_id)؛ عادی `idx_developer_id` (developer_id)

### oauth_authorization_codes

کدهای مجوزدهی یکبارمصرف. به مدت ۱۰ دقیقه معتبرند؛ هنگام تبدیل به token بلافاصله باطل میشوند و هر کد فقط یک بار قابل تبدیل است.

| فیلد | نوع | قابل NULL بودن | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `code` | VARCHAR(128) | خیر | — | — |
| `client_id` | VARCHAR(64) | خیر | — | برنامه متعلق (`oauth_clients.client_id`) |
| `user_id` | INT | خیر | — | حساب متعلق (`users.id`) |
| `redirect_uri` | VARCHAR(512) | خیر | — | — |
| `scopes` | VARCHAR(512) | خیر | — | — |
| `code_challenge` | VARCHAR(256) | بله | NULL | — |
| `code_challenge_method` | VARCHAR(10) | بله | NULL | — |
| `nonce` | VARCHAR(255) | بله | NULL | — |
| `expires_at` | DATETIME | خیر | — | زمان |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |

فهرستها: کلید اصلی `PRIMARY` (id)؛ یکتا `code` (code)؛ عادی `idx_code` (code)؛ عادی `idx_expires` (expires_at)؛ عادی `client_id` (client_id)؛ عادی `user_id` (user_id)

### oauth_access_tokens

نشانههای دسترسی صادرشده. جدول فقط هش را نگه میدارد؛ متن صریح فقط همان یک بار هنگام صدور به برنامه بازگردانده میشود.

| فیلد | نوع | قابل NULL بودن | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `token_hash` | VARCHAR(128) | خیر | — | — |
| `client_id` | VARCHAR(64) | خیر | — | برنامه متعلق (`oauth_clients.client_id`) |
| `user_id` | INT | خیر | — | حساب متعلق (`users.id`) |
| `scopes` | VARCHAR(512) | خیر | — | — |
| `expires_at` | DATETIME | خیر | — | زمان |
| `revoked` | TINYINT(1) | خیر | 0 | — |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |

فهرستها: کلید اصلی `PRIMARY` (id)؛ یکتا `token_hash` (token_hash)؛ عادی `idx_token_hash` (token_hash)؛ عادی `idx_expires` (expires_at)؛ عادی `client_id` (client_id)؛ عادی `user_id` (user_id)

### oauth_refresh_tokens

نشانههای تازهسازی. همچنین فقط بهصورت هش ذخیره میشوند؛ پس از هر تازهسازی، نشانه قدیمی فوراً باطل و نشانه جدید صادر میشود.

| فیلد | نوع | قابل NULL بودن | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `token_hash` | VARCHAR(128) | خیر | — | — |
| `access_token_id` | INT | خیر | — | — |
| `client_id` | VARCHAR(64) | خیر | — | برنامه متعلق (`oauth_clients.client_id`) |
| `user_id` | INT | خیر | — | حساب متعلق (`users.id`) |
| `scopes` | VARCHAR(512) | خیر | — | — |
| `expires_at` | DATETIME | خیر | — | زمان |
| `revoked` | TINYINT(1) | خیر | 0 | — |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |

فهرستها: کلید اصلی `PRIMARY` (id)؛ یکتا `token_hash` (token_hash)؛ عادی `idx_token_hash` (token_hash)؛ عادی `access_token_id` (access_token_id)؛ عادی `client_id` (client_id)؛ عادی `user_id` (user_id)

### developers

پرونده توسعهدهنده برنامه. در پلتفرم باز، یک توسعهدهنده میتواند چند برنامه داشته باشد؛ برنامه از طریق `developer_id` به او اشاره میکند.

| فیلد | نوع | قابل NULL بودن | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `user_id` | INT | خیر | — | حساب متعلق (`users.id`) |
| `name` | VARCHAR(128) | خیر | — | — |
| `icon` | VARCHAR(255) | بله | NULL | — |
| `api_token_hash` | VARCHAR(128) | بله | NULL | — |
| `status` | TINYINT(1) | خیر | 1 | نشان وضعیت |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |
| `updated_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان آخرین تغییر |

فهرستها: کلید اصلی `PRIMARY` (id)؛ یکتا `uk_user` (user_id)

### user_authorizations

سوابق مجوزدهی کاربران به برنامهها. برای تشخیص اینکه اگر قبلاً مجوز داده شده دیگر نیازی به تأیید مجدد نیست، و برای اینکه کاربر بتواند از صفحه تنظیمات مجوز را لغو کند.

| فیلد | نوع | قابل NULL بودن | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `user_id` | INT | خیر | — | حساب متعلق (`users.id`) |
| `client_id` | VARCHAR(64) | خیر | — | برنامه متعلق (`oauth_clients.client_id`) |
| `scopes` | VARCHAR(512) | خیر | — | — |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |
| `updated_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان آخرین تغییر |

فهرستها: کلید اصلی `PRIMARY` (id)؛ یکتا `uk_user_client` (user_id, client_id)؛ عادی `client_id` (client_id)

### user_app_subjects

نگاشت مقدار `sub` در سطح برنامه. مقدار `sub` در OIDC برای هر برنامه جداگانه تولید میشود؛ یک شخص در برنامههای مختلف مقادیر متفاوتی دریافت میکند.

| فیلد | نوع | قابل NULL بودن | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `user_id` | INT | خیر | — | حساب متعلق (`users.id`) |
| `client_id` | VARCHAR(64) | خیر | — | برنامه متعلق (`oauth_clients.client_id`) |
| `subject_id` | VARCHAR(64) | خیر | — | شماره کاربری که این برنامه میبیند؛ در کل جهان یکتا است و با تغییر نام حساب تغییر نمیکند |
| `created_at` | TIMESTAMP | بله | CURRENT_TIMESTAMP | زمان ایجاد |

فهرستها: کلید اصلی `PRIMARY` (id)؛ یکتا `uq_user_client` (user_id, client_id)؛ یکتا `uq_subject` (subject_id)؛ عادی `client_id` (client_id)
