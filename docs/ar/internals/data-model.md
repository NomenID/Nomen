<h1>نموذج البيانات</h1>

30 جدولًا، محورها `users`. لا توجد **قيود مفاتيح خارجية** بين الجداول؛ تُصان علاقات الإحالة على مستوى التطبيق — وبهذا لا تُعطَّل عمليات حذف المستخدمين أو نقل قاعدة البيانات أو ضخ بيانات الاختبار بقيود. الثمن أن الصفوف اليتيمة يجب تنظيفها بنفسك.

## الحسابات

```
users ─┬─ user_emails            一个账号多个邮箱，主邮箱标在这里
       ├─ user_devices           登录过的设备（IP / UA / 是否信任）
       ├─ user_biometrics        WebAuthn 凭据（公钥在库，私钥在用户设备）
       ├─ user_totp_secrets      两步验证密钥
       ├─ user_recovery_codes    一次性恢复码
       ├─ user_temp_keys         临时密钥
       ├─ user_groups            权限组归属（组定义在 config/permissions.php）
       ├─ pending_registrations  没点激活链接的注册（临时数据）
       └─ user_identities ─────── identity_providers   第三方身份绑定
```

هناك أيضًا جدول `group_rules`: التفويضات المتجاوزة المكتوبة في صفحة «الصلاحيات» بلوحة الإدارة (مجموعة × قدرة = سماح / رفض) تُربط بـ `user_groups` حسب اسم المجموعة، ولا تُعلَّق على مستخدم بعينه.

عدة مطبات سهلة الوقوع فيها:

- `users.email` هو **الحقل القديم**؛ البيانات الفعلية للبريدات المتعددة في `user_emails`. للحكم على «هل يوجد بريد مُتحقَّق منه» يجب النظر إلى الجانبين معًا.
- `users.unid` هو ULID من 26 خانة و**هو الوحيد المكشوف خارجيًا**؛ `users.id` يظل المفتاح الأساسي المتزايد ذاتيًا، والإضافات والخطافات ترى دائمًا int.
- `email_verified` يغطي البريد الرئيسي فقط. حين لا يكون لحساب الطفل بريد خاص به، يُعتمد تأكيد الوالدين (`FamilyHelper::guardianConfirmed()`).
- الأجهزة «تُسجَّل بمجرد رؤيتها»، وليست قائمة بيضاء: `trusted_at` يؤثر فقط على قرار سياسة التحقق الثنائي.

## الهويات الخارجية و sub

```
identity_providers    提供方配置（GitHub / Google / Microsoft / CaelLabID / 自定义）
user_identities       谁绑了哪个提供方的哪个外部 ID
user_app_subjects     某个账号在某个 OAuth 应用里的 sub
```

`user_app_subjects` هو مفتاح OIDC: **`sub` يُولَّد حسب التطبيق** — المستخدم نفسه يحصل على sub مختلف في كل تطبيق، فلا يمكن للتطبيقات مطابقة الحسابات فيما بينها عبر sub. لا ترسل `users.id` إلى الأطراف المدمجة.

الهوية الخارجية ذات البريد المُتحقَّق منه تُدمج آليًا في حساب يحمل البريد نفسه؛ الهوية غير المُتحقَّقة أو التي بلا بريد تُنشئ حسابًا جديدًا.

## المنصة المفتوحة

```
developers             开发者档案（一个开发者可以有多个应用）
oauth_clients          应用：client_id / secret 哈希 / 回调白名单 / scopes
user_authorizations    用户对应用的历史授权（判「已授权就不用再确认」）
oauth_authorization_codes   一次性授权码（10 分钟）
oauth_access_tokens         访问令牌（只存哈希，默认 1 小时）
oauth_refresh_tokens        刷新令牌（只存哈希，180 天，刷新一次旧的失效）
```

لا توجد **نصوص صريحة** في جداول الرموز. النص الصريح يُعاد إلى التطبيق مرة واحدة فقط عند الإصدار؛ إن فُقد بعدها، فالحل الوحيد هو إعادة التفويض.

## العائلة والاسترداد

```
family_groups                  家庭组
family_members                 成员与监护关系（谁是谁的监护人、邀请状态、解除时间）
account_recovery_requests      找回账号的申诉工单
```

`account_recovery_requests` يحوي رمز استرداد لاستخدام واحد (بصيغة hash) ومسارات مستندات الإثبات. بعد اعتماد الطلب يُرسل رابط لاستخدام واحد صالح 7 أيام، ويُبطَل بمجرد استخدامه.

## تشغيل الموقع

```
site_settings                 后台「设置」里改的东西（键值对，覆盖 config/ 默认值）
app_meta                      已安装版本、升级状态
activity_logs                 登录与后台操作日志
notifications                 站内通知
user_notification_settings    通知分类开关（没有记录表示走默认）
cache_items                   数据库缓存驱动的存储
plugin_migrations             插件迁移执行记录
```

`cache_items` و `plugin_migrations` **قابلان للفقدان بلا ضرر**: مسح الكاش لا يؤثر على العمل، وإن ضاعت سجلات الترحيل، فإن `plugins migrate` التالي يعيد تنفيذها (لذا يجب أن تكون نصوص الترحيل قابلة للتكرار، أو تتأكد من أنها لم تُنفَّذ من قبل).

## ما يجب نسخه احتياطيًا

| الجدول | ماذا يحدث إذا ضاع |
| --- | --- |
| `users` / `user_emails` / `user_identities` | كل الحسابات تختفي |
| `user_biometrics` / `user_totp_secrets` / `user_recovery_codes` | التحقق الثنائي والقياسات الحيوية لكل المستخدمين تتعطل؛ لا يبقى سوى مسار الاسترداد |
| `oauth_clients` | كل الأطراف المدمجة تتعطل فورًا |
| `site_settings` | إعدادات لوحة الإدارة تعود إلى القيم الافتراضية لـ `config/` |
| `activity_logs` / `notifications` | السجل التاريخي يضيع؛ العمل لا يتأثر |

فقدان `cache_items` / `plugin_migrations` يكاد لا يُلاحَظ.

## مقايضة UNID

المفتاح الأساسي يظل int متزايدًا ذاتيًا: تغييره يتطلب تعديل كل الجداول المرتبطة وعقد الإضافات ومعاملات الخطافات — ضرر كبير جدًا. لذا أُضيف عمود `unid` إضافي:

- في التثبيتات الجديدة، `schema.sql` يعرّفه `NOT NULL`، ويُولَّد صراحةً من كود الإدراج (`Unid::generate()`).
- المواقع القديمة تضيفه عبر الترحيل كعمود **قابل للقيمة الفارغة**؛ `Unid::backfill()` داخل `php bin/nomen upgrade` يملؤه على دفعات (500 صف لكل دفعة).
- روابط لوحة الإدارة والسجلات وCSV تستخدم UNID؛ الإضافات تظل تحصل على int.

ما الجداول التي تملك `unid`: `users` و `activity_logs` و `account_recovery_requests` و `family_groups`. بقية الجداول لا تكشف رقمًا خارجيًا، فلا تُضاف إليها.

## قاعدتا البيانات

`database/schema.sql` (MySQL/MariaDB) و `database/schema.sqlite.sql` (SQLite) **تُصانان بالتوازي**؛ نصوص الترحيل أيضًا تأتي أزواجًا (`*.mysql.sql` / `*.sqlite.sql`).

عند كتابة SQL انتبه للاختلافات بين الطرفين:

| MySQL | SQLite |
| --- | --- |
| `AUTO_INCREMENT` | `INTEGER PRIMARY KEY AUTOINCREMENT` |
| `ENGINE=InnoDB DEFAULT CHARSET=utf8mb4` | لا يوجد |
| `datetime DEFAULT CURRENT_TIMESTAMP` | `TEXT NOT NULL DEFAULT (datetime('now','localtime'))` |
| `enum('a','b')` | `TEXT` + تحقق على مستوى التطبيق |

عند تعديل بنية الجداول **يجب تعديل الاثنتين معًا**، وتشغيلهما محليًا قبل التسليم. CI لا يعمل إلا على SQLite (`tests/run.php`)، وأخطاء صياغة MySQL يجب التحقق منها محليًا بنفسك.

## الاستعلام

للاستعلام عن جداوله الخاصة، تحصل الإضافة على PDO عبر `Database::getInstance()`، تابعًا لمحرك الموقع:

```php
$db = \Nomen\Src\Database::getInstance();
$stmt = $db->prepare('SELECT * FROM bookmarks WHERE user_id = :id ORDER BY id DESC LIMIT 20');
$stmt->execute([':id' => $userId]);
```

ثلاث قواعد:

- **دائمًا عبارات مُسبقة التحضير**؛ لا تُدخل مدخلات المستخدم في SQL.
- لا تستعلم داخل الحلقات (ذاك النوع «استعلام لم يُكتمل بعد وآخر قادم»)؛ إما أن تجلب كل شيء دفعة واحدة بـ `IN (...)`، أو تستخدم كاشًا.
- لترقيم الصفحات في الجداول الكبيرة استخدم `WHERE id < :last ORDER BY id DESC LIMIT n`، لا `LIMIT offset, n` — كلما تعمقت في الصفحات صار أبطأ.
