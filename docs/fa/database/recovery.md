# جداول پایگاهداده: بازیابی حساب و خانواده

> این صفحه توسط `code-scripts/docgen.php` تولید میشود؛ پس از تغییر کد دوباره تولید کنید — ویرایشهای دستی بازنویسی خواهند شد.
>
> منبع: `database/schema.sql` و `docs-internal/docmeta/tables.json`

## بازیابی حساب و خانواده

### account_recovery_requests

تیکت درخواست بازیابی حساب. اطلاعاتی که کاربر وارد کرده، مدارک بارگذاریشده، نتیجهٔ بررسی مدیر و توکن بازیابی یکبارمصرف — همه اینجا هستند.

| ستون | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `unid` | CHAR(26) | خیر | — | شناسهٔ عمومی (ULID ۲۶ کاراکتری؛ فقط همین در رابط کاربری نمایش داده میشود) |
| `user_id` | INT | خیر | — | حساب متعلق (`users.id`) |
| `username` | VARCHAR(64) | خیر | — | — |
| `account_email` | VARCHAR(255) | بله | NULL | — |
| `birth_date_input` | DATE | بله | NULL | — |
| `gender_input` | VARCHAR(32) | بله | NULL | — |
| `birth_date_match` | TINYINT(1) | بله | NULL | — |
| `gender_match` | TINYINT(1) | بله | NULL | — |
| `description` | TEXT | بله | — | — |
| `contact_email` | VARCHAR(255) | خیر | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | خیر | pending | نشان وضعیت |
| `admin_note` | TEXT | بله | — | — |
| `skip_extra_methods` | TINYINT(1) | خیر | 0 | — |
| `reviewed_by` | INT | بله | NULL | — |
| `reviewed_at` | DATETIME | بله | NULL | زمان |
| `recovery_token_hash` | CHAR(128) | بله | NULL | — |
| `recovery_token_expires_at` | DATETIME | بله | NULL | زمان |
| `recovery_token_used_at` | DATETIME | بله | NULL | زمان |
| `completed_at` | DATETIME | بله | NULL | زمان |
| `admin_email_notify_at` | DATETIME | بله | NULL | زمان |
| `ip_address` | VARCHAR(45) | بله | NULL | IP کلاینت |
| `user_agent` | VARCHAR(500) | بله | NULL | User agent کلاینت |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |

فهرستها: یکتا `uk_unid` (unid)؛ کلید اصلی `PRIMARY` (id)؛ معمولی `idx_user` (user_id)؛ معمولی `idx_status_created` (status, created_at)؛ معمولی `idx_token` (recovery_token_hash)

### family_groups

گروههای خانوادگی. تنها وقتی از آنها استفاده میشود که ویژگی اختیاری `guardians` فعال باشد؛ هر حسابِ کاربرِ کم سن و سال به یک گروه خانوادگی تعلق دارد.

| ستون | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `unid` | CHAR(26) | خیر | — | شناسهٔ عمومی (ULID ۲۶ کاراکتری؛ فقط همین در رابط کاربری نمایش داده میشود) |
| `status` | VARCHAR(16) | خیر | unclaimed | نشان وضعیت |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |
| `claimed_at` | DATETIME | بله | NULL | زمان |
| `updated_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان آخرین تغییر |

فهرستها: یکتا `uk_unid` (unid)؛ کلید اصلی `PRIMARY` (id)

### family_members

اعضای خانواده و روابط سرپرستی. ثبت میکند که سرپرستِ چه کسی چه کسی است، آیا دعوت پذیرفته شده و آیا رابطه پایان یافته است.

| ستون | نوع | قابل تهی | پیشفرض | توضیح |
|---|---|---|---|---|
| `id` | INT | خیر | — | کلید اصلی خودافزاینده |
| `group_id` | INT | خیر | — | — |
| `kind` | VARCHAR(8) | خیر | — | — |
| `user_id` | INT | بله | NULL | حساب متعلق (`users.id`) |
| `email` | VARCHAR(255) | بله | NULL | — |
| `relationship` | VARCHAR(16) | بله | NULL | — |
| `status` | VARCHAR(16) | خیر | — | نشان وضعیت |
| `consent_at` | DATETIME | بله | NULL | زمان |
| `release_requested_at` | DATETIME | بله | NULL | زمان |
| `independent_at` | DATETIME | بله | NULL | زمان |
| `independent_reason` | VARCHAR(16) | بله | NULL | — |
| `left_at` | DATETIME | بله | NULL | زمان |
| `created_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان ایجاد |
| `updated_at` | DATETIME | خیر | CURRENT_TIMESTAMP | زمان آخرین تغییر |

فهرستها: کلید اصلی `PRIMARY` (id)؛ معمولی `idx_group` (group_id)؛ معمولی `idx_user_kind` (user_id, kind)؛ معمولی `idx_guardian_email` (email)
