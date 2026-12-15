# جدول‌های پایگاه داده: حساب‌ها و هویت

> این صفحه توسط `code-scripts/docgen.php` تولید می‌شود؛ پس از تغییر کد دوباره تولید کنید — ویرایش‌های دستی بازنویسی می‌شوند.
>
> منبع: `database/schema.sql` و `docs-internal/docmeta/tables.json`

## حساب‌ها و هویت

### users

جدول اصلی حساب‌ها. برای هر حساب یک ردیف؛ هش رمز عبور، وضعیت، نقش و کلید TOTP همگی اینجا هستند.

| ستون | نوع | قابل تهی بودن | پیش‌فرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `unid` | CHAR(26) | خیر | — | شناسه عمومی (ULID با ۲۶ کاراکتر؛ فقط همین در رابط کاربری نمایش داده می‌شود) |
| `oauth_id` | VARCHAR(100) | بله | NULL | شناسه خارجی باقی‌مانده از ورود به سیستم طرف سوم قدیمی؛ یکپارچه‌سازی‌های بعدی از `user_identities` عبور می‌کنند |
| `username` | VARCHAR(32) | خیر | — | نام ورود، یکتا؛ رابط کاربری ترجیح می‌دهد `display_name` را نشان دهد |
| `email` | VARCHAR(255) | بله | NULL | ایمیل اصلی (ستون قدیمی؛ داده‌های واقعی چند ایمیل در `user_emails` است) |
| `country` | CHAR(2) | بله | NULL | کد کشور / منطقه؛ فقط وقتی جمع‌آوری می‌شود که ویژگی اختیاری `country` فعال باشد |
| `birth_date` | DATE | بله | NULL | تاریخ تولد؛ در تعیین سن رضایت مشارکت دارد |
| `gender` | VARCHAR(30) | بله | NULL | جنسیت؛ مقادیر مجاز در `config/genders.php` تعریف شده‌اند |
| `locale` | VARCHAR(16) | بله | NULL | ترجیح زبان حساب؛ اولویت بالاتر از زبان مرورگر دارد |
| `skin` | VARCHAR(32) | بله | NULL | پوست انتخاب‌شده توسط حساب؛ دستگاه‌های واردنشده از پوست پیش‌فرض سایت استفاده می‌کنند |
| `timezone` | VARCHAR(64) | بله | NULL | منطقه زمانی شخصی (نام IANA)؛ اگر خالی باشد از منطقه زمانی سایت در `config/time.php` پیروی می‌کند |
| `dashboard_order` | TEXT | بله | — | — |
| `admin_columns` | TEXT | بله | — | ترجیح ستون‌ها برای فهرست کاربران در پنل مدیریت (آرایه JSON)؛ فقط در ناحیه مدیریت خوانده می‌شود و روی فرانت‌اند اثری ندارد |
| `password_hash` | VARCHAR(255) | خیر | '' | هش رمز عبور (با pepper از `config/app.php` ترکیب شده) |
| `display_name` | VARCHAR(64) | بله | NULL | نام نمایشی؛ اگر خالی باشد رابط کاربری به نام کاربری برمی‌گردد |
| `avatar` | VARCHAR(512) | بله | NULL | آدرس آواتار؛ آواتارهای بارگذاری‌شده در `public/assets/avatars/` ذخیره می‌شوند |
| `bio` | TEXT | بله | — | بیوگرافی شخصی |
| `email_verified` | TINYINT(1) | خیر | 0 | آیا ایمیل اصلی تأیید شده است؛ حساب‌های تأییدنشده در `/activate` متوقف می‌شوند |
| `email_send_disabled` | TINYINT(1) | خیر | 0 | — |
| `email_verify_token` | VARCHAR(64) | بله | NULL | توکن فعال‌سازی ثبت‌نام (یک‌بارمصرف) |
| `email_verify_token_expires_at` | DATETIME | بله | NULL | زمان انقضای توکن فعال‌سازی |
| `email_verify_last_sent_at` | DATETIME | بله | NULL | آخرین زمان ارسال مجدد ایمیل فعال‌سازی؛ برای محدودسازی نرخ استفاده می‌شود |
| `pending_email` | VARCHAR(255) | بله | NULL | آدرس جدیدی که هنگام تغییر ایمیل موقتاً نگه داشته می‌شود؛ فقط پس از تأیید در `user_emails` نوشته می‌شود |
| `pending_email_token` | VARCHAR(64) | بله | NULL | توکن تأیید تغییر ایمیل |
| `pending_email_token_expires_at` | DATETIME | بله | NULL | زمان انقضای توکن تغییر ایمیل |
| `status` | TINYINT(1) | خیر | 1 | ۱ فعال، ۰ غیرفعال؛ حساب‌های غیرفعال هنگام ورود همیشه رد می‌شوند |
| `role` | ENUM('USER','ADMIN') | خیر | user | `user` یا `admin` |
| `created_by` | INT | بله | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | خیر | new_device | سیاست تأیید دومرحله‌ای: `every_login` در هر ورود لازم است، `new_device` فقط در دستگاه‌های جدید |
| `two_factor_disabled` | TINYINT(1) | خیر | 0 | — |
| `last_login_at` | DATETIME | بله | NULL | زمان آخرین ورود؛ فقط در ورود موفق نوشته می‌شود |
| `last_login_ip` | VARCHAR(45) | بله | NULL | آخرین IP ورود |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |
| `updated_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان آخرین تغییر |
| `password_reset_code` | VARCHAR(6) | بله | NULL | — |
| `password_reset_code_expires_at` | DATETIME | بله | NULL | زمان |

فهرست‌ها: یکتا `uk_unid` (unid)؛ کلید اصلی `PRIMARY` (id)؛ یکتا `username` (username)؛ یکتا `email` (email)؛ یکتا `uk_oauth_id` (oauth_id)؛ معمولی `idx_email` (email)؛ معمولی `idx_username` (username)؛ معمولی `idx_email_verify_token` (email_verify_token)؛ معمولی `idx_pending_email_token` (pending_email_token)؛ معمولی `idx_created_by` (created_by)

### user_activity

آخرین زمان فعالیت و IP. توسط درخواست‌های واردشده با فاصله محدودسازی در `config/activity.php` نوشته می‌شود؛ فهرست آنلاین پنل مدیریت هم این جدول را می‌خواند و `users.updated_at` را تغییر نمی‌دهد.

| ستون | نوع | قابل تهی بودن | پیش‌فرض | توضیح |
|---|---|---|---|---|
| `user_id` | INT | خیر | — | حساب متعلق به (`users.id`) |
| `last_active_at` | DATETIME | خیر | — | زمان |
| `last_active_ip` | VARCHAR(45) | بله | NULL | IP در آخرین فعالیت؛ فقط در صفحه جزئیات مدیریت نمایش داده می‌شود |

فهرست‌ها: کلید اصلی `PRIMARY` (user_id)؛ معمولی `idx_last_active` (last_active_at)

### user_emails

ایمیل‌های یک حساب. یک حساب می‌تواند چند ایمیل داشته باشد که یکی اصلی است؛ ورود، اعلان‌ها و بازیابی همگی وضعیت تأیید را از اینجا می‌بینند.

| ستون | نوع | قابل تهی بودن | پیش‌فرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `user_id` | INT | خیر | — | حساب متعلق به (`users.id`) |
| `email` | VARCHAR(255) | خیر | — | — |
| `is_primary` | TINYINT(1) | خیر | 0 | — |
| `verified` | TINYINT(1) | خیر | 0 | — |
| `verify_token` | VARCHAR(64) | بله | NULL | — |
| `verify_token_expires_at` | DATETIME | بله | NULL | زمان |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |
| `verified_at` | DATETIME | بله | NULL | زمان |
| `secondary_email` | VARCHAR(255) | بله | — | — |

فهرست‌ها: کلید اصلی `PRIMARY` (id)؛ یکتا `uniq_user_email` (user_id, email)؛ یکتا `uniq_secondary_email` (secondary_email)؛ معمولی `idx_email` (email)

### pending_registrations

ثبت‌نام‌های در انتظار فعال‌سازی. پس از پر کردن فرم ثبت‌نام و قبل از کلیک روی پیوند فعال‌سازی اینجا نگه داشته می‌شوند؛ پس از فعال‌سازی یا انقضا پاک می‌شوند.

| ستون | نوع | قابل تهی بودن | پیش‌فرض | توضیح |
|---|---|---|---|---|
| `id` | BIGINT | خیر | — | کلید اصلی خودافزاینده |
| `email` | VARCHAR(255) | خیر | — | — |
| `username` | VARCHAR(32) | خیر | — | — |
| `password_hash` | VARCHAR(255) | خیر | — | هش رمز عبور (با pepper از `config/app.php` ترکیب شده) |
| `country` | CHAR(2) | بله | NULL | — |
| `birth_date` | DATE | بله | NULL | — |
| `gender` | VARCHAR(30) | بله | NULL | — |
| `is_under_16` | TINYINT(1) | خیر | 0 | — |
| `code_hash` | CHAR(128) | خیر | — | — |
| `attempts` | TINYINT | خیر | 0 | — |
| `last_sent_at` | DATETIME | بله | NULL | زمان |
| `expires_at` | DATETIME | خیر | — | زمان |
| `ip_address` | VARCHAR(45) | بله | NULL | آدرس IP کلاینت |
| `user_agent` | VARCHAR(500) | بله | NULL | User agent کلاینت |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |
| `updated_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان آخرین تغییر |

فهرست‌ها: کلید اصلی `PRIMARY` (id)؛ یکتا `uk_email` (email)؛ معمولی `idx_expires` (expires_at)

### user_devices

دستگاه‌هایی که وارد شده‌اند. با `device_id` از هم متمایز می‌شوند، IP و UA ثبت می‌شود؛ نبودن مقدار خالی در `trusted_at` یعنی مدیر سایت یا کاربر به این دستگاه اعتماد کرده است.

| ستون | نوع | قابل تهی بودن | پیش‌فرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `user_id` | INT | خیر | — | حساب متعلق به (`users.id`) |
| `device_id` | VARCHAR(64) | خیر | — | — |
| `device_name` | VARCHAR(200) | خیر | '' | — |
| `ip_address` | VARCHAR(45) | خیر | '' | آدرس IP کلاینت |
| `user_agent` | TEXT | بله | — | User agent کلاینت |
| `first_seen_at` | TIMESTAMP | بله | CURRENT_TIMESTAMP | زمان |
| `last_seen_at` | TIMESTAMP | بله | NULL | زمان |
| `trusted_at` | TIMESTAMP | بله | NULL | زمان |

فهرست‌ها: کلید اصلی `PRIMARY` (id)؛ یکتا `uk_device` (user_id, device_id)

### user_biometrics

اعتبارنامه‌های WebAuthn / بیومتریک. کلید عمومی اینجا ذخیره می‌شود، کلید خصوصی روی دستگاه کاربر می‌ماند و ورود یک بار تأیید امضا انجام می‌دهد.

| ستون | نوع | قابل تهی بودن | پیش‌فرض | توضیح |
|---|---|---|---|---|
| `id` | BIGINT | خیر | — | کلید اصلی خودافزاینده |
| `user_id` | INT | خیر | — | حساب متعلق به (`users.id`) |
| `credential_id` | TEXT | خیر | — | — |
| `public_key` | TEXT | خیر | — | — |
| `sign_count` | INT | بله | 0 | — |
| `transports` | TEXT | بله | — | — |
| `device_type` | VARCHAR(50) | بله | NULL | — |
| `revoked` | TINYINT | بله | 0 | — |
| `created_at` | DATETIME | بله | CURRENT_TIMESTAMP | زمان ایجاد |

فهرست‌ها: کلید اصلی `PRIMARY` (id)؛ معمولی `idx_user_id` (user_id)

### user_totp_secrets

کلیدها و وضعیت فعال بودن تأیید دومرحله‌ای (TOTP). کلیدها در جدول جداگانه‌ای هستند؛ حذف یک ردیف یعنی خاموش کردن تأیید دومرحله‌ای آن حساب.

| ستون | نوع | قابل تهی بودن | پیش‌فرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `user_id` | INT | خیر | — | حساب متعلق به (`users.id`) |
| `secret` | VARCHAR(64) | خیر | — | — |
| `verified` | TINYINT(1) | خیر | 0 | — |
| `created_at` | TIMESTAMP | بله | CURRENT_TIMESTAMP | زمان ایجاد |
| `updated_at` | TIMESTAMP | بله | CURRENT_TIMESTAMP | زمان آخرین تغییر |

فهرست‌ها: کلید اصلی `PRIMARY` (id)؛ یکتا `uk_user` (user_id)

### user_recovery_codes

کدهای بازیابی پشتیبان. هر کد فقط یک بار استفاده می‌شود؛ پس از استفاده زمان ثبت می‌شود و وقتی همه تمام شدند باید کدهای جدید تولید شوند.

| ستون | نوع | قابل تهی بودن | پیش‌فرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `user_id` | INT | خیر | — | حساب متعلق به (`users.id`) |
| `code_hash` | VARCHAR(255) | خیر | — | — |
| `batch_id` | VARCHAR(32) | خیر | — | — |
| `used_at` | TIMESTAMP | بله | NULL | زمان |
| `created_at` | TIMESTAMP | بله | CURRENT_TIMESTAMP | زمان ایجاد |

فهرست‌ها: کلید اصلی `PRIMARY` (id)؛ معمولی `idx_user` (user_id)؛ معمولی `idx_user_used` (user_id, used_at)؛ معمولی `idx_batch` (batch_id)

### user_temp_keys

کلیدهای موقت. اعتبارنامه‌های یک‌بارمصرف برای موقعیت‌هایی که تایپ رمز عبور دشوار است صادر می‌شوند؛ با انقضا از کار می‌افتند.

| ستون | نوع | قابل تهی بودن | پیش‌فرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `user_id` | INT | خیر | — | حساب متعلق به (`users.id`) |
| `key_hash` | VARCHAR(255) | خیر | — | — |
| `label` | VARCHAR(50) | بله | NULL | — |
| `expires_at` | DATETIME | خیر | — | زمان |
| `last_used_at` | DATETIME | بله | NULL | زمان |
| `created_at` | DATETIME | بله | CURRENT_TIMESTAMP | زمان ایجاد |

فهرست‌ها: کلید اصلی `PRIMARY` (id)؛ معمولی `idx_user_temp_keys_user` (user_id)؛ معمولی `idx_user_temp_keys_expires` (expires_at)

### user_groups

عضویت کاربران در گروه‌های مجوز. یک کاربر می‌تواند هم‌زمان در چند گروه باشد و توانایی‌ها اجتماع می‌گیرند؛ گروه‌های ضمنی (`*` / `user`) اینجا نوشته نمی‌شوند.

| ستون | نوع | قابل تهی بودن | پیش‌فرض | توضیح |
|---|---|---|---|---|
| `user_id` | INT | خیر | — | شناسه حساب، مطابق `users.id` |
| `grp` | VARCHAR(64) | خیر | — | نام گروه. گروه‌ها و اعطای پیش‌فرض آن‌ها در `config/permissions.php` تعریف شده‌اند |
| `granted_by` | INT | خیر | 0 | شناسه حسابی که اعطا را انجام داده؛ ۰ یعنی نصاب یا خط فرمان نوشته است |
| `granted_at` | TIMESTAMP | خیر | CURRENT_TIMESTAMP | زمان اعطا |

فهرست‌ها: کلید اصلی `PRIMARY` (user_id, grp)؛ معمولی `idx_user_groups_grp` (grp)

### group_rules

قوانین بازنویسی که از صفحه «مجوزها» در پنل مدیریت نوشته می‌شوند؛ بر مقادیر پیش‌فرض `config/permissions.php` اولویت دارند و حذف یک ردیف به پیکربندی برمی‌گردد.

> `allowed` = 0 رد صریح است و بر اجازه هر گروه دیگری غلبه می‌کند.

| ستون | نوع | قابل تهی بودن | پیش‌فرض | توضیح |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | خیر | — | نام گروه |
| `ability` | VARCHAR(128) | خیر | — | نام توانایی، مانند `users.manage`؛ از کاراکترهای عام `*` و `users.*` هم پشتیبانی می‌کند |
| `allowed` | TINYINT | خیر | 1 | ۱ اجازه، ۰ رد |
| `updated_at` | TIMESTAMP | خیر | CURRENT_TIMESTAMP | زمان آخرین تغییر |

فهرست‌ها: کلید اصلی `PRIMARY` (grp, ability)

### permission_groups

گروه‌های مجوز سفارشی ساخته‌شده در صفحهٔ «مجوزها»ی پنل مدیریت؛ گروه‌های داخلی همچنان در `config/permissions.php` تعریف می‌شوند.

> عضویت در `user_groups` و قواعد توانایی در `group_rules` است؛ فقط گروه‌های خالی حذف می‌شوند.

| ستون | نوع | قابل تهی بودن | پیش‌فرض | توضیح |
|---|---|---|---|---|
| `name` | VARCHAR(64) | خیر | — | نام گروه، یکتا؛ حروف لاتین کوچک، ارقام و خط تیره |
| `label` | VARCHAR(191) | خیر | — | نام گروهی که در پنل مدیریت نمایش داده می‌شود |
| `created_by` | INT | خیر | 0 | شناسهٔ حساب سازنده |
| `created_at` | TIMESTAMP | خیر | CURRENT_TIMESTAMP | زمان ایجاد |

فهرست‌ها: کلید اصلی `PRIMARY` (name)
