# الخطافات: تسجيل الدخول والحسابات

> تُنشأ هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد إنشاءها بعد تعديل الكود — سيتم استبدال أي تعديل يدوي.
>
> المصدر: `docs-internal/docmeta/hooks.json` ومواضع استدعاء `Hooks::filter` / `Hooks::emit` في الكود

## خطافات هذه المجموعة

| الخطاف | النوع | الوسائط | التوقيت |
|---|---|---|---|
| `auth.human_check` | filter | check, context | التحقق البشري عند عرض صفحتي تسجيل الدخول والتسجيل وعند إرسالهما؛ `check` هو `required` (هل مطلوب CAPTCHA؟) / `verified` (هل تم اجتيازه بالفعل؟)، و`context` يحوي page (login / register) وstage (render / verify) وidentifier وip وuser_agent. يمكن للإضافات استبدال CAPTCHA الحسابية الأساسية بأساليب مثل PoW: عند `verified=true` لم تعد CAPTCHA مطلوبة، وعند `required=false` لا يُعرض حتى حقل الإدخال |
| `auth.login.accounts` | filter | accounts, identifier | بعد أن يحلّ تسجيل الدخول الحسابات المرشحة وقبل التحقق من كلمة المرور / رمز التحقق / المفتاح المؤقت؛ `accounts` يحمل الحقول العامة فقط (id / username / display_name / email / avatar / status / role / حالة تحقق البريد و2FA / locale / skin / as_primary، ولا يعطي password_hash عمدًا). يمكن للإضافات حذف المرشحين أو إعادة ترتيبهم حسب id، وتُتجاهل المعرّفات المجهولة والمكررة، وتعيد النواة التعبئة من الصفوف الأصلية |
| `auth.login.addresses` | filter | options, userId, context | عندما يحتاج تسجيل الدخول باسم المستخدم إلى أن يختار المستخدم عنوان الاستلام من عدة بريدات مربوطة؛ `options` فيه فقط id / عنوان مُقنَّع / is_primary، و`context` فيه is_ajax. إرجاع مصفوفة يستبدل قائمة المرشحين |
| `auth.login.candidates` | filter | options, accounts, context | عندما يطابق البريد عدة حسابات وتُعرض مرشحات «اختر حسابًا»؛ `options` هو id / username / display_name / avatar / as_primary المُرسل إلى الواجهة، و`accounts` هي المرشحات الأصلية (بدون تجزئات)، و`context` فيه identifier / is_ajax. إرجاع مصفوفة يستبدل قائمة المرشحين |
| `auth.login.failed` | run | message, userId, context | مخرج فشل تسجيل الدخول الموحّد (بعد كتابة إدخال سجل النشاط)؛ يحمل `context` method وidentifier وip وis_ajax، وكذلك decision عند رفض فحص المخاطر للمحاولة |
| `auth.login.pre` | filter | screen, context | نقاط دخول تسجيل الدخول القائمة على بيانات الاعتماد قبل التحقق من بيانات الاعتماد / إنشاء الجلسة (كلمة المرور، رمز البريد الإلكتروني، تسجيل دخول طرف ثالث). `screen` هو `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`، و`context` يحوي method وidentifier وaccounts (id / username / email فقط) وip وuser_agent وis_ajax. يجعل `challenge` المحاولة التالية تتطلب CAPTCHA صورية؛ لا ترى الإضافات كلمة المرور ولا يمكنها تمرير المستخدم دون تحقق |
| `auth.notice` | filter | html | أسفل رأس صفحة تسجيل الدخول / التسجيل؛ تُخرَج القيمة المرجعة كما هي، وتعمل في مساري العرض PHP وVue معًا |
| `auth.page` | run | page, context | قبل عرض صفحة تسجيل الدخول / التسجيل / المفتاح المؤقت؛ `page` هو `login` / `register` / `fast-pass`، ويمكن للإضافات في هذه الخطوة تعيين ملفات تعريف الارتباط للجهاز أو تهيئة حالة التحدي مسبقًا |
| `auth.register.pre` | filter | screen, context | قبل كتابة صفحة التسجيل الأساسية وإنشاء حساب طرف ثالث إلى قاعدة البيانات؛ شكل `screen` مطابق لـ `auth.login.pre`، و`context` يحوي username وemail وip وuser_agent وdata |
| `user.avatar.changed` | run | userId, oldAvatar, newAvatar | بعد تغيير الصورة الرمزية وكتابتها إلى قاعدة البيانات؛ لا يحمل أي من اسمَي الملفين البادئة `/assets/avatars/` |
| `user.delete.pre` | filter | screen, context | قبل أن يكتب حذف الحساب سجل النشاط ويحذف البيانات (حذف الحساب من لوحة الإدارة، وsudo `user delete`، والحذف الذاتي للحسابات غير المفعّلة تمر من هنا)؛ `screen` لها الشكل نفسه لخطاف أمان كلمة المرور / الاستعادة (allow / block / degraded، وعند block يكون message سبب الفشل)، و`context` فيه user_id وusername وemail وactor_id وactor_username وsource (admin / self). block يوقف الحذف |
| `user.deleted` | run | userId, username, email | قبل حذف حساب غير مُتحقَّق منه من قاعدة البيانات؛ يستلم لقطة ملتقطة قبل الحذف |
| `user.email.changed` | run | userId, oldEmail, newEmail | بعد نجاح تبديل البريد الإلكتروني الأساسي |
| `user.login.succeeded` | run | userId, username | بعد إنشاء الجلسة |
| `user.logout` | run | userId, username | قبل مسح الجلسة |
| `user.password.change.pre` | filter | screen, context | قبل كتابة تجزئة كلمة المرور الجديدة (تغيير من صفحة الإعدادات، تغيير من سير الاستعادة، إعادة تعيين برمز البريد الإلكتروني، إعادة تعيين من المسؤول). `screen` هو `decision` (`allow` / `block` / `degraded`) / `message` / `payload`؛ يحوي `context` user_id وusername وsource (`settings` / `recovery` / `email_code` / `admin`) وnew_password (كلمة المرور الجديدة نصًا صريحًا) وip وuser_agent، إضافة إلى admin_id / admin_username عند إعادة التعيين من المسؤول. يوقف block الكتابة ويعيد استجابة فشل |
| `user.password.changed` | run | userId, source | بعد كتابة تجزئة كلمة المرور الجديدة؛ `source` هو `settings` (تغيير من صفحة الإعدادات) / `recovery` (سير الاستعادة) / `email_code` (إعادة تعيين برمز البريد الإلكتروني) |
| `user.profile.changed` | run | userId, profile, before | بعد حفظ الملف الشخصي (الاسم المعروض / نبذة)؛ `profile` هو القيمة الجديدة و`before` القديمة |
| `user.registered` | run | userId, username, email (قد يكون null) | بعد نجاح التسجيل ومزامنة سجل البريد الإلكتروني |

## مواضع الاستدعاء

### auth.human_check

- النوع: filter
- الوسائط: check, context
- التوقيت: التحقق البشري عند عرض صفحتي تسجيل الدخول والتسجيل وعند إرسالهما؛ `check` هو `required` (هل مطلوب CAPTCHA؟) / `verified` (هل تم اجتيازه بالفعل؟)، و`context` يحوي page (login / register) وstage (render / verify) وidentifier وip وuser_agent. يمكن للإضافات استبدال CAPTCHA الحسابية الأساسية بأساليب مثل PoW: عند `verified=true` لم تعد CAPTCHA مطلوبة، وعند `required=false` لا يُعرض حتى حقل الإدخال
- مواضع الاستدعاء:
  - `controllers/AuthController.php` (filter)

### auth.login.accounts

- النوع: filter
- الوسائط: accounts, identifier
- التوقيت: بعد أن يحلّ تسجيل الدخول الحسابات المرشحة وقبل التحقق من كلمة المرور / رمز التحقق / المفتاح المؤقت؛ `accounts` يحمل الحقول العامة فقط (id / username / display_name / email / avatar / status / role / حالة تحقق البريد و2FA / locale / skin / as_primary، ولا يعطي password_hash عمدًا). يمكن للإضافات حذف المرشحين أو إعادة ترتيبهم حسب id، وتُتجاهل المعرّفات المجهولة والمكررة، وتعيد النواة التعبئة من الصفوف الأصلية
- مواضع الاستدعاء:
  - `controllers/AuthController.php` (filter)

### auth.login.addresses

- النوع: filter
- الوسائط: options, userId, context
- التوقيت: عندما يحتاج تسجيل الدخول باسم المستخدم إلى أن يختار المستخدم عنوان الاستلام من عدة بريدات مربوطة؛ `options` فيه فقط id / عنوان مُقنَّع / is_primary، و`context` فيه is_ajax. إرجاع مصفوفة يستبدل قائمة المرشحين
- مواضع الاستدعاء:
  - `controllers/AuthController.php` (filter)

### auth.login.candidates

- النوع: filter
- الوسائط: options, accounts, context
- التوقيت: عندما يطابق البريد عدة حسابات وتُعرض مرشحات «اختر حسابًا»؛ `options` هو id / username / display_name / avatar / as_primary المُرسل إلى الواجهة، و`accounts` هي المرشحات الأصلية (بدون تجزئات)، و`context` فيه identifier / is_ajax. إرجاع مصفوفة يستبدل قائمة المرشحين
- مواضع الاستدعاء:
  - `controllers/AuthController.php` (filter)

### auth.login.failed

- النوع: run
- الوسائط: message, userId, context
- التوقيت: مخرج فشل تسجيل الدخول الموحّد (بعد كتابة إدخال سجل النشاط)؛ يحمل `context` method وidentifier وip وis_ajax، وكذلك decision عند رفض فحص المخاطر للمحاولة
- مواضع الاستدعاء:
  - `controllers/AuthController.php` (run)

### auth.login.pre

- النوع: filter
- الوسائط: screen, context
- التوقيت: نقاط دخول تسجيل الدخول القائمة على بيانات الاعتماد قبل التحقق من بيانات الاعتماد / إنشاء الجلسة (كلمة المرور، رمز البريد الإلكتروني، تسجيل دخول طرف ثالث). `screen` هو `decision` (`allow` / `block` / `challenge` / `degraded`) / `message` / `payload`، و`context` يحوي method وidentifier وaccounts (id / username / email فقط) وip وuser_agent وis_ajax. يجعل `challenge` المحاولة التالية تتطلب CAPTCHA صورية؛ لا ترى الإضافات كلمة المرور ولا يمكنها تمرير المستخدم دون تحقق
- مواضع الاستدعاء:
  - `controllers/AuthController.php` (filter)

### auth.notice

- النوع: filter
- الوسائط: html
- التوقيت: أسفل رأس صفحة تسجيل الدخول / التسجيل؛ تُخرَج القيمة المرجعة كما هي، وتعمل في مساري العرض PHP وVue معًا
- مواضع الاستدعاء:
  - `templates/login.php` (filter)
  - `templates/register.php` (filter)

### auth.page

- النوع: run
- الوسائط: page, context
- التوقيت: قبل عرض صفحة تسجيل الدخول / التسجيل / المفتاح المؤقت؛ `page` هو `login` / `register` / `fast-pass`، ويمكن للإضافات في هذه الخطوة تعيين ملفات تعريف الارتباط للجهاز أو تهيئة حالة التحدي مسبقًا
- مواضع الاستدعاء:
  - `controllers/AuthController.php` (run، 3 مواضع)

### auth.register.pre

- النوع: filter
- الوسائط: screen, context
- التوقيت: قبل كتابة صفحة التسجيل الأساسية وإنشاء حساب طرف ثالث إلى قاعدة البيانات؛ شكل `screen` مطابق لـ `auth.login.pre`، و`context` يحوي username وemail وip وuser_agent وdata
- مواضع الاستدعاء:
  - `controllers/AuthController.php` (filter)

### user.avatar.changed

- النوع: run
- الوسائط: userId, oldAvatar, newAvatar
- التوقيت: بعد تغيير الصورة الرمزية وكتابتها إلى قاعدة البيانات؛ لا يحمل أي من اسمَي الملفين البادئة `/assets/avatars/`
- مواضع الاستدعاء:
  - `controllers/DashboardController.php` (run)

### user.delete.pre

- النوع: filter
- الوسائط: screen, context
- التوقيت: قبل أن يكتب حذف الحساب سجل النشاط ويحذف البيانات (حذف الحساب من لوحة الإدارة، وsudo `user delete`، والحذف الذاتي للحسابات غير المفعّلة تمر من هنا)؛ `screen` لها الشكل نفسه لخطاف أمان كلمة المرور / الاستعادة (allow / block / degraded، وعند block يكون message سبب الفشل)، و`context` فيه user_id وusername وemail وactor_id وactor_username وsource (admin / self). block يوقف الحذف
- مواضع الاستدعاء:
  - `src/UserDeletion.php` (filter)
  - `controllers/ActivationController.php` (filter)

### user.deleted

- النوع: run
- الوسائط: userId, username, email
- التوقيت: قبل حذف حساب غير مُتحقَّق منه من قاعدة البيانات؛ يستلم لقطة ملتقطة قبل الحذف
- مواضع الاستدعاء:
  - `src/UserDeletion.php` (run)
  - `controllers/ActivationController.php` (run)

### user.email.changed

- النوع: run
- الوسائط: userId, oldEmail, newEmail
- التوقيت: بعد نجاح تبديل البريد الإلكتروني الأساسي
- مواضع الاستدعاء:
  - `controllers/DashboardController.php` (run)

### user.login.succeeded

- النوع: run
- الوسائط: userId, username
- التوقيت: بعد إنشاء الجلسة
- مواضع الاستدعاء:
  - `controllers/AuthController.php` (run)

### user.logout

- النوع: run
- الوسائط: userId, username
- التوقيت: قبل مسح الجلسة
- مواضع الاستدعاء:
  - `controllers/AuthController.php` (run)

### user.password.change.pre

- النوع: filter
- الوسائط: screen, context
- التوقيت: قبل كتابة تجزئة كلمة المرور الجديدة (تغيير من صفحة الإعدادات، تغيير من سير الاستعادة، إعادة تعيين برمز البريد الإلكتروني، إعادة تعيين من المسؤول). `screen` هو `decision` (`allow` / `block` / `degraded`) / `message` / `payload`؛ يحوي `context` user_id وusername وsource (`settings` / `recovery` / `email_code` / `admin`) وnew_password (كلمة المرور الجديدة نصًا صريحًا) وip وuser_agent، إضافة إلى admin_id / admin_username عند إعادة التعيين من المسؤول. يوقف block الكتابة ويعيد استجابة فشل
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (filter)
  - `controllers/DashboardController.php` (filter، 2 مواضع)

### user.password.changed

- النوع: run
- الوسائط: userId, source
- التوقيت: بعد كتابة تجزئة كلمة المرور الجديدة؛ `source` هو `settings` (تغيير من صفحة الإعدادات) / `recovery` (سير الاستعادة) / `email_code` (إعادة تعيين برمز البريد الإلكتروني)
- مواضع الاستدعاء:
  - `controllers/AdminController.php` (run)
  - `controllers/DashboardController.php` (run، 2 مواضع)

### user.profile.changed

- النوع: run
- الوسائط: userId, profile, before
- التوقيت: بعد حفظ الملف الشخصي (الاسم المعروض / نبذة)؛ `profile` هو القيمة الجديدة و`before` القديمة
- مواضع الاستدعاء:
  - `controllers/DashboardController.php` (run)

### user.registered

- النوع: run
- الوسائط: userId, username, email (قد يكون null)
- التوقيت: بعد نجاح التسجيل ومزامنة سجل البريد الإلكتروني
- مواضع الاستدعاء:
  - `controllers/AuthController.php` (run، 2 مواضع)
  - `controllers/IdentityController.php` (run)
