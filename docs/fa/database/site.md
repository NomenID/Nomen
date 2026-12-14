# جدولهای پایگاه داده: سایتها و محتوا

> این صفحه توسط `code-scripts/docgen.php` تولید میشود؛ پس از تغییر کد دوباره تولید کنید؛ ویرایشهای دستی بازنویسی خواهند شد.
>
> منبع: `database/schema.sql` و `docs-internal/docmeta/tables.json`

## سایتها و محتوا

### site_settings

تنظیمات سایت که از صفحه «تنظیمات» در پنل مدیریت قابل تغییر است. به صورت جفت کلید-مقدار ذخیره میشوند و مقادیر پیشفرض همنام در `config/` را بازنویسی میکنند.

| فیلد | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `k` | VARCHAR(64) | خیر | — | — |
| `v` | TEXT | خیر | — | — |

فهرستها: کلید اصلی `PRIMARY` (k)

### app_meta

فرادادههای سایت. نسخه نصبشده و وضعیت ارتقا را ثبت میکند؛ `php bin/nomen upgrade` با استفاده از آن تعیین میکند که آیا مهاجرتی باید اجرا شود.

| فیلد | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `k` | VARCHAR(64) | خیر | — | — |
| `v` | TEXT | خیر | — | — |

فهرستها: کلید اصلی `PRIMARY` (k)

### activity_logs

گزارش فعالیت. ورود، تغییر رمز عبور و عملیات مدیریتی همگی اینجا ثبت میشوند؛ در پنل مدیریت بر اساس UNID نمایش داده میشود و افزونهها از طریق `ActivityLog::record` مینویسند.

| فیلد | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | BIGINT | خیر | — | کلید اصلی خودافزاینده |
| `unid` | CHAR(26) | خیر | — | شناسه عمومی (ULID با ۲۶ نویسه؛ فقط همین در رابط کاربری نمایش داده میشود) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | خیر | user | — |
| `actor_id` | INT | بله | NULL | — |
| `actor_username` | VARCHAR(64) | بله | NULL | — |
| `action` | VARCHAR(64) | خیر | — | — |
| `category` | VARCHAR(32) | خیر | — | — |
| `level` | VARCHAR(16) | خیر | blue | — |
| `target_type` | VARCHAR(32) | بله | NULL | — |
| `target_id` | VARCHAR(64) | بله | NULL | — |
| `target_name` | VARCHAR(255) | بله | NULL | — |
| `summary` | VARCHAR(255) | بله | NULL | — |
| `changes` | MEDIUMTEXT | بله | — | — |
| `ip_address` | VARCHAR(45) | بله | NULL | آدرس IP کلاینت |
| `user_agent` | VARCHAR(500) | بله | NULL | UA کلاینت |
| `device_name` | VARCHAR(100) | بله | NULL | — |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |

فهرستها: فهرست یکتا `uk_unid` (unid)؛ کلید اصلی `PRIMARY` (id)؛ فهرست عادی `idx_actor` (actor_type, actor_id, created_at)؛ فهرست عادی `idx_action` (action, created_at)؛ فهرست عادی `idx_category` (category, created_at)؛ فهرست عادی `idx_level` (level, created_at)؛ فهرست عادی `idx_created` (created_at)

### notifications

اعلانهای داخل سایت. `notification.created` فقط پس از درج رکورد فعال میشود؛ ارسال ایمیل به کلیدهای دستهبندی کاربر بستگی دارد.

| فیلد | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | BIGINT | خیر | — | کلید اصلی خودافزاینده |
| `user_id` | INT | خیر | — | حساب مالک (`users.id`) |
| `category` | VARCHAR(20) | خیر | — | — |
| `title` | VARCHAR(190) | خیر | — | — |
| `body` | TEXT | خیر | — | — |
| `link` | VARCHAR(500) | بله | NULL | — |
| `link_text` | VARCHAR(50) | بله | NULL | — |
| `dedupe_key` | VARCHAR(64) | بله | NULL | — |
| `email_sent_at` | DATETIME | بله | NULL | زمان |
| `read_at` | DATETIME | بله | NULL | زمان |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |

فهرستها: کلید اصلی `PRIMARY` (id)؛ فهرست یکتا `uk_user_dedupe` (user_id, dedupe_key)؛ فهرست عادی `idx_user_read` (user_id, read_at)

### user_notification_settings

کلیدهای دستهبندی اعلانها. نبود رکورد یعنی همهچیز طبق پیشفرض است؛ فقط دستههایی که کاربر تغییر داده به صورت سطر ذخیره میشوند.

| فیلد | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `user_id` | INT | خیر | — | حساب مالک (`users.id`) |
| `notify_system_important` | TINYINT | خیر | 1 | — |
| `notify_system_general` | TINYINT | خیر | 0 | — |
| `notify_system_interact` | TINYINT | خیر | 0 | — |
| `updated_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان آخرین تغییر |

فهرستها: کلید اصلی `PRIMARY` (user_id)

### cache_items

جدولی که درایور کش پایگاه داده استفاده میکند. وقتی Redis پیکربندی نشده باشد، کش اینجا ذخیره میشود و زمان انقضا و مقدار سریالسازیشده بر اساس کلید نگهداری میشود.

| فیلد | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `k` | VARCHAR(191) | خیر | — | — |
| `v` | MEDIUMTEXT | خیر | — | — |
| `expires_at` | INT | خیر | — | زمان |

فهرستها: کلید اصلی `PRIMARY` (k)؛ فهرست عادی `idx_expires_at` (expires_at)

### scheduled_tasks

وضعیت اجرای کارهای زمانبندیشده. برای هر کار یک سطر؛ فاصله، زمان اجرای بعدی، قفل اشغالشده و آخرین نتیجه را ثبت میکند؛ ستونهای زمان همگی timestamp یونیکس هستند.

| فیلد | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `name` | VARCHAR(64) | خیر | — | شناسه کار؛ هسته از `core.tick` استفاده میکند و افزونهها از `slug.name` |
| `interval_seconds` | INT | خیر | 300 | فاصله زمانی اعلامشده توسط کار، فقط برای نمایش در پنل مدیریت؛ سررسید واقعی از `next_run_at` مشخص میشود |
| `next_run_at` | BIGINT | خیر | 0 | زمان سررسید بعدی؛ ۰ یعنی در ضربان بعدی اجرا میشود |
| `running_until` | BIGINT | خیر | 0 | زمان انقضای قفل اشغالشده؛ ۰ یعنی آزاد |
| `last_run_at` | BIGINT | خیر | 0 | زمان شروع آخرین اجرا |
| `last_finished_at` | BIGINT | خیر | 0 | زمان پایان آخرین اجرا |
| `last_status` | VARCHAR(16) | خیر | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | خیر | '' | پیام خطای آخرین شکست؛ در صورت موفقیت پاک میشود |
| `failures` | INT | خیر | 0 | تعداد شکستهای متوالی؛ با یک موفقیت صفر میشود |

فهرستها: کلید اصلی `PRIMARY` (name)

### scheduled_queue

صف کارهای یکباره. `Schedule::soon()` شناسه کار، payload و زمان سررسید را اینجا مینویسد؛ در ضربان بعدی اجرا میشوند؛ callbackها در `schedule.handlers` ثبت میشوند و closure ذخیره نمیشود.

| فیلد | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | BIGINT | خیر | — | کلید اصلی خودافزاینده |
| `task` | VARCHAR(64) | خیر | — | شناسه کار صف، که با callback ثبتشده در `schedule.handlers` متناظر است |
| `payload` | MEDIUMTEXT | خیر | — | رشته JSON، دادههایی که callback دریافت میکند |
| `due_at` | BIGINT | خیر | 0 | زمان سررسید، timestamp یونیکس |
| `created_at` | BIGINT | خیر | 0 | زمان ورود به صف |
| `claimed_until` | BIGINT | خیر | 0 | زمان انقضای قفل اشغالشده برای اجرا؛ ۰ یعنی آزاد |
| `status` | VARCHAR(16) | خیر | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | خیر | '' | پیام خطای آخرین شکست |
| `finished_at` | BIGINT | خیر | 0 | زمان پایان؛ ۰ یعنی هنوز تمام نشده |

فهرستها: کلید اصلی `PRIMARY` (id)؛ فهرست عادی `idx_scheduled_queue_due` (status, due_at)؛ فهرست عادی `idx_scheduled_queue_task` (task)

### scheduled_runs

آنچه زمانبند اخیراً اجرا کرده است. کارهای عادی و کارهای صف هر کدام یک سطر ثبت میشوند؛ `Schedule::recentRuns()` و `Schedule::running()` این جدول را میخوانند و رکوردهای قدیمیتر از ۷ روز توسط ضربان پاکسازی میشوند.

| فیلد | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | BIGINT | خیر | — | کلید اصلی خودافزاینده |
| `task` | VARCHAR(64) | خیر | — | شناسه کار |
| `kind` | VARCHAR(16) | خیر | task | `task` (کار عادی) / `queue` (کار یکباره صف) |
| `started_at` | BIGINT | خیر | 0 | زمان شروع |
| `finished_at` | BIGINT | خیر | 0 | زمان پایان؛ ۰ یعنی هنوز در حال اجرا است |
| `status` | VARCHAR(16) | خیر | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | خیر | '' | پیام شکست به همراه مدتزمان؛ در صورت موفقیت فقط مدتزمان |

فهرستها: کلید اصلی `PRIMARY` (id)؛ فهرست عادی `idx_scheduled_runs_started` (started_at)؛ فهرست عادی `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

رکوردهای اجرای مهاجرتهای افزونه. `php bin/nomen plugins migrate` بر اساس جدول و نام فایل تشخیص میدهد کدامها قبلاً اجرا شدهاند.

| فیلد | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | خیر | — | — |
| `filename` | VARCHAR(191) | خیر | — | — |
| `applied_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان |

فهرستها: کلید اصلی `PRIMARY` (plugin, filename)
