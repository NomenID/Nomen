# جداول قاعدة البيانات: المواقع والمحتوى

> يتم إنشاء هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد إنشاءها بعد تعديل الكود — فالتعديلات اليدوية ستُستبدل.
>
> المصدر: `database/schema.sql` و `docs-internal/docmeta/tables.json`

## المواقع والمحتوى

### site_settings

إعدادات الموقع التي يمكن تعديلها من صفحة «الإعدادات» في لوحة الإدارة. تُخزَّن كأزواج مفتاح/قيمة، وتتجاوز القيم الافتراضية التي تحمل الاسم نفسه في `config/`.

| الحقل | النوع | قابل للفارغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `k` | VARCHAR(64) | لا | — | — |
| `v` | TEXT | لا | — | — |

الفهارس: المفتاح الأساسي `PRIMARY` (k)

### app_meta

البيانات الوصفية للموقع. تسجّل النسخة المثبّتة وحالة الترقية، ويستخدمها `php bin/nomen upgrade` لتحديد ما إذا كانت هناك ترحيلات يجب تنفيذها.

| الحقل | النوع | قابل للفارغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `k` | VARCHAR(64) | لا | — | — |
| `v` | TEXT | لا | — | — |

الفهارس: المفتاح الأساسي `PRIMARY` (k)

### activity_logs

سجل النشاط. تسجَّل هنا عمليات تسجيل الدخول وتغيير كلمة المرور وإجراءات لوحة الإدارة؛ تُعرض في لوحة الإدارة حسب UNID، وتكتبه الإضافات عبر `ActivityLog::record`.

| الحقل | النوع | قابل للفارغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | BIGINT | لا | — | مفتاح أساسي تلقائي الزيادة |
| `unid` | CHAR(26) | لا | — | المعرف الخارجي (ULID من 26 خانة؛ وهذا هو الوحيد الظاهر في الواجهة) |
| `actor_type` | ENUM('USER','ADMIN','SYSTEM') | لا | user | — |
| `actor_id` | INT | نعم | NULL | — |
| `actor_username` | VARCHAR(64) | نعم | NULL | — |
| `action` | VARCHAR(64) | لا | — | — |
| `category` | VARCHAR(32) | لا | — | — |
| `level` | VARCHAR(16) | لا | blue | — |
| `target_type` | VARCHAR(32) | نعم | NULL | — |
| `target_id` | VARCHAR(64) | نعم | NULL | — |
| `target_name` | VARCHAR(255) | نعم | NULL | — |
| `summary` | VARCHAR(255) | نعم | NULL | — |
| `changes` | MEDIUMTEXT | نعم | — | — |
| `ip_address` | VARCHAR(45) | نعم | NULL | عنوان IP للعميل |
| `user_agent` | VARCHAR(500) | نعم | NULL | UA للعميل |
| `device_name` | VARCHAR(100) | نعم | NULL | — |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |

الفهارس: فهرس فريد `uk_unid` (unid)؛ المفتاح الأساسي `PRIMARY` (id)؛ فهرس عادي `idx_actor` (actor_type, actor_id, created_at)؛ فهرس عادي `idx_action` (action, created_at)؛ فهرس عادي `idx_category` (category, created_at)؛ فهرس عادي `idx_level` (level, created_at)؛ فهرس عادي `idx_created` (created_at)

### notifications

إشعارات داخل الموقع. يُطلق `notification.created` فقط بعد إدراج السجل؛ ويعتمد إرسال البريد الإلكتروني على مفاتيح التصنيف الخاصة بالمستخدم.

| الحقل | النوع | قابل للفارغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | BIGINT | لا | — | مفتاح أساسي تلقائي الزيادة |
| `user_id` | INT | لا | — | الحساب المالك (`users.id`) |
| `category` | VARCHAR(20) | لا | — | — |
| `title` | VARCHAR(190) | لا | — | — |
| `body` | TEXT | لا | — | — |
| `link` | VARCHAR(500) | نعم | NULL | — |
| `link_text` | VARCHAR(50) | نعم | NULL | — |
| `dedupe_key` | VARCHAR(64) | نعم | NULL | — |
| `email_sent_at` | DATETIME | نعم | NULL | الوقت |
| `read_at` | DATETIME | نعم | NULL | الوقت |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ فهرس فريد `uk_user_dedupe` (user_id, dedupe_key)؛ فهرس عادي `idx_user_read` (user_id, read_at)

### user_notification_settings

مفاتيح تصنيفات الإشعارات. عدم وجود سجل يعني أن كل شيء يسير وفق الافتراضي؛ ولا تُخزَّن إلا الفئات التي عدّلها المستخدم.

| الحقل | النوع | قابل للفارغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `user_id` | INT | لا | — | الحساب المالك (`users.id`) |
| `notify_system_important` | TINYINT | لا | 1 | — |
| `notify_system_general` | TINYINT | لا | 0 | — |
| `notify_system_interact` | TINYINT | لا | 0 | — |
| `updated_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت آخر تعديل |

الفهارس: المفتاح الأساسي `PRIMARY` (user_id)

### cache_items

الجدول الذي يستخدمه محرك التخزين المؤقت لقاعدة البيانات. عندما لا يكون Redis مهيأً، تُخزَّن البيانات المؤقتة هنا، مع حفظ وقت الانتهاء والقيمة المتسلسلة حسب المفتاح.

| الحقل | النوع | قابل للفارغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `k` | VARCHAR(191) | لا | — | — |
| `v` | MEDIUMTEXT | لا | — | — |
| `expires_at` | INT | لا | — | الوقت |

الفهارس: المفتاح الأساسي `PRIMARY` (k)؛ فهرس عادي `idx_expires_at` (expires_at)

### scheduled_tasks

حالة تشغيل المهام المجدولة. سجل واحد لكل مهمة، يسجّل الفاصل الزمني ووقت التشغيل التالي والقفل المشغول وآخر نتيجة؛ أعمدة الوقت كلها طوابع Unix زمنية.

| الحقل | النوع | قابل للفارغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `name` | VARCHAR(64) | لا | — | معرف المهمة؛ النواة تستخدم `core.tick` والإضافات تستخدم `slug.name` |
| `interval_seconds` | INT | لا | 300 | الفاصل الزمني الذي تعلنه المهمة، للعرض في لوحة الإدارة فقط؛ وقت الانتهاء الفعلي يُحدَّد من `next_run_at` |
| `next_run_at` | BIGINT | لا | 0 | وقت الانتهاء التالي؛ 0 يعني أنه يُنفَّذ في نبضة القلب التالية |
| `running_until` | BIGINT | لا | 0 | وقت انتهاء القفل المشغول؛ 0 يعني أنه خالٍ |
| `last_run_at` | BIGINT | لا | 0 | وقت بدء آخر تنفيذ |
| `last_finished_at` | BIGINT | لا | 0 | وقت انتهاء آخر تنفيذ |
| `last_status` | VARCHAR(16) | لا | '' | `running` / `ok` / `error` |
| `last_error` | VARCHAR(1000) | لا | '' | رسالة الخطأ من آخر فشل؛ تُمسح عند النجاح |
| `failures` | INT | لا | 0 | عدد حالات الفشل المتتالية؛ يُصفَّر بعد أي نجاح |

الفهارس: المفتاح الأساسي `PRIMARY` (name)

### scheduled_queue

قائمة انتظار المهام لمرة واحدة. يكتب `Schedule::soon()` هنا معرف المهمة وpayload ووقت الانتهاء، وتُنفَّذ في نبضة القلب التالية؛ تُسجَّل عمليات الاستدعاء في `schedule.handlers` ولا تُخزَّن عمليات الإغلاق.

| الحقل | النوع | قابل للفارغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | BIGINT | لا | — | مفتاح أساسي تلقائي الزيادة |
| `task` | VARCHAR(64) | لا | — | معرف مهمة قائمة الانتظار، ويقابل الاستدعاء المسجَّل في `schedule.handlers` |
| `payload` | MEDIUMTEXT | لا | — | سلسلة JSON، البيانات التي يستلمها الاستدعاء |
| `due_at` | BIGINT | لا | 0 | وقت الانتهاء، طابع Unix زمني |
| `created_at` | BIGINT | لا | 0 | وقت الإدراج في قائمة الانتظار |
| `claimed_until` | BIGINT | لا | 0 | وقت انتهاء قفل الاحتلال للتنفيذ؛ 0 يعني أنه خالٍ |
| `status` | VARCHAR(16) | لا | queued | `queued` / `running` / `ok` / `skipped` / `error` |
| `error` | VARCHAR(1000) | لا | '' | رسالة الخطأ من آخر فشل |
| `finished_at` | BIGINT | لا | 0 | وقت الانتهاء؛ 0 يعني أن التنفيذ لم يكتمل بعد |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ فهرس عادي `idx_scheduled_queue_due` (status, due_at)؛ فهرس عادي `idx_scheduled_queue_task` (task)

### scheduled_runs

ما نفّذه الجدول مؤخرًا. تُسجَّل المهام العادية ومهام قائمة الانتظار كلٌّ في سجل؛ يقرأ `Schedule::recentRuns()` و `Schedule::running()` هذا الجدول، والسجلات الأقدم من 7 أيام تُنظَّف بواسطة نبضة القلب.

| الحقل | النوع | قابل للفارغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | BIGINT | لا | — | مفتاح أساسي تلقائي الزيادة |
| `task` | VARCHAR(64) | لا | — | معرف المهمة |
| `kind` | VARCHAR(16) | لا | task | `task` (مهمة عادية) / `queue` (مهمة قائمة انتظار لمرة واحدة) |
| `started_at` | BIGINT | لا | 0 | وقت البدء |
| `finished_at` | BIGINT | لا | 0 | وقت الانتهاء؛ 0 يعني أنه ما زال قيد التشغيل |
| `status` | VARCHAR(16) | لا | '' | `running` / `ok` / `skipped` / `error` |
| `output` | VARCHAR(1000) | لا | '' | رسالة الفشل مع المدة الزمنية؛ عند النجاح تُسجَّل المدة فقط |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ فهرس عادي `idx_scheduled_runs_started` (started_at)؛ فهرس عادي `idx_scheduled_runs_open` (finished_at)

### plugin_migrations

سجلات تنفيذ ترحيلات الإضافات. يستخدم `php bin/nomen plugins migrate` الجدول واسم الملف لتحديد ما تم تنفيذه بالفعل.

| الحقل | النوع | قابل للفارغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `plugin` | VARCHAR(64) | لا | — | — |
| `filename` | VARCHAR(191) | لا | — | — |
| `applied_at` | DATETIME | لا | CURRENT_TIMESTAMP | الوقت |

الفهارس: المفتاح الأساسي `PRIMARY` (plugin, filename)
