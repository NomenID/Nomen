# جدول دادهها: کلیدهای Bot

> این صفحه توسط `code-scripts/docgen.php` تولید میشود؛ پس از تغییر کد دوباره تولید کنید؛ تغییرات دستی بازنویسی خواهند شد.
>
> منبع: `database/schema.sql` و `docs-internal/docmeta/tables.json`

## کلیدهای Bot

### bot_keys

جدول اصلی BotKey. فقط هش SHA-256 کلید اصلی را ذخیره میکند؛ پلتفرم، scopeها، فهرست سفید منابع و زمان انقضا همگی اینجا هستند. یک کلید میتواند همزمان چند پلتفرم را پوشش دهد.

| ستون | نوع | خالیپذیر | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خود-افزاینده |
| `key_uid` | CHAR(26) | خیر | — | شناسه عمومی (ULID ۲۶ رقمی)، در آدرسها و گزارشها استفاده میشود؛ هش را افشا نمیکند |
| `token_hash` | VARCHAR(128) | خیر | — | هش SHA-256 کلید اصلی؛ متن ساده فقط یک بار هنگام ایجاد بازگردانده میشود |
| `token_prefix` | VARCHAR(16) | خیر | — | پیشوند کلید، برای تشخیص اینکه کدام کلید است در صفحهها استفاده میشود؛ در اعتبارسنجی شرکت نمیکند |
| `user_id` | INT | خیر | — | حساب مالک (`users.id`) |
| `name` | VARCHAR(80) | خیر | — | — |
| `audience` | VARCHAR(32) | خیر | — | پلتفرم اصلی (اولین مورد وقتی چند پلتفرم است)؛ فهرست کامل را در کلیدهای scopeها ببینید |
| `scopes` | TEXT | خیر | — | نگاشت JSON از پلتفرم به فهرست scope، مثلاً `{"local":["site.apps.read","own"]}`؛ دادههای قدیمی آرایهای از scopeها هستند که هنگام خواندن بر اساس audience تبدیل میشوند |
| `resources` | TEXT | بله | NULL | فهرست سفید منابع گروهبندیشده بر اساس پلتفرم (JSON، مثلاً `{"space":{"sites":["my-site"]}}`)؛ دادههای قدیمی `{"sites":[...]}` هستند |
| `full_access` | TINYINT(1) | خیر | 0 | — |
| `created_by_client_id` | VARCHAR(64) | بله | NULL | کدام برنامه OAuth آن را صادر کرده؛ اگر خالی نباشد، این کلید فقط میتواند روی همان پلتفرم بماند |
| `expires_at` | DATETIME | خیر | — | زمان |
| `last_used_at` | DATETIME | بله | NULL | زمان |
| `last_ip` | VARCHAR(45) | بله | NULL | — |
| `revoked_at` | DATETIME | بله | NULL | زمان |
| `revoked_reason` | VARCHAR(16) | بله | NULL | `manual` = لغو دستی، `expired` = لغو خودکار هنگام انقضا |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |
| `updated_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان آخرین تغییر |

فهرستها: کلید اصلی `PRIMARY` (id)؛ یکتا `uk_bot_keys_uid` (key_uid)؛ یکتا `uk_bot_keys_hash` (token_hash)؛ عادی `idx_bot_keys_user` (user_id)؛ عادی `idx_bot_keys_expires` (expires_at)

### bot_approvals

رویدادهای تأیید BotKey این سایت. payload و هش هنگام ایجاد ثابت میشوند؛ پس از تأیید، دقیقاً همین نسخه اجرا میشود.

| ستون | نوع | خالیپذیر | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خود-افزاینده |
| `approval_uid` | CHAR(26) | خیر | — | — |
| `key_id` | INT | خیر | — | — |
| `key_uid` | CHAR(26) | خیر | — | — |
| `user_id` | INT | خیر | — | حساب مالک (`users.id`) |
| `audience` | VARCHAR(32) | خیر | — | — |
| `scope` | VARCHAR(96) | خیر | — | — |
| `action` | VARCHAR(64) | خیر | — | — |
| `summary` | TEXT | خیر | — | — |
| `payload` | TEXT | خیر | — | — |
| `payload_hash` | CHAR(64) | خیر | — | هش SHA-256 کنش بههمراه محتوای ورودی؛ هم تأیید و هم اجرا به آن استناد میکنند |
| `status` | VARCHAR(16) | خیر | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | بله | NULL | — |
| `user_agent` | VARCHAR(255) | بله | NULL | UA کلاینت |
| `expires_at` | DATETIME | خیر | — | زمان |
| `decided_at` | DATETIME | بله | NULL | زمان |
| `decided_ip` | VARCHAR(45) | بله | NULL | — |
| `executed_at` | DATETIME | بله | NULL | زمان |
| `result` | MEDIUMTEXT | بله | NULL | — |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |

فهرستها: کلید اصلی `PRIMARY` (id)؛ یکتا `uk_bot_approvals_uid` (approval_uid)؛ عادی `idx_bot_approvals_key` (key_id)؛ عادی `idx_bot_approvals_user_status` (user_id, status)؛ عادی `idx_bot_approvals_hash` (payload_hash)؛ عادی `idx_bot_approvals_expires` (expires_at)

### bot_events

گزارش رویداد سبک BotKey. فراخوانی کلیدها، تأییدها، نتایج اجرا و IP مبدأ را ثبت میکند؛ کلید اصلی هرگز در پایگاهداده ذخیره نمیشود.

| ستون | نوع | خالیپذیر | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | BIGINT | خیر | — | کلید اصلی خود-افزاینده |
| `key_id` | INT | بله | NULL | — |
| `key_uid` | CHAR(26) | بله | NULL | — |
| `user_id` | INT | بله | NULL | حساب مالک (`users.id`) |
| `audience` | VARCHAR(32) | خیر | '' | — |
| `scope` | VARCHAR(96) | خیر | '' | — |
| `action` | VARCHAR(64) | خیر | '' | — |
| `status` | VARCHAR(16) | خیر | '' | نشانگر وضعیت |
| `detail` | TEXT | بله | NULL | — |
| `ip` | VARCHAR(45) | بله | NULL | — |
| `user_agent` | VARCHAR(255) | بله | NULL | UA کلاینت |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |

فهرستها: کلید اصلی `PRIMARY` (id)؛ عادی `idx_bot_events_user` (user_id)؛ عادی `idx_bot_events_key` (key_id)؛ عادی `idx_bot_events_created` (created_at)
