# جداول قاعدة البيانات: الحسابات والهوية

> يتم إنشاء هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد إنشاءها بعد تعديل الكود — سيتم الكتابة فوق أي تعديل يدوي.
>
> المصدر: `database/schema.sql` و `docs-internal/docmeta/tables.json`

## الحسابات والهوية

### users

الجدول الرئيسي للحسابات. صف واحد لكل حساب؛ تجزئة كلمة المرور والحالة والدور ومفتاح TOTP كلها هنا.

| الحقل | النوع | قابل للقيمة الفارغة | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي تزايدي |
| `unid` | CHAR(26) | لا | — | المعرّف العام (ULID من 26 حرفًا؛ هذا هو الوحيد الظاهر في الواجهة) |
| `oauth_id` | VARCHAR(100) | نعم | NULL | معرّف خارجي من تسجيل دخول طرف ثالث قديم؛ عمليات الدمج اللاحقة تمر عبر `user_identities` |
| `username` | VARCHAR(32) | لا | — | اسم تسجيل الدخول، فريد؛ الواجهة تفضل إظهار `display_name` |
| `email` | VARCHAR(255) | نعم | NULL | البريد الرئيسي (عمود قديم؛ البيانات الفعلية للبريد المتعدد في `user_emails`) |
| `country` | CHAR(2) | نعم | NULL | رمز الدولة / المنطقة؛ يُجمع فقط عند تفعيل الميزة الاختيارية `country` |
| `birth_date` | DATE | نعم | NULL | تاريخ الميلاد؛ يُستخدم في فحص سن الموافقة |
| `gender` | VARCHAR(30) | نعم | NULL | الجنس؛ القيم المسموحة معرّفة في `config/genders.php` |
| `locale` | VARCHAR(16) | نعم | NULL | تفضيل لغة الحساب؛ له أولوية على لغة المتصفح |
| `skin` | VARCHAR(32) | نعم | NULL | المظهر الذي اختاره الحساب؛ الأجهزة غير المسجلة تستخدم مظهر الموقع الافتراضي |
| `timezone` | VARCHAR(64) | نعم | NULL | المنطقة الزمنية الشخصية (اسم IANA)؛ عند تركه فارغًا يتبع منطقة الموقع من `config/time.php` |
| `dashboard_order` | TEXT | نعم | — | — |
| `admin_columns` | TEXT | نعم | — | تفضيل الأعمدة لقائمة المستخدمين في لوحة الإدارة (مصفوفة JSON)؛ يُقرأ في منطقة الإدارة فقط ولا يؤثر على الواجهة الأمامية |
| `password_hash` | VARCHAR(255) | لا | '' | تجزئة كلمة المرور (ممزوجة مع pepper من `config/app.php`) |
| `display_name` | VARCHAR(64) | نعم | NULL | الاسم المعروض؛ عند تركه فارغًا يعود إلى اسم المستخدم في الواجهة |
| `avatar` | VARCHAR(512) | نعم | NULL | عنوان الصورة الرمزية؛ المرفوعة تُحفظ تحت `public/assets/avatars/` |
| `bio` | TEXT | نعم | — | نبذة شخصية |
| `email_verified` | TINYINT(1) | لا | 0 | هل البريد الرئيسي مُتحقق منه؛ الحسابات غير المتحقق منها تُوقف عند `/activate` |
| `email_send_disabled` | TINYINT(1) | لا | 0 | — |
| `email_verify_token` | VARCHAR(64) | نعم | NULL | رمز تفعيل التسجيل (للاستخدام مرة واحدة) |
| `email_verify_token_expires_at` | DATETIME | نعم | NULL | وقت انتهاء رمز التفعيل |
| `email_verify_last_sent_at` | DATETIME | نعم | NULL | آخر مرة أُعيد فيها إرسال بريد التفعيل؛ يُستخدم لتقييد المعدل |
| `pending_email` | VARCHAR(255) | نعم | NULL | العنوان الجديد المحفوظ مؤقتًا عند تغيير البريد؛ يُكتب إلى `user_emails` فقط بعد التحقق |
| `pending_email_token` | VARCHAR(64) | نعم | NULL | رمز تأكيد تغيير البريد |
| `pending_email_token_expires_at` | DATETIME | نعم | NULL | وقت انتهاء رمز تغيير البريد |
| `status` | TINYINT(1) | لا | 1 | 1 مفعّل، 0 معطّل؛ الحسابات المعطلة تُرفض دائمًا عند تسجيل الدخول |
| `role` | ENUM('USER','ADMIN') | لا | user | `user` أو `admin` |
| `created_by` | INT | نعم | NULL | — |
| `two_factor_policy` | ENUM('EVERY_LOGIN','NEW_DEVICE') | لا | new_device | سياسة التحقق بخطوتين: `every_login` يتطلبها في كل تسجيل دخول، `new_device` فقط على الأجهزة الجديدة |
| `two_factor_disabled` | TINYINT(1) | لا | 0 | — |
| `last_login_at` | DATETIME | نعم | NULL | آخر وقت تسجيل دخول؛ يُكتب فقط عند نجاح تسجيل الدخول |
| `last_login_ip` | VARCHAR(45) | نعم | NULL | آخر عنوان IP لتسجيل الدخول |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |
| `updated_at` | DATETIME | لا | CURRENT_TIMESTAMP | آخر وقت تعديل |
| `password_reset_code` | VARCHAR(6) | نعم | NULL | — |
| `password_reset_code_expires_at` | DATETIME | نعم | NULL | الوقت |

الفهارس: فريد `uk_unid` (unid)؛ مفتاح أساسي `PRIMARY` (id)؛ فريد `username` (username)؛ فريد `email` (email)؛ فريد `uk_oauth_id` (oauth_id)؛ عادي `idx_email` (email)؛ عادي `idx_username` (username)؛ عادي `idx_email_verify_token` (email_verify_token)؛ عادي `idx_pending_email_token` (pending_email_token)؛ عادي `idx_created_by` (created_by)

### user_activity

آخر وقت نشاط وعنوان IP. تُكتب بواسطة الطلبات المسجلة وفق فاصل التقنين في `config/activity.php`؛ قائمة المتصلين في لوحة الإدارة تقرأ هذا الجدول أيضًا ولا تعدّل `users.updated_at`.

| الحقل | النوع | قابل للقيمة الفارغة | الافتراضي | الوصف |
|---|---|---|---|---|
| `user_id` | INT | لا | — | الحساب المالك (`users.id`) |
| `last_active_at` | DATETIME | لا | — | الوقت |
| `last_active_ip` | VARCHAR(45) | نعم | NULL | عنوان IP عند آخر نشاط؛ يُعرض في صفحة التفاصيل بالإدارة فقط |

الفهارس: مفتاح أساسي `PRIMARY` (user_id)؛ عادي `idx_last_active` (last_active_at)

### user_emails

البريديّات التابعة لحساب. يمكن لحساب واحد حمل عدة بريديّات، أحدها رئيسي؛ تسجيل الدخول والإشعارات والاسترداد كلها تعتمد على حالة التحقق هنا.

| الحقل | النوع | قابل للقيمة الفارغة | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي تزايدي |
| `user_id` | INT | لا | — | الحساب المالك (`users.id`) |
| `email` | VARCHAR(255) | لا | — | — |
| `is_primary` | TINYINT(1) | لا | 0 | — |
| `verified` | TINYINT(1) | لا | 0 | — |
| `verify_token` | VARCHAR(64) | نعم | NULL | — |
| `verify_token_expires_at` | DATETIME | نعم | NULL | الوقت |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |
| `verified_at` | DATETIME | نعم | NULL | الوقت |
| `secondary_email` | VARCHAR(255) | نعم | — | — |

الفهارس: مفتاح أساسي `PRIMARY` (id)؛ فريد `uniq_user_email` (user_id, email)؛ فريد `uniq_secondary_email` (secondary_email)؛ عادي `idx_email` (email)

### pending_registrations

التسجيلات بانتظار التفعيل. تُحفظ هنا بعد ملء نموذج التسجيل وقبل النقر على رابط التفعيل؛ تُحذف بعد التفعيل أو انتهاء الصلاحية.

| الحقل | النوع | قابل للقيمة الفارغة | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | BIGINT | لا | — | مفتاح أساسي تزايدي |
| `email` | VARCHAR(255) | لا | — | — |
| `username` | VARCHAR(32) | لا | — | — |
| `password_hash` | VARCHAR(255) | لا | — | تجزئة كلمة المرور (ممزوجة مع pepper من `config/app.php`) |
| `country` | CHAR(2) | نعم | NULL | — |
| `birth_date` | DATE | نعم | NULL | — |
| `gender` | VARCHAR(30) | نعم | NULL | — |
| `is_under_16` | TINYINT(1) | لا | 0 | — |
| `code_hash` | CHAR(128) | لا | — | — |
| `attempts` | TINYINT | لا | 0 | — |
| `last_sent_at` | DATETIME | نعم | NULL | الوقت |
| `expires_at` | DATETIME | لا | — | الوقت |
| `ip_address` | VARCHAR(45) | نعم | NULL | عنوان IP للعميل |
| `user_agent` | VARCHAR(500) | نعم | NULL | وكيل مستخدم العميل |
| `created_at` | DATETIME | لا | CURRENT_TIMESTAMP | وقت الإنشاء |
| `updated_at` | DATETIME | لا | CURRENT_TIMESTAMP | آخر وقت تعديل |

الفهارس: مفتاح أساسي `PRIMARY` (id)؛ فريد `uk_email` (email)؛ عادي `idx_expires` (expires_at)

### user_devices

الأجهزة التي سجّلت الدخول. تُتميّز بـ `device_id`، وتسجل IP ووكيل المستخدم؛ وجود قيمة في `trusted_at` يعني أن مشرف الموقع أو المستخدم وثّق بهذا الجهاز.

| الحقل | النوع | قابل للقيمة الفارغة | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي تزايدي |
| `user_id` | INT | لا | — | الحساب المالك (`users.id`) |
| `device_id` | VARCHAR(64) | لا | — | — |
| `device_name` | VARCHAR(200) | لا | '' | — |
| `ip_address` | VARCHAR(45) | لا | '' | عنوان IP للعميل |
| `user_agent` | TEXT | نعم | — | وكيل مستخدم العميل |
| `first_seen_at` | TIMESTAMP | نعم | CURRENT_TIMESTAMP | الوقت |
| `last_seen_at` | TIMESTAMP | نعم | NULL | الوقت |
| `trusted_at` | TIMESTAMP | نعم | NULL | الوقت |

الفهارس: مفتاح أساسي `PRIMARY` (id)؛ فريد `uk_device` (user_id, device_id)

### user_biometrics

بيانات اعتماد WebAuthn / القياسات الحيوية. المفتاح العام مخزّن هنا، والمفتاح الخاص على جهاز المستخدم، ويتم تسجيل الدخول بالتحقق من توقيع واحد.

| الحقل | النوع | قابل للقيمة الفارغة | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | BIGINT | لا | — | مفتاح أساسي تزايدي |
| `user_id` | INT | لا | — | الحساب المالك (`users.id`) |
| `credential_id` | TEXT | لا | — | — |
| `public_key` | TEXT | لا | — | — |
| `sign_count` | INT | نعم | 0 | — |
| `transports` | TEXT | نعم | — | — |
| `device_type` | VARCHAR(50) | نعم | NULL | — |
| `revoked` | TINYINT | نعم | 0 | — |
| `created_at` | DATETIME | نعم | CURRENT_TIMESTAMP | وقت الإنشاء |

الفهارس: مفتاح أساسي `PRIMARY` (id)؛ عادي `idx_user_id` (user_id)

### user_totp_secrets

مفاتيح التحقق بخطوتين (TOTP) وحالة التفعيل. المفاتيح في جدول منفصل؛ حذف صف واحد يعادل إيقاف التحقق بخطوتين لذلك الحساب.

| الحقل | النوع | قابل للقيمة الفارغة | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي تزايدي |
| `user_id` | INT | لا | — | الحساب المالك (`users.id`) |
| `secret` | VARCHAR(64) | لا | — | — |
| `verified` | TINYINT(1) | لا | 0 | — |
| `created_at` | TIMESTAMP | نعم | CURRENT_TIMESTAMP | وقت الإنشاء |
| `updated_at` | TIMESTAMP | نعم | CURRENT_TIMESTAMP | آخر وقت تعديل |

الفهارس: مفتاح أساسي `PRIMARY` (id)؛ فريد `uk_user` (user_id)

### user_recovery_codes

رموز استرداد احتياطية. كل رمز يُستخدم مرة واحدة؛ يُسجَّل الوقت بعد الاستخدام، وعند نفادها كلها يجب توليد رموز جديدة.

| الحقل | النوع | قابل للقيمة الفارغة | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي تزايدي |
| `user_id` | INT | لا | — | الحساب المالك (`users.id`) |
| `code_hash` | VARCHAR(255) | لا | — | — |
| `batch_id` | VARCHAR(32) | لا | — | — |
| `used_at` | TIMESTAMP | نعم | NULL | الوقت |
| `created_at` | TIMESTAMP | نعم | CURRENT_TIMESTAMP | وقت الإنشاء |

الفهارس: مفتاح أساسي `PRIMARY` (id)؛ عادي `idx_user` (user_id)؛ عادي `idx_user_used` (user_id, used_at)؛ عادي `idx_batch` (batch_id)

### user_temp_keys

مفاتيح مؤقتة. بيانات اعتماد لاستخدام واحد تُصدر للمواقف التي يصعب فيها كتابة كلمة المرور؛ تنتهي صلاحيتها وتتوقف عن العمل.

| الحقل | النوع | قابل للقيمة الفارغة | الافتراضي | الوصف |
|---|---|---|---|---|
| `id` | INT | لا | — | مفتاح أساسي تزايدي |
| `user_id` | INT | لا | — | الحساب المالك (`users.id`) |
| `key_hash` | VARCHAR(255) | لا | — | — |
| `label` | VARCHAR(50) | نعم | NULL | — |
| `expires_at` | DATETIME | لا | — | الوقت |
| `last_used_at` | DATETIME | نعم | NULL | الوقت |
| `created_at` | DATETIME | نعم | CURRENT_TIMESTAMP | وقت الإنشاء |

الفهارس: مفتاح أساسي `PRIMARY` (id)؛ عادي `idx_user_temp_keys_user` (user_id)؛ عادي `idx_user_temp_keys_expires` (expires_at)

### user_groups

انتماء المستخدمين إلى مجموعات الصلاحيات. يمكن للمستخدم أن يكون في عدة مجموعات في آن واحد وتُجمع القدرات؛ المجموعات الضمنية (`*` / `user`) لا تُكتب هنا.

| الحقل | النوع | قابل للقيمة الفارغة | الافتراضي | الوصف |
|---|---|---|---|---|
| `user_id` | INT | لا | — | معرّف الحساب، يقابل `users.id` |
| `grp` | VARCHAR(64) | لا | — | اسم المجموعة. المجموعات ومنحها الافتراضية معرّفة في `config/permissions.php` |
| `granted_by` | INT | لا | 0 | معرّف الحساب الذي نفّذ المنح؛ 0 يعني كتبه المثبّت أو سطر الأوامر |
| `granted_at` | TIMESTAMP | لا | CURRENT_TIMESTAMP | وقت المنح |

الفهارس: مفتاح أساسي `PRIMARY` (user_id, grp)؛ عادي `idx_user_groups_grp` (grp)

### group_rules

قواعد تجاوز تُكتب من صفحة «الصلاحيات» في لوحة الإدارة؛ لها أولوية على القيم الافتراضية في `config/permissions.php`، وحذف صف يعيد الأمر إلى الإعدادات.

> `allowed` = 0 رفض صريح ويتجاوز السماح من أي مجموعة أخرى.

| الحقل | النوع | قابل للقيمة الفارغة | الافتراضي | الوصف |
|---|---|---|---|---|
| `grp` | VARCHAR(64) | لا | — | اسم المجموعة |
| `ability` | VARCHAR(128) | لا | — | اسم القدرة، مثل `users.manage`؛ يدعم أيضًا أحرف البدل `*` و `users.*` |
| `allowed` | TINYINT | لا | 1 | 1 سماح، 0 رفض |
| `updated_at` | TIMESTAMP | لا | CURRENT_TIMESTAMP | آخر وقت تعديل |

الفهارس: مفتاح أساسي `PRIMARY` (grp, ability)

### permission_groups

مجموعات الصلاحيات المخصصة المنشأة في صفحة «الصلاحيات» بلوحة الإدارة؛ ما زالت المجموعات المدمجة تُعرَّف في `config/permissions.php`.

> العضوية في `user_groups`، وقواعد القدرات في `group_rules`؛ ولا تُحذف إلا المجموعات الفارغة.

| الحقل | النوع | قابل للقيمة الفارغة | الافتراضي | الوصف |
|---|---|---|---|---|
| `name` | VARCHAR(64) | لا | — | اسم المجموعة، فريد؛ أحرف لاتينية صغيرة وأرقام وشرطات |
| `label` | VARCHAR(191) | لا | — | اسم المجموعة المعروض في لوحة الإدارة |
| `created_by` | INT | لا | 0 | معرّف حساب المنشئ |
| `created_at` | TIMESTAMP | لا | CURRENT_TIMESTAMP | وقت الإنشاء |

الفهارس: مفتاح أساسي `PRIMARY` (name)
