# جدول البيانات: مفاتيح Bot

> تُنشأ هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد إنشاءها بعد تعديل الكود؛ سيتم استبدال أي تعديل يدوي.
>
> المصدر: `database/schema.sql` و `docs-internal/docmeta/tables.json`

## مفاتيح Bot

### bot_keys

الجدول الرئيسي لـ BotKey. يخزّن فقط تجزئة SHA-256 للمفتاح الأصلي؛ المنصة، وقوائم scope، والقائمة البيضاء للموارد، ووقت الانتهاء كلها هنا. يمكن لمفتاح واحد تغطية عدة منصات في الوقت نفسه.

| الحقل | النوع | قابل للقيم الخالية | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي تزايدي |
| `key_uid` | CHAR(26) | لا | — | المعرّف العام (ULID من 26 خانة)، يُستخدم في العناوين والسجلات، ولا يكشف التجزئة |
| `token_hash` | VARCHAR(128) | لا | — | تجزئة SHA-256 للمفتاح الأصلي؛ يُرجع النص الصريح مرة واحدة فقط عند الإنشاء |
| `token_prefix` | VARCHAR(16) | لا | — | بادئة المفتاح، تُستخدم في الصفحات للتمييز بين المفاتيح، ولا تدخل في التحقق |
| `user_id` | INT | لا | — | الحساب المالك (`users.id`) |
| `name` | VARCHAR(80) | لا | — | — |
| `audience` | VARCHAR(32) | لا | — | المنصة الرئيسية (تُؤخذ الأولى عند وجود عدة منصات)؛ القائمة الكاملة في مفاتيح scopes |
| `scopes` | TEXT | لا | — | تعيين JSON من المنصة إلى قائمة scopes، مثل `{"local":["site.apps.read","own"]}`؛ البيانات القديمة مصفوفة scopes، تُعاد تحويلها حسب audience عند القراءة |
| `resources` | TEXT | نعم | NULL | قائمة بيضاء للموارد مجمّعة حسب المنصة (JSON، مثل `{"space":{"sites":["my-site"]}}`)؛ البيانات القديمة هي `{"sites":[...]}` |
| `full_access` | TINYINT(1) | لا | 0 | — |
| `created_by_client_id` | VARCHAR(64) | نعم | NULL | تطبيق OAuth الذي أصدرها؛ إذا لم يكن فارغًا، يبقى هذا المفتاح على تلك المنصة فقط |
| `expires_at` | DATETIME | لا | — | وقت |
| `last_used_at` | DATETIME | نعم | NULL | وقت |
| `last_ip` | VARCHAR(45) | نعم | NULL | — |
| `revoked_at` | DATETIME | نعم | NULL | وقت |
| `revoked_reason` | VARCHAR(16) | نعم | NULL | `manual` = إبطال يدوي، `expired` = إبطال تلقائي عند الانتهاء |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |
| `updated_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت آخر تعديل |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ فريد `uk_bot_keys_uid` (key_uid)؛ فريد `uk_bot_keys_hash` (token_hash)؛ عادي `idx_bot_keys_user` (user_id)؛ عادي `idx_bot_keys_expires` (expires_at)

### bot_approvals

أحداث الموافقة على BotKey في هذا الموقع. يُثبَّت payload والتجزئة عند الإنشاء، وعند الموافقة يُنفَّذ هذا النسخ نفسه.

| الحقل | النوع | قابل للقيم الخالية | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي تزايدي |
| `approval_uid` | CHAR(26) | لا | — | — |
| `key_id` | INT | لا | — | — |
| `key_uid` | CHAR(26) | لا | — | — |
| `user_id` | INT | لا | — | الحساب المالك (`users.id`) |
| `audience` | VARCHAR(32) | لا | — | — |
| `scope` | VARCHAR(96) | لا | — | — |
| `action` | VARCHAR(64) | لا | — | — |
| `summary` | TEXT | لا | — | — |
| `payload` | TEXT | لا | — | — |
| `payload_hash` | CHAR(64) | لا | — | تجزئة SHA-256 للعملية ومحتوى الإدخال معًا؛ الموافقة والتنفيذ يعتمدان عليها |
| `status` | VARCHAR(16) | لا | pending | pending / approved / executed / rejected / expired / failed |
| `ip` | VARCHAR(45) | نعم | NULL | — |
| `user_agent` | VARCHAR(255) | نعم | NULL | UA الخاص بالعميل |
| `expires_at` | DATETIME | لا | — | وقت |
| `decided_at` | DATETIME | نعم | NULL | وقت |
| `decided_ip` | VARCHAR(45) | نعم | NULL | — |
| `executed_at` | DATETIME | نعم | NULL | وقت |
| `result` | MEDIUMTEXT | نعم | NULL | — |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ فريد `uk_bot_approvals_uid` (approval_uid)؛ عادي `idx_bot_approvals_key` (key_id)؛ عادي `idx_bot_approvals_user_status` (user_id, status)؛ عادي `idx_bot_approvals_hash` (payload_hash)؛ عادي `idx_bot_approvals_expires` (expires_at)

### bot_events

سجل أحداث خفيف لـ BotKey. يسجّل استدعاءات المفاتيح والموافقات ونتائج التنفيذ وعناوين IP المصدر؛ لا يُخزَّن المفتاح الأصلي في قاعدة البيانات.

| الحقل | النوع | قابل للقيم الخالية | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | BIGINT | لا | — | مفتاح أساسي تزايدي |
| `key_id` | INT | نعم | NULL | — |
| `key_uid` | CHAR(26) | نعم | NULL | — |
| `user_id` | INT | نعم | NULL | الحساب المالك (`users.id`) |
| `audience` | VARCHAR(32) | لا | '' | — |
| `scope` | VARCHAR(96) | لا | '' | — |
| `action` | VARCHAR(64) | لا | '' | — |
| `status` | VARCHAR(16) | لا | '' | علامة الحالة |
| `detail` | TEXT | نعم | NULL | — |
| `ip` | VARCHAR(45) | نعم | NULL | — |
| `user_agent` | VARCHAR(255) | نعم | NULL | UA الخاص بالعميل |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ عادي `idx_bot_events_user` (user_id)؛ عادي `idx_bot_events_key` (key_id)؛ عادي `idx_bot_events_created` (created_at)
