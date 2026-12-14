# جداول قاعدة البيانات: استرداد الحساب والأسرة

> تُنشأ هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد إنشاءها بعد تغيير الكود، إذ ستُستبدل التعديلات اليدوية.
>
> المصدر: `database/schema.sql` و`docs-internal/docmeta/tables.json`

## استرداد الحساب والأسرة

### account_recovery_requests

تذاكر استرداد الحساب. التفاصيل التي أدخلها المستخدم، والمواد المثبتة المرفوعة، ونتيجة مراجعة المشرف، ورمز الاسترداد لمرة واحدة — كلها هنا.

| العمود | النوع | قابل للفراغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي متزايد تلقائيًا |
| `unid` | CHAR(26) | لا | — | معرّف عام (ULID من 26 حرفًا؛ هذا هو الوحيد المعروض في الواجهة) |
| `user_id` | INT | لا | — | الحساب المالك (`users.id`) |
| `username` | VARCHAR(64) | لا | — | — |
| `account_email` | VARCHAR(255) | نعم | NULL | — |
| `birth_date_input` | DATE | نعم | NULL | — |
| `gender_input` | VARCHAR(32) | نعم | NULL | — |
| `birth_date_match` | TINYINT(1) | نعم | NULL | — |
| `gender_match` | TINYINT(1) | نعم | NULL | — |
| `description` | TEXT | نعم | — | — |
| `contact_email` | VARCHAR(255) | لا | — | — |
| `status` | ENUM('PENDING','APPROVED','REJECTED','COMPLETED') | لا | pending | علامة الحالة |
| `admin_note` | TEXT | نعم | — | — |
| `skip_extra_methods` | TINYINT(1) | لا | 0 | — |
| `reviewed_by` | INT | نعم | NULL | — |
| `reviewed_at` | DATETIME | نعم | NULL | الوقت |
| `recovery_token_hash` | CHAR(128) | نعم | NULL | — |
| `recovery_token_expires_at` | DATETIME | نعم | NULL | الوقت |
| `recovery_token_used_at` | DATETIME | نعم | NULL | الوقت |
| `completed_at` | DATETIME | نعم | NULL | الوقت |
| `admin_email_notify_at` | DATETIME | نعم | NULL | الوقت |
| `ip_address` | VARCHAR(45) | نعم | NULL | عنوان IP للعميل |
| `user_agent` | VARCHAR(500) | نعم | NULL | وكيل مستخدم العميل |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |

الفهارس: فريد `uk_unid` (unid)؛ المفتاح الأساسي `PRIMARY` (id)؛ عادي `idx_user` (user_id)؛ عادي `idx_status_created` (status, created_at)؛ عادي `idx_token` (recovery_token_hash)

### family_groups

مجموعات العائلة. تُستخدم فقط عند تفعيل الميزة الاختيارية `guardians`؛ ينتمي كل حساب قاصر إلى مجموعة عائلة واحدة.

| العمود | النوع | قابل للفراغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي متزايد تلقائيًا |
| `unid` | CHAR(26) | لا | — | معرّف عام (ULID من 26 حرفًا؛ هذا هو الوحيد المعروض في الواجهة) |
| `status` | VARCHAR(16) | لا | unclaimed | علامة الحالة |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |
| `claimed_at` | DATETIME | نعم | NULL | الوقت |
| `updated_at` | DATETIME | لا | CURRENT_TIMESTAMP | آخر وقت تعديل |

الفهارس: فريد `uk_unid` (unid)؛ المفتاح الأساسي `PRIMARY` (id)

### family_members

أعضاء العائلة والعلاقات الوصائية. يوثّق من هو الوصي على من، وما إذا قُبلت الدعوة، وما إذا انتهت العلاقة.

| العمود | النوع | قابل للفراغ | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي متزايد تلقائيًا |
| `group_id` | INT | لا | — | — |
| `kind` | VARCHAR(8) | لا | — | — |
| `user_id` | INT | نعم | NULL | الحساب المالك (`users.id`) |
| `email` | VARCHAR(255) | نعم | NULL | — |
| `relationship` | VARCHAR(16) | نعم | NULL | — |
| `status` | VARCHAR(16) | لا | — | علامة الحالة |
| `consent_at` | DATETIME | نعم | NULL | الوقت |
| `release_requested_at` | DATETIME | نعم | NULL | الوقت |
| `independent_at` | DATETIME | نعم | NULL | الوقت |
| `independent_reason` | VARCHAR(16) | نعم | NULL | — |
| `left_at` | DATETIME | نعم | NULL | الوقت |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |
| `updated_at` | DATETIME | لا | CURRENT_TIMESTAMP | آخر وقت تعديل |

الفهارس: المفتاح الأساسي `PRIMARY` (id)؛ عادي `idx_group` (group_id)؛ عادي `idx_user_kind` (user_id, kind)؛ عادي `idx_guardian_email` (email)
