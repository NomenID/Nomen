<h1>الخطافات</h1>

الخطافات هي فتحات يفتحها النواة عمدًا، بنوعين: `run` يعني «حدث شيء، أبلغ عنه»، و`filter` يعني «هذه القيمة ما زال بإمكانك تغييرها».

**مصادقة كلمة المرور والتحقق بخطوتين ومراجعة الاسترداد — هذه القرارات «هل يُسمح بالمرور» ما تزال يقررها النواة**، ولا يمكن للإضافة أن تتجاوز التحقق عن المستخدم. عندما تريد أن تقرر حسب عنوان IP والجهاز ودرجة المخاطر «هل يجب اعتراض محاولة الدخول هذه أولًا»، استخدم `auth.login.pre` / `auth.register.pre`: هما لا يستطيعان إلا السماح أو الرفض أو طلب تحقق إنساني-آلي إضافي؛ لا يحصلان على كلمة المرور، ولا يمكنهما تجاوز العامل الثاني.

## دلالتان

|  | ما يحصل عليه الاستدعاء | ما يعيده الاستدعاء | من يتأثر |
| --- | --- | --- | --- |
| `run` | معاملات الحدث | `null` / `true` المتابعة، `false` الاعتراض | فقط الاستدعاءات اللاحقة |
| `filter` | القيمة الحالية + معاملات السياق | `null` عدم التغيير، أي قيمة أخرى تحل محل | النتيجة التي يحصل عليها النواة |

استدعاء `run` **لا يمكنه إلا إعادة `null` أو `true` أو `false`**. أي قيمة أخرى مثل مصفوفة أو سلسلة ستُحدث `UnexpectedValueException` وسيرجع الطلب بالكامل 500 — هذه أسهل حفرة تقع فيها، وكتابة `return $this->log(...)` خطأ.

أحداث `run` قابلة للاعتراض افتراضيًا (أول استدعاء يعيد `false` يوقف كل الاستدعاءات اللاحقة). في الأحداث المُعلنة بـ `abortable: false`، إعادة `false` ستُحدث `RuntimeException` مباشرة.

## التسجيل في البيان

ثلاث طرق للكتابة، الأولوية الافتراضية 10، وكلما صغُر الرقم تشغَّل أولًا:

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

يمكن أيضًا كتابتها في الكود (داخل `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

ما يمكن التعبير عنه في البيان لا تكتبه كودًا: التسجيل في الكود أصعب اكتشافًا، وعند التحري عليك فحص موضعين.

## إزالة أو استبدال استدعاءات الآخرين

لا تحتاج الإضافات إلى تعديل كود بعضها: من يُحمَّل لاحقًا يستطيع إزالة ما علَّقه الآخر:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

تعيد `remove()` ما إذا أُزيل فعلًا. الأسماء القديمة المسجلة عبر الأسماء المستعارة (`Hooks::alias()`) تُحسب معًا، فلا تحتاج إلى إزالتها من الموضعين.

استبدال سلوك النواة يكون بتعليق تنفيذك الخاص على `Hooks::EARLY` ثم إزالة استدعاء النواة بـ `remove()`. مصدر استدعاء النواة يُوسَم بـ `core`، و`php bin/nomen hooks` يريك من الموجود على كل حدث.

ثوابت الأولوية: `Hooks::EARLY` (5) و`Hooks::DEFAULT_PRIORITY` (10) و`Hooks::LATE` (20). يمكنك كتابة الأرقام مباشرة أيضًا.

## التحقق من السياق داخل الاستدعاء

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己触发的，别再嵌套一遍
    }

    // 这个事件在这次请求里第几次跑；做「只处理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`: عدد مرات الإطلاق في الطلب الحالي، بما فيها المحاولة المُعترَضة.
- `Hooks::doing($event)`: هل نحن داخل مكدس استدعاءات هذا الحدث الآن (مفيد عند الإطلاق المتداخل).
- `Hooks::current()`: اسم الحدث المنفَّذ حاليًا؛ خارج الاستدعاء يُرجع `null`.

## all: خطاف يرى كل الأحداث

عند تصحيح الأخطاء أو التقييم أو الإحصاء لا تحتاج إلى التعليق على كل حدث على حدة:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

يُستدعى قبل إطلاق كل حدث، ويحصل على اسم الحدث ومصفوفة المعاملات. **قيمة الإرجاع تُهمَل دائمًا**، ولا يمكنه الاعتراض — لتغيير قيمة ما زال عليك التعليق على حدث محدد. `all` نفسه لن يُطلق `all` مجددًا، فلا يحدث تكرار استدعاء.

## طريقة كتابة filter

المعامل الأول هو القيمة الحالية، والمعاملات التالية هي السياق:

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

إعادة `null` تعني عدم التغيير. إذا أردت «أن يعدِّل الآخرون أولًا وأختم أنا أخيرًا» فاكتب `priority` أكبر.

**قيمة إرجاع `filter` تُستخدم كما هي**، لذا عندما تضع سلاسل في خطافات مثل `meta.tags` أو `layout.head`، يجب تهريب مدخلات المستخدم داخلها بنفسك: `htmlspecialchars()`.

## بعض الاستخدامات الشائعة

### `auth.notice` / `homepage.sections`: إضافة محتوى إلى الصفحة

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` يقع أسفل رأس صفحتي الدخول والتسجيل، ويعمل في مساري العرض PHP و Vue معًا، وهو أسهل موضع «لتعليق إعلان». `homepage.sections` مصفوفة: يُرجع مصفوفة مقاطع HTML تُلحق بنص الصفحة الرئيسية الافتراضية.

### `nav.items`: إضافة روابط إلى التنقل

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

تخطيط PHP وواجهة Vue يتشاركان هذه النتيجة، فأضفها مرة واحدة فتظهر في الاثنين. يجب أن يكون `href` عنوانًا داخل الموقع أو عنوانًا مطلقًا كاملًا.

### `user.registered` / `user.login.succeeded`: تسجيل نسختك الخاصة

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

استدعاء `run` الذي **لا يُرجع قيمة** يُرجع `null`؛ فلا تكتب تعبيرًا غير `return true;`.

### `meta.tags`: إضافة وسوم meta

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

المفاتيح التي تبدأ بـ `og:` تُخرج بصفتها `property`، والباقي بصفتها `name`. القيم تُهرب مرة واحدة.

### `oauth.authorize.quick`: تَجاوز صفحة التأكيد

هذا خطاف استراتيجية منتج، وأول معامل يحصل عليه هو `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

السلسلة المُعادة ستُرسل إلى الطرف المتصل بوصفها معامل `spicallogin`، فلا تضع فيها معلومات المستخدم. يجب أن تكتب منطق القرار بنفسك بوضوح، وإعادة `null` افتراضيًا هي الأسلم.

التطبيقات المصرَّح لها سابقًا تُعاد توجيهها مباشرة (المستخدم نقر الموافقة من قبل)؛ أما غير المصرَّح لها فتعرض صفحة وسيطة (رسوم علامة الصح) ثم تُرسل توتوماتيكيًا، والصفحة الوسيطة لا تحمل `spicallogin` حتى لا يُظهر الطرف المتصل تنبيهًا آخر.

### `oauth.authorize.quick.settings`: مدخل الإعدادات في الصفحة الوسيطة

على الصفحة الوسيطة جملة «يمكنك إيقاف الدخول السريع من الإعدادات في أي وقت»، وهذا الخطاف يحدد إلى أين يشير الرابط:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

يُطلق فقط عندما يسمح `oauth.authorize.quick` بالدخول السريع ويُطلَب عرض الصفحة الوسيطة. لا تُثبَّت في النواة عناوين صفحات إعدادات أي إضافة.

### `oauth.scopes`: الإضافة تُضيف scope خاصًا بها

يُرجع جدولًا كاملًا من «scope =\> وصف صفحة التفويض». النواة مدمج فيها `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys`، والإضافة تضيف مدخلاتها فقط؛ صفحة التفويض وبيانات التطبيقات ووثيقة اكتشاف OIDC ستقرأها جميعًا:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

scope مسؤول فقط عن «هل يمكن الحصول عليه»؛ أما البيانات فعليك إضافتها بنفسك في `userinfo.claims` (`/api/userinfo`) أو `oidc.claims` (id\_token). كما يجب أن يُحدَّد هذا scope في تسجيل التطبيق، وإلا فسيُهمَل في طلب التفويض.

## التحكم في مخاطر الدخول / التسجيل: `auth.login.pre` / `auth.register.pre`

هذان خطافان «ياعترضان»، ويعيدان مصفوفة:

| المفتاح | الوصف |
| --- | --- |
| `decision` | `allow` (سماح) أو `block` (رفض) أو `challenge` (طلب تحقق إنساني-آلي) أو `degraded` (الخدمة المعتمدة غير متاحة) |
| `message` | نص جاهز يُعرض للمستخدم؛ عند تركه فارغًا تستخدم النواة نصها الاحتياطي المدمج |
| `payload` | يُدمج فقط في استجابة AJAX الفاشلة، لتتعامل معه الواجهة الأمامية بنفسها (مثل إطلاق إثبات العمل) |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密码登录，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登录尝试被拒绝，请稍后再试',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` يغطي كلمة المرور ورمز التحقق عبر البريد والطرف الثالث؛ و`auth.register.pre` يغطي صفحة التسجيل الأساسية وأول إنشاء حساب عبر طرف ثالث. `context` يحمل `identifier` و`accounts` (فقط `id` / `username` / `email`) و`ip` و`user_agent`، **بلا كلمة مرور**. إعادة `challenge` تجعل محاولة هذا العميل التالية تتطلب رمز تحقق صوري.

عندما تكون خدمة التحكم بالمخاطر نفسها غير متاحة، اختر استراتيجية بوضوح: أعد `allow` (سماح) أو `degraded` (رفض مع تنبيه بأن الخدمة غير متاحة). لا تدع الاستثناء يتسرب خارج الخطاف — فهذا سيحول دخول الجميع إلى 500.

لتسجيل عدد المحاولات الفاشلة أو الإبلاغ عن نتيجة التحكم بالمخاطر، استخدم `auth.login.failed` (`message, userId, context`). للدخول الناجح استخدم `user.login.succeeded`، وللتسجيل الناجح `user.registered`.

`auth.page` (`page, context`) يُطلق قبل عرض صفحات الدخول / التسجيل / المفتاح المؤقت، وهو مناسب لوضع cookie للجهاز أو تجهيز حالة التحدي مسبقًا. يعمل فقط عندما تُعرض هذه الصفحات فعلًا، وليس في كل طلب.

## اعتراض مساري كلمة المرور / الاسترداد: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

هذه الخطافات الثلاثة تستخدم نفس شكل القرار الخاص بتحكم مخاطر الدخول، لكن **بلا `challenge`** — فمسارا كلمة المرور والاسترداد لا يملكان مدخلًا للتحقق الإنساني-الآلي. `decision` يمكن أن يكون `allow` (سماح) أو `block` (إيقاف هذه العملية) أو `degraded` (الخدمة المعتمدة غير متاحة)، و`message` نص جاهز، و`payload` يُدمج فقط في استجابة AJAX الفاشلة.

`user.password.change.pre` يُطلق قبل كتابة كلمة المرور في تجزئة جديدة، ويغطي أربعة مداخل، ويميز بينها عبر `context.source`: `settings` (تغيير كلمة المرور من صفحة الإعدادات) و`recovery` (تغيير كلمة المرور عبر مسار الاسترداد) و`email_code` (إعادة التعيين برمز البريد) و`admin` (إعادة تعيين المشرف، مع إعطاء `admin_id` / `admin_username` أيضًا). `context.new_password` هو **كلمة المرور الجديدة بنصها الصريح**، مناسب للمقارنة مع قوائم كلمات المرور الضعيفة / المسربة؛ وانتبه ألا تكتبها الإضافة في السجلات. فحوصات الطول وتأكيد كلمة المرور وكلمة المرور القديمة كلها تجري قبل ذلك في النواة؛ ما يعترضه الخطاف هو حالة «اجتاز الفحص لكن السياسة لا تسمح».

`recovery.submit.pre` يُطلق قبل كتابة طلب الاسترداد في قاعدة البيانات وإرسال الإشعار، و`context` يحمل `user_id` و`username` و`account_email` و`contact_email` و`description` و`birth_match` / `gender_match` و`attachments` و`ip` و`user_agent`. عند الاعتراض تعود الصفحة إلى نموذج الطلب مع الاحتفاظ بالمحتوى المُدخل، ولا يُنشأ تذكرة.

`recovery.review.pre` يُطلق قبل موافقة المشرف / رفضه / إعادة إرسال رابط الاسترداد، و`context.action` هو `approve` / `reject` / `resend`، مع إعطاء `request` (سجل التذكرة) و`user` (سجل الحساب) و`admin_id` و`admin_username` و`note`. مناسب لسياسات مثل «التذاكر عالية الخطورة تتطلب مراجعة شخصين».

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理员重置不走普通用户的密码策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '这个密码出现在泄露库里，换一个',
    ];
}
```

## التحقق الإنساني-الآلي: `auth.human_check`

إذا أراد الموقع استخدام حلول مثل PoW أو تحديات طرف ثالث بدل رمز التحقق الحسابي الأساسي، فاستخدم هذا filter:

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不显示验证码
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已经通过，跳过验证码
    }

    return $check;
}
```

- `required`: هل نحتاج رمز تحقق هذه المرة؛ عند `false` لا تعرض الصفحة حقل الإدخال.
- `verified`: الإضافة أكملت التحقق الإنساني-الآلي؛ عند `true` لا تتحقق النواة من الرمز بعد الآن.
- `context.page` هو `login` / `register`، و`context.stage` هو `render` (عرض الصفحة) / `verify` (عند الإرسال).
- القيمة الافتراضية هي سلوك النواة الأصلي: الدخول يُقرر حسب تكرار IP، والتسجيل يتطلب دائمًا. أي قيمة غير مصفوفة أو استثناء تُعامل بالقيمة الافتراضية.

## SEO ورؤوس الاستجابة

### `meta.robots`: التحكم في noindex

يُرجع مصفوفة توجيهات. تخطيط لوحة الإدارة بالفعل `noindex, nofollow` افتراضيًا؛ أما الصفحات الأخرى فيمكن تحديد ذلك حسب المسار:

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

التوجيهات تُجمع في `<meta name="robots" content="noindex, nofollow">`، والمصفوفة الفارغة تعني عدم إخراج هذا السطر. `meta.tags` يمكنه أيضًا تعديل `robots`، لكن `meta.robots` أوضح، ويفضَّل استخدامه عند التحديد حسب المسار.

### `http.headers`: رؤوس استجابة مثل CSP وHSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` هو `view` / `json` / `redirect`. مصفوفة القيم تُرسل رؤوسًا متعددة بنفس الاسم؛ وستُحذف الأسطر الجديدة في أسماء الرؤوس وقيمها.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): قبل إخراج HTML الكامل للصفحة، مناسب لحقن سكربتات التحليلات أو تعديل الروابط بشكل موحد.
- `robots.txt` (`body`): يُرجع النص الكامل، ويمكن إلحاق `Disallow`.
- `sitemap.xml` (`xml`): يُرجع XML الكامل.

## دورة حياة الطلب

هذه الخطافات لا تهتم بوظيفة محددة؛ تعطي مفاصل **الطلب نفسه**:

| الخطاف | النوع | المعاملات | الاستخدام |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | قبل مطابقة التوجيه؛ إعادة `false` تعني أنك أخرجت الاستجابة بالفعل، فلا تطابق بعد |
| `route.not_found` | run | `method, path` | قبل عدم مطابقة أي توجيه و404 الموحدة؛ إعادة `false` تعني أنك عالجتها |
| `api.request` | filter | `params` | بعد دمج معاملات `/nomen-api` وقبل التحقق؛ يمكن تعديل المعاملات |
| `api.response` | filter | `data` | قبل ترميز الاستجابة العادية لـ `/nomen-api` |

`request.before` مناسب لصفحات الصيانة واعتراض IP وتحويل الموقع كاملًا؛ و`route.not_found` مناسب للروابط الدائمة المخصصة وتحويل العناوين القديمة. عندما يُعيد الاثنان `false`، **يجب عليك إرسال الاستجابة بنفسك** (`Response::redirect()` / `Response::view()` / `echo` كلها صالحة)، وإلا سيرى الزائر 200 فارغًا.

## إشعارات تغيير الحساب

`user.password.changed` (`userId, source`) و`user.email.changed` (`userId, oldEmail, newEmail`) و`user.profile.changed` (`userId, profile, before`) و`user.avatar.changed` (`userId, oldAvatar, newAvatar`) و`user.deleted` (`userId, username, email`) تُطلق بعد نجاح الإجراء المقابل. `source` هو `settings` / `recovery` / `email_code`، ويُستخدم عند الحاجة إلى تمييز مصدر تغيير كلمة المرور. خطاف الصورة الرمزية يعطي اسم الملف، دون بادئة `/assets/avatars/`. هذه الخطافات تعمل بعد الكتابة في قاعدة البيانات، وخطاف حذف الحساب قبل الحذف.

## خطافات الإضافة نفسها

يمكن للإضافة أيضًا فتح خطافات خاصة بها لتربطها إضافات أخرى. أعلن عنها أولًا في `plugin.json`:

```json
{
    "provides": {
        "bookmarks.saved": "书签保存之后",
        "bookmarks.page.rendered": {
            "description": "书签页正文渲染完之后",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

كتابة القيمة سلسلةً تعني وصفًا واحدًا؛ وكتابتها كائنًا تسمح بإضافة `type` (`run` / `filter`) و`args` و`since`.

القواعد:

- يجب أن يبدأ اسم الخطاف بـ slug الإضافة ونقطة (`bookmarks.`)؛ النواة تسجل رسالة في السجل للأسماء غير المطابقة وتتجاوزها.
- الإعلان مجرد تسجيل؛ الإطلاق الفعلي ما زال بنداء `Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- يمكن أيضًا التسجيل بالكود داخل `boot`، والنتيجة نفسها:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- الإضافات الأخرى تشترك فيها كخطاف عادي، سواء في مقطع `hooks` من البيان أو داخل `boot`.
- `php bin/nomen hooks` يسرد كتالوج خطافات النواة (الأنواع والمعاملات) والمستمعين **في وقت التشغيل** والخطافات التي أعلنتها الإضافات وأيها مهمل؛ و`php bin/nomen hooks bookmarks.saved` يعرض نوع خطاف واحد ومعاملاته ومستمعيه. كتالوج النواة يقدمه `src/HookCatalog.php`، وdocgen يولده من `hooks.json`، وCI يتحقق مما إذا كان قديمًا.

### إعادة التسمية والإهمال: `Hooks::alias()`

عندما تريد تغيير اسم خطاف، لا تحذف الاسم القديم مباشرة — فالإضافات القديمة ستتعطل بصمت. أضف اسمًا مستعارًا:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

يعمل في الاتجاهين: عند إطلاق الاسم الجديد يعمل المستمعون القدامى، وعند إطلاق الاسم القديم يعمل المستمعون الجدد أيضًا؛ وأول استخدام للاسم القديم يكتب رسالة إهمال في `error_log`. **يجب أن تبقى المعاملات متوافقة**؛ الاسم المستعار يغير الاسم فقط، لا ترتيب المعاملات أو معناها.

## جميع الخطافات

القائمة الكاملة المجمعة حسب النطاق (النوع والمعاملات والتوقيت وملف الإطلاق) في [مرجع الخطافات](../hooks/index.nomen). تلك القائمة مولّدة، وإذا حُذف خطاف من الكود دون تحديث الوثيقة سيُعلم CI بخطأ.

## تصحيح الأخطاء

تأكد أولًا من تحميل الإضافة:

```bash
php bin/nomen plugins list
```

ثم انظر هل سُجِّل الخطاف. أسرع طريقة هي كتابة سطر مؤقت في أول سطر من استدعائك:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` يكتب في سجل أخطاء الخادم، ولا يظهر على الصفحة. تذكر حذفه بعد انتهاء التصحيح.

إذا لم يعمل خطاف على صفحة تُعرض عبر Vue، فميّز أولًا مسار العرض: `auth.notice` يعمل في المسارين معًا، ومجموعة `admin.*` تؤثر فقط على البيانات التي يُرجعها `/api/admin/*`؛ قد يجعلك التخزين المؤقت أو حالة الواجهة الأمامية على الصفحة تظن أنه لم يعمل.
