# القالب: صفحتا تسجيل الدخول والتسجيل

> تم إنشاء هذه الصفحة بواسطة `code-scripts/docgen.php`؛ أعد إنشاءها بعد تعديل الكود، فأي تعديل يدوي سيُستبدل.
>
> المصدر: نقاط استدعاء `Response::view()` في الكود و`docs-internal/docmeta/templates.json`

### login

صفحة تسجيل الدخول. تتبدّل بين خمس طرق في صفحة واحدة: كلمة المرور، رمز التحقق عبر البريد الإلكتروني، المفتاح المؤقت، التحقق البيومتري، وتسجيل الدخول عبر طرف ثالث؛ تحدد أزرار «طريقة تسجيل الدخول» لدى المشرف أيها تظهر.

- الملف: `templates/login.php`
- المتغيرات: `error` و`success` و`redirect_to` و`requireCaptcha` و`failedMethods` و`methods`
- ملاحظة: يُثبَّت جزيرة `LoginApp` لتتولى الصفحة كاملة؛ بدون JavaScript تظهر رسالة إنجليزية فقط، ولا تُقدَّم نماذج تسجيل دخول HTML خالصة.

### register

صفحة التسجيل. عند إيقاف التسجيل بكلمة المرور، يتبقى زر تسجيل الدخول عبر طرف ثالث فقط؛ هذا الحكم موجود في خاصية `passwordRegistration` في `RegisterApp`.

- الملف: `templates/register.php`
- المتغيرات: `error` و`old` و`detectedCountry` و`passwordRegistration` و`requireCaptcha` و`redirect_to`

### register-verify

صفحة إشعار «اذهب إلى بريدك الإلكتروني واضغط رابط التفعيل» بعد إتمام التسجيل.

- الملف: `templates/register-verify.php`
- المتغيرات: `email` و`maskedEmail` و`isMinor` و`error` و`success` و`resendAfter` و`redirect_to`

### activate

الصفحة المقصودة لرابط التفعيل. تُستخدم نفس الصفحة للنتائج الثلاث: نجاح أو فشل أو مفعَّل مسبقًا، ويُفرَّق بينها عبر المتغيرات.

- الملف: `templates/activate.php`
- المتغيرات: `error` و`success` و`email` و`is_minor` و`uses_guardian_address` و`redirect_to`

### 2fa-verify

صفحة إدخال التحقق بخطوتين. تتوقف هنا بعد اجتياز فحص تسجيل الدخول، ولا يُنشأ جلسة فعلية إلا بإدخال TOTP أو رمز الاسترداد الصحيح.

- الملف: `templates/2fa-verify.php`
- المتغيرات: `pending` و`factors` و`firstFactor` و`emailChoices` و`error`

### authorize

صفحة تأكيد تفويض OAuth. تسرد اسم التطبيق، والنطاقات المطلوبة، والحساب المسجل حاليًا؛ لا تُعرض هذه الصفحة عند `prompt=none` أو إذا كان التفويض قد تم.

- الملف: `templates/authorize.php`
- المتغيرات: `client` و`scope` و`state` و`user` و`scopeDescriptions` و`scopeRisks` و`requestedScopeList` و`redirectUri` و`clientId` و`responseType` و`isFirstParty` و`quickLogin` و`quickSettingsUrl`
- ملاحظة: بدون JavaScript تظهر رسالة إنجليزية فقط، ولا يُعرض نموذج التفويض.

### fast-pass

صفحة المفتاح المؤقت (المرور السريع). تُنشئ بيانات اعتماد لاستخدامٍ واحد للمواقف التي يصعب فيها إدخال كلمة المرور.

- الملف: `templates/fast-pass.php`
- المتغيرات: `error` و`success` و`redirect_to`
- ملاحظة: تُثبَّت جزيرة `FastPassApp`؛ بدون JavaScript تظهر رسالة إنجليزية فقط، ولا تُقدَّم نماذج HTML خالصة.
