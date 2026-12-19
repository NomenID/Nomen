<h1>OpenID Connect</h1>

توفر Nomen كلاً من OAuth 2.0 وOpenID Connect. ما يحصل عليه الطرف المتصل هو «من هو هذا المستخدم»، دون أي شيء آخر من بيانات الموقع:

- إن كنت تحتاج الهوية فقط وترغب في استدعاء `/api/userinfo` بنفسك: استخدم تدفق رمز التفويض OAuth 2.0.
- عملاء OIDC القياسيون: اقرأ مستند الاكتشاف واحصل على الهوية مباشرة من `id_token` دون استدعاء واجهة مرة أخرى.

**لا حاجة إلى مفتاح**: الخدمة متاحة دائمًا عندما تتوفر إضافة openssl في PHP؛ وبدون openssl يُتاح OAuth عادي فقط ولا يُصدر `id_token`.

## أنشئ تطبيقًا أولاً

أنشئ تطبيقًا في قسم «التطبيقات» بلوحة الإدارة، أو على المنصة المفتوحة (مع تثبيت `open-platform`) ليُنشئ المطورون تطبيقاتهم بأنفسهم. أمران يجب ملؤهما:

| الحقل | الوصف |
| --- | --- |
| عنوان ردّ الاتصال | أين يُرسل رمز التفويض. **يجب أن يطابق حرفًا بحرف**، حتى شرطة مائلة إضافية واحدة لا تُقبل |
| scope | حدد النطاقات المسموح بطلبها |

بعد الإنشاء تحصل على `client_id` و`client_secret`. **السر يُعرض مرة واحدة فقط**، وإن ضاع فلا يمكن إلا إعادة تعيينه. التطبيقات التي تحتاج PKCE يمكنها تحديد «فرض PKCE» على التطبيق (`oauth_clients.pkce_required`).

CaelLabID إحدى هذه الحالات، ومنصتها المفتوحة على [https://id.caellab.com/open](https://id.caellab.com/open)؛ أما حالات Nomen الأخرى فاستبدل اسم النطاق في الأمثلة بخصوصك.

## النطاقات والمخاطر

صفحة التفويض مرتبة حسب مستوى الخطر: النطاقات منخفضة الخطورة محددة افتراضيًا، ومتوسطة وعالية الخطورة غير محددة ويجب على المستخدم تحديدها بنفسه؛ وعند تحديد مستوى متوسط أو عالٍ تظهر رسالة تأكيد إضافية قبل الإرسال.

| scope | الخطر | ما يمنحه |
| --- | --- | --- |
| `openid` | منخفض | يُمنح دائمًا، فقط `sub` |
| `profile` | منخفض | اسم المستخدم واسم العرض والصورة الرمزية |
| `email` | متوسط | البريد الإلكتروني الموثق |
| `gender` | متوسط | الجنس |
| `birthdate` | متوسط | تاريخ الميلاد، `YYYY-MM-DD` |
| `country` | متوسط | الدولة / المنطقة (`ISO 3166-1 alpha-2`) |
| `bot.keys` | مرتفع | إصدار مفاتيح Bot نيابةً عن المستخدم، والمفاتيح قادرة على الكتابة نيابةً عنه |

تُعدَّل المستويات في `scope_risks` داخل `config/app.php`، ويُقبل فقط `low` / `medium` / `high`؛ النطاقات التي تضيفها الإضافات دون إعلان خطر تُحسب `high`. إن لاحظت بعد التغيير أن قائمة النطاقات في مستند الاكتشاف لم تتحدَّث، فالنقص هنا.

في المواقع المثبت عليها `quick-central-login`، تتجاوز تطبيقات الطرف الأول صفحة التأكيد بالكامل — فهذا مصمَّم على أساس «هذا التطبيق خاص بهذا الموقع»، ولا يتبقى للمستخدم سوى إشارة `spicallogin` في رد الاتصال.

## نقاط النهاية

| العنوان | الغرض |
| --- | --- |
| `/.well-known/openid-configuration` | مستند الاكتشاف: نقاط النهاية والنطاقات وخوارزميات التوقع، وعادةً ما يقرأ العملاء القياسيون هذا المستند فقط |
| `/oidc/jwks.json` | مفاتيح التوقع العامة لـ `id_token` (RS256)، مع `kid` |
| `/oauth/authorize` | صفحة التفويض (مشتركة بين OAuth وOIDC) |
| `/oauth/token` | استبدال رمز التفويض بالتوكن وتحديث التوكن |
| `/api/userinfo` | قراءة معلومات المستخدم (Bearer) |
| `/api/token-info` | التحقق من صحة التوكن |
| `/oauth/revoke` | إلغاء التوكن |

`issuer` في مستند الاكتشاف مأخوذ من `base_url`، ويتحقق الطرف المتصل من `iss` بناءً عليه.

**يجب أن يسمح nginx بمرور `/.well-known/`**:

```nginx
location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

أعراض هذا النقص: «مستند الاكتشاف يعطي 404 بينما بقية نقاط النهاية تعمل» — ومن السهل الخلط بينه وبين عدم تطبيق OIDC.

## تدفق رمز التفويض

```
GET /oauth/authorize
    ?response_type=code
    &client_id=<client_id>
    &redirect_uri=https%3A%2F%2Fapp.example.com%2Fcallback
    &scope=openid%20profile%20email
    &state=<随机串，回来要校验>
    &code_challenge=<base64url(sha256(verifier))>
    &code_challenge_method=S256
    &nonce=<随机串，只有 OIDC 用>
```

بعد تأكيد المستخدم، يُعاد التوجيه إلى:

```
https://app.example.com/callback?code=<码>&state=<原样带回>&spicallogin=<可选>
```

- **يجب التحقق من `state`**، وإلا فهو CSRF.
- **`spicallogin` مجرد علامة «دخول سريع»**، لا تقارن قيمته (تختلف بين المواقع)، واعتبره مجرد إشارة عند رؤيته.
- `code` صالح لمدة **10 دقائق** ويُلغى فورًا بعد استخدامه مرة واحدة.

استبدال الرمز بتوكن:

```bash
curl -s -X POST https://id.example.com/oauth/token \
  -u "<client_id>:<client_secret>" \
  -d grant_type=authorization_code \
  -d code="<码>" \
  -d redirect_uri="https://app.example.com/callback" \
  -d code_verifier="<原始 verifier>"
```

يمكنك أيضًا وضع `client_id` / `client_secret` في النموذج، وكلاهما مدعوم. الاستجابة:

```json
{
  "access_token": "...",
  "token_type": "Bearer",
  "expires_in": 3600,
  "refresh_token": "...",
  "scope": "openid profile email",
  "id_token": "eyJhbGciOiJSUzI1NiIs..."
}
```

## التوكنات

| النوع | مدة الصلاحية |
| --- | --- |
| رمز التفويض | 10 دقائق |
| access\_token | ساعة واحدة |
| refresh\_token | 180 يومًا، **بمجرد التحديث يُلغى القديم فورًا** |

التوكنات تُخزَّن كمفاتيح تجزئة فقط، وبعد إصدارها لا يستطيع الموقع نفسه استرجاع نصها الأصلي. الإلغاء عبر `POST /oauth/revoke` (`token` + اختياريًا `token_type_hint=access_token|refresh_token`)، ويرد دائمًا 200. مصادقة العميل: `client_id` + `client_secret` (العملاء السريون) أو `client_id` فقط (العملاء العامون)، أو Basic.

عند التحديث، تُحسب صلاحية refresh\_token الجديد 180 يومًا من جديد.

## id\_token

`id_token` هو JWT موقَّع بـ RS256، و`kid` يقابله في JWKS.

| claim | متى يوجد | الوصف |
| --- | --- | --- |
| `iss` / `sub` / `aud` / `iat` / `exp` | دائمًا | `aud` هو client\_id؛ `exp` حسب `access_token_ttl` |
| `nonce` | عندما يحمل طلب التفويض `nonce` | يُعاد كتابته كما هو، ويقارنه العميل بنفسه |
| `preferred_username` / `name` / `picture` | عندما يتضمن scope النطاق `profile` | `picture` عنوان مطلق |
| `email` / `email_verified` | عندما يتضمن scope النطاق `email` |  |
| `gender` | عندما يتضمن scope النطاق `gender` | القيم يحددها `config/genders.php` |
| `birthdate` | عندما يتضمن scope النطاق `birthdate` | `YYYY-MM-DD`، وإن لم يُملأ لا يُصدر هذا claim |
| `country` | عندما يتضمن scope النطاق `country` | `ISO 3166-1 alpha-2` |

**`sub` على مستوى التطبيق**: يحصل الشخص نفسه على `sub` مختلف في كل تطبيق، وهو نفس القيمة التي يعيدها `/api/userinfo`. الربط بين التطبيقات يتطلب وسيلة أخرى.

عند تحديث التوكن يُصدر `id_token` من جديد، لكن لا يُعاد كتابة `nonce` (المواصفة تطلبه في خطوة رمز التفويض فقط).

## مفاتيح التوقع

يُولد مفتاح RSA 2048 عند أول استخدام ويُخزن في `data/oidc-key.json` (0600، لا يدخل المستودع ولا حزمة الإصدار).

- **حذف هذا الملف يعني تغيير المفتاح**: على الطرف المتصل الذي خزّن JWKS مؤقتًا إعادة جلبه، وكل id\_token صدر سابقًا يفشل في التحقق.
- مشاركة المفتاح بين عدة أجهزة تتطلب مشاركة `data/`.
- بدون openssl، يُعيد `jwks.json` قائمة فارغة ولا يُصدر `/oauth/token` أي `id_token`، بينما تستمر بقية العمليات بشكل طبيعي.

## التحقق من id\_token

```php
$jwks = json_decode(file_get_contents('https://id.example.com/oidc/jwks.json'), true);
```

**لا تكتفِ بقراءة payload دون التحقق من التوقع**: `id_token` هو JWT وpayload فيه base64، يمكن لأي شخص تعديله.

## معلومات المستخدم

```bash
curl -s https://id.example.com/api/userinfo -H "Authorization: Bearer <access_token>"
```

```json
{
  "sub": "01J8ZK...",
  "username": "yunyun",
  "display_name": "云云",
  "avatar": "/assets/avatars/xxxx.webp",
  "email": "user@example.com",
  "email_verified": true
}
```

تُمنح الحقول حسب scope: `openid` يمنح `sub`؛ `profile` يمنح `username` / `display_name` / `avatar`؛ `email` يمنح `email` / `email_verified`؛ `gender` يمنح `gender`؛ `birthdate` يمنح `birthdate` (`YYYY-MM-DD`). وعندما لا يُملأ الأخيران يُعاد `null`، ويمكن للطرف المتصل بناءً عليه مسح القيم القديمة. `country`: `country` (`ISO 3166-1 alpha-2`).

- **قد يكون `avatar` مسارًا نسبيًا داخل الموقع**، فأضِف عنوان الموقع قبل استخدامه.
- **`sub` على مستوى التطبيق**، فلا تستخدمه للتعرف على الشخص نفسه عبر تطبيقات مختلفة.

|  | id\_token | userinfo |
| --- | --- | --- |
| الشكل | توكن موقَّع لمرة واحدة | يتطلب استدعاء Bearer في كل مرة |
| `picture` | عنوان مطلق | `avatar` مسار نسبي داخل الموقع |
| تخصيص claims | خطاف `oidc.claims` | خطاف `userinfo.claims` |

الخطافان لا يتصلان: `oidc.claims` يؤثر على id\_token فقط.

## حد المعدل

| نقطة النهاية | الحد (حسب عنوان IP للطالب) |
| --- | --- |
| `/oauth/token` | 30 مرة / دقيقة |
| `/api/userinfo` | 60 مرة / دقيقة |
| `/api/token-info` | 30 مرة / دقيقة |

عند تجاوز الحد يُرَد 429 مع ترويسة `Retry-After` في الاستجابة. **لا تستبدل توكنًا لكل مستخدم في الاستدعاءات بين الخوادم**، بل خزِّن access\_token مؤقتًا حتى انتهاء صلاحيته.

## الأخطاء

صيغة موحدة:

```json
{"error": "invalid_grant", "error_description": "Authorization code is invalid or expired"}
```

| error | الأسباب الشائعة |
| --- | --- |
| `invalid_client` | client\_id / secret خاطئ، أو طريقة المصادقة غير صحيحة |
| `invalid_grant` | الرمز منتهي أو مستخدم أو redirect\_uri غير متطابق |
| `invalid_request` | معاملات ناقصة أو `response_type` غير صحيح |
| `invalid_scope` | طلب scope غير محدد |
| `rate_limited` | تجاوز حد المعدل |

عدم تطابق `redirect_uri` هو النوع الأكثر شيوعًا. عند التصحيح، اطبع العنوانين وقارنهما حرفًا بحرف، مع الانتباه إلى الشرطة المائلة في النهاية وhttp/https ورقم المنفذ.

## الاختبار

يمكنك التحقق من معظمه دون حساب حقيقي:

```bash
curl -s https://你的站点/.well-known/openid-configuration | python -m json.tool
curl -s https://你的站点/oidc/jwks.json | python -m json.tool
```

إذا كان البناء صحيحًا و`kid` يطابق المفتاح العام، فسلسلة التوقع سليمة. أما تشغيل تسجيل دخول فعلي فلا يزال يتطلب موافقة المستخدم على التفويض (وربما تحققًا من خطوتين).

## المزالق

- **الوكيل العكسي يسمح فقط بـ `/oauth/*`**: مستند الاكتشاف يعطي 404.
- **Cloudflare خزّن `/.well-known/*` مؤقتًا**: بعد تدوير المفتاح ما زال الطرف المتصل يحصل على القديم. أعطِ هذا المسار ذاكرة تخزين مؤقت قصيرة.
- **عدم تطابق `iss` و`base_url`**: تغيّر النطاق دون تغيير `base_url`، فتفشل جميع عمليات التحقق من `iss` لدى الطرف المتصل.
- **أذونات ملف المفتاح الخاص**: يجب أن يكون `data/oidc-key.json` بصلاحيات 0600 ومالكه `www`.
- **شرطة مائلة إضافية في `redirect_uri`**: استبدال رمز التفويض بتوكن يفشل فورًا بـ `invalid_grant`.

## قائمة التحقق

- [ ] مستند الاكتشاف يعطي 200 و`issuer` هو العنوان الصحيح
- [ ] `jwks.json` يحتوي على `kid`
- [ ] nginx يسمح بمرور `/.well-known/`
- [ ] `data/oidc-key.json` موجود في النسخ الاحتياطية
- [ ] تم التحقق من `state`
- [ ] تم التحقق من التوقع ومن `iss` / `aud` / `exp` / `nonce`
- [ ] يُستخدم `sub` كمفتاح أساسي للمستخدم، لا البريد الإلكتروني
- [ ] يُخزَّن `refresh_token` ويُعامل معاملة «القديم ملغى»
- [ ] تُخزَّن التوكنات مؤقتًا حتى انتهاء الصلاحية، لا يُستبدل في كل طلب
