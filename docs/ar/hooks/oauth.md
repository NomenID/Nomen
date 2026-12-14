# خطاف: OAuth وOIDC

> يتم إنشاء هذه الصفحة بواسطة `code-scripts/docgen.php`؛ بعد تعديل الكود، قم بإعادة الإنشاء فقط — سيتم استبدال أي تعديل يدوي.
>
> المصدر: `docs-internal/docmeta/hooks.json` ونقاط استدعاء `Hooks::filter` / `Hooks::emit` في الكود

## خطافات هذه المجموعة

| الخطاف | النوع | المعاملات | التوقيت |
|---|---|---|---|
| `oauth.authorize.approved` | run | userId, clientId, scope, silent | بعد إصدار رمز التفويض؛ `silent` تعني أن الطلب لم يمر بصفحة التأكيد هذه المرة (مفوض مسبقًا، أو `prompt=none`، أو سمحت إحدى الإضافات بالمسار السريع) |
| `oauth.authorize.quick` | filter | null, userId, client, scopes | في مرحلة الحكم على طلب التفويض؛ إرجاع سلسلة غير فارغة = يُصدر الطلب رمزًا مباشرة دون تأكيد، ويحمل الاستدعاء `spicallogin=<قيمة الإرجاع>` (إرجاع `null` يسلك مسار التأكيد العادي). التطبيقات المفوضة مسبقًا يُعاد توجيهها مباشرة؛ غير المفوضة تمر بصفحة وسيطة (رسم متحرك لعلامة الصح + إرسال تلقائي). هذا خطاف استراتيجية منتج؛ قرار تجاوز التأكيد متروك للإضافة نفسها |
| `oauth.authorize.quick.settings` | filter | '', userId, client | يُطلق عندما توافق إضافة على تسجيل الدخول السريع لكن التطبيق غير مفوض بعد ويجب عرض الصفحة الوسيطة؛ يرجع مسارًا داخل الموقع (يبدأ بـ /) كرابط يشير إلى أين يمكن إيقاف تسجيل الدخول السريع، وإذا أرجعت سلسلة فارغة فلا يُعرض رابط (تُقبل المسارات الداخلية فقط، وتُتجاهل العناوين الخارجية) |
| `oauth.scopes` | filter | scopes | عند قراءة جدول نطاقات OAuth القابلة للمنح (صفحة التفويض، تسجيل التطبيقات، مستند اكتشاف OIDC)؛ تضيف الإضافات إدخالاتها الخاصة بصيغة «scope => الوصف»، ويجب إضافة البيانات المقابلة بنفسها في `userinfo.claims` / `oidc.claims` |
| `oauth.token.issued` | run | userId, clientId, scopes, grantType | بعد إصدار رمز الوصول (`authorization_code` / `refresh_token`) |
| `oauth.token.revoked` | run | tokenTypeHint | بعد أن تنتهي نقطة نهاية الإلغاء من المعالجة |
| `oidc.claims` | filter | claims, user, scopes | بعد اكتمال تجميع claims الخاص بـ id_token؛ `/api/userinfo` لا يمر عبر هذا الخطاف |
| `userinfo.claims` | filter | claims, user, scopes | بعد أن يجمع `/api/userinfo` claims |

## نقاط التشغيل

### oauth.authorize.approved

- النوع: run
- المعاملات: userId, clientId, scope, silent
- التوقيت: بعد إصدار رمز التفويض؛ `silent` تعني أن الطلب لم يمر بصفحة التأكيد هذه المرة (مفوض مسبقًا، أو `prompt=none`، أو سمحت إحدى الإضافات بالمسار السريع)
- نقاط التشغيل:
  - `controllers/OAuthController.php` (run، موضعان)

### oauth.authorize.quick

- النوع: filter
- المعاملات: null, userId, client, scopes
- التوقيت: في مرحلة الحكم على طلب التفويض؛ إرجاع سلسلة غير فارغة = يُصدر الطلب رمزًا مباشرة دون تأكيد، ويحمل الاستدعاء `spicallogin=<قيمة الإرجاع>` (إرجاع `null` يسلك مسار التأكيد العادي). التطبيقات المفوضة مسبقًا يُعاد توجيهها مباشرة؛ غير المفوضة تمر بصفحة وسيطة (رسم متحرك لعلامة الصح + إرسال تلقائي). هذا خطاف استراتيجية منتج؛ قرار تجاوز التأكيد متروك للإضافة نفسها
- نقاط التشغيل:
  - `controllers/OAuthController.php` (filter)

### oauth.authorize.quick.settings

- النوع: filter
- المعاملات: '', userId, client
- التوقيت: يُطلق عندما توافق إضافة على تسجيل الدخول السريع لكن التطبيق غير مفوض بعد ويجب عرض الصفحة الوسيطة؛ يرجع مسارًا داخل الموقع (يبدأ بـ /) كرابط يشير إلى أين يمكن إيقاف تسجيل الدخول السريع، وإذا أرجعت سلسلة فارغة فلا يُعرض رابط (تُقبل المسارات الداخلية فقط، وتُتجاهل العناوين الخارجية)
- نقاط التشغيل:
  - `controllers/OAuthController.php` (filter)

### oauth.scopes

- النوع: filter
- المعاملات: scopes
- التوقيت: عند قراءة جدول نطاقات OAuth القابلة للمنح (صفحة التفويض، تسجيل التطبيقات، مستند اكتشاف OIDC)؛ تضيف الإضافات إدخالاتها الخاصة بصيغة «scope => الوصف»، ويجب إضافة البيانات المقابلة بنفسها في `userinfo.claims` / `oidc.claims`
- نقاط التشغيل:
  - `src/OAuthClients.php` (filter)

### oauth.token.issued

- النوع: run
- المعاملات: userId, clientId, scopes, grantType
- التوقيت: بعد إصدار رمز الوصول (`authorization_code` / `refresh_token`)
- نقاط التشغيل:
  - `controllers/OAuthController.php` (run، موضعان)

### oauth.token.revoked

- النوع: run
- المعاملات: tokenTypeHint
- التوقيت: بعد أن تنتهي نقطة نهاية الإلغاء من المعالجة
- نقاط التشغيل:
  - `controllers/OAuthController.php` (run)

### oidc.claims

- النوع: filter
- المعاملات: claims, user, scopes
- التوقيت: بعد اكتمال تجميع claims الخاص بـ id_token؛ `/api/userinfo` لا يمر عبر هذا الخطاف
- نقاط التشغيل:
  - `src/Oidc.php` (filter)

### userinfo.claims

- النوع: filter
- المعاملات: claims, user, scopes
- التوقيت: بعد أن يجمع `/api/userinfo` claims
- نقاط التشغيل:
  - `controllers/ApiController.php` (filter)
