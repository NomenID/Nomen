<h1>نظرة عامة على الإعدادات</h1>

تتكون الإعدادات من ثلاث طبقات، من الأعلى أولوية إلى الأقل:

```
.env  →  config/installed.php  →  القيم الحرفية في config/*.php
```

تقرأ ملفات مثل `config/app.php` ملف `.env` أولاً، ثم `installed.php` إذا لم يوجد، وإلا فتُستخدم القيم الافتراضية المكتوبة في الملف. ما تُغيّره في صفحة «الإعدادات» في لوحة الإدارة يُحفظ في جدول `site_settings` بقاعدة البيانات، وأولويته **أعلى** من الطبقات الثلاث السابقة (إنه تجاوز في وقت التشغيل).

## ما الذي تديره المواضع الثلاثة

| الموضع | من يعدّله | هل يدخل git |
| --- | --- | --- |
| `.env` | التشغيل (العمليات)، يدوياً | لا (`.gitignore` يمنعه) |
| `config/installed.php` | يُنشئه المثبّت، ثم يُعدَّل يدوياً | لا (مُستبعد أثناء النشر) |
| `config/*.php` | المطوّرون / مدير الموقع يعدّلون القيم الافتراضية | نعم |
| `config/autoupdate.php` | مدير الموقع يهيئ مصدر التحديث / النسخ الاحتياطي / الجدول | يدخل القالب، ويُحتفظ بإصدار الموقع المعدَّل عند الترقية |
| `config/passwords.php` | خوارزمية تجزئة كلمات المرور / المعاملات / سياسة الترقية | يدخل القالب، ويُحتفظ بإصدار الموقع المعدَّل عند الترقية |
| «الإعدادات» في لوحة الإدارة | مدير الموقع | يدخل قاعدة البيانات |

**استبعد `config/installed.php` و`.env` عند الترقية**، وإلا فالأمر أشبه بإعادة التثبيت؛ والمواقع التي عدّلت `config/autoupdate.php` تستبعده أيضاً (التحديث التلقائي لا يغطيه بنفسه).

ملفات الإعداد الاختيارية (`genders.php`، `countries.php`، `consent-age*.php`، `email-policy.php`، `identity-providers.php`، `plugins.php`، `skins.php`، `brand.php`، `autoupdate.php`، `passwords.php`، `assets.php`) **تستخدم القيم الافتراضية المدمجة عند غيابها** دون أي خطأ؛ ويظل `config/app.php` (الذي يتضمن اتصال قاعدة البيانات) و`installed.php` إلزاميين.

## تعديل محلي للموقع: `config/NomenModification.php`

عندما لا تريد كتابة إضافة لتغيير صغير، ضع الكود في هذا الملف. يُنفَّذ بعد تحميل الإضافات، ويمكنك استخدام `Nomen\Src\Hooks::add()` و`Nomen\Src\Nav::add()` مباشرة — استخدام الخطافات والتنقل مماثل تماماً لما في الإضافات. الترقية لا تغطيه (يحتفظ بإصدار الموقع مثل بقية ملفات `config/*.php`).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

تُسجَّل عناصر التنقل قبل تنقل النواة؛ العناصر التي تحمل نفس اسم عناصر النواة تتولّاها النواة. لتغيير نص / ظهور عناصر تنقل النواة، استخدم خطاف `nav.items`. يُنفَّذ هذا الملف في وقت مبكر من الطلب، فلا تضع فيه أي مخرجات أو أعمالاً ثقيلة أو منطقاً يعتمد على حالة تسجيل الدخول.

## نطاق خارجي لموارد الرفع

الصور الرمزية وأيقونات التطبيقات وتسجيل الدخول ومرفقات استعادة الحساب تستخدم افتراضيًا `/assets/...` في هذا الموقع. لجعل المتصفحات تحمّل هذه الملفات من نطاق آخر، اضبطه في `config/assets.php`:

```php
return [
    'base_url' => 'https://static.example.com',
    'types' => [
        // 'avatars' => 'https://avatars.example.com/u',
    ],
];
```

`base_url` يغيّر النطاق فقط ويحتفظ بمسار `/assets/<type>/...`؛ أما `types` فيستبدل البادئة كاملة لنوع واحد (وإلا يُستخدم `base_url`). لا يغيّر Nomen سوى الروابط التي يُخرجها؛ **تبقى الملفات على هذا الموقع**: عليك أنت انسخ المجلدات المقابلة تحت `public/assets/` أو اعكسها أو زامنها إلى ذلك النطاق، بما يشمل الملفات الجديدة، وإلا ستعيد 404. يُفضّل استخدام HTTPS للنطاق الخارجي: سياسة CSP الافتراضية `img-src` تسمح فقط بـ `https:`؛ وسيمنع المتصفح نطاق http عند التبديل إلى enforce. تبقى الصور الرمزية التي هي أصلًا روابط `http(s)://` كما هي ولا تستخدم النطاق الخارجي. يمكن للإضافات تعديل الروابط عبر خطافات `asset.*`؛ راجع مرجع الخطافات.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<64 حرفًا عشوائيًا>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<كلمة المرور>
# استخدم هذا السطر مع SQLite، واجعل driver يساوي sqlite
# DB_PATH=database/nomen.sqlite

REDIS_HOST=127.0.0.1
REDIS_PORT=6379
REDIS_DB=0
REDIS_PASSWORD=

BRAND_NAME=Example
BRAND_LOGO=/assets/brand/icon.svg
BRAND_COPYRIGHT=© 2026 Example
BRAND_PRIVACY_URL=https://example.com/privacy
BRAND_SUPPORT_NAME=Support
BRAND_SUPPORT_EMAIL=support@example.com

SMTP_HOST=smtp.example.com
SMTP_PORT=587
SMTP_USERNAME=noreply@example.com
SMTP_PASSWORD=<كلمة المرور>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**لا مشكلة إذا كان `.env` بصيغة CRLF** (يُقتطع أثناء التحليل)، لكن لا تضع مسافات خارج علامات الاقتباس في القيم.

## installed.php

ما يكتبه المثبّت تقريباً:

```php
<?php
return [
    'db'    => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 3306,
                'name' => 'nomen', 'user' => 'nomen', 'pass' => '...'],
    'redis' => ['host' => '127.0.0.1', 'port' => 6379, 'db' => 0, 'password' => ''],
    'app'   => [
        'name'             => 'Example',
        'base_url'         => 'https://id.example.com',
        'language_default' => 'zh-hans',
        'language_allow_switch' => true,
        'pretty_urls'      => true,
        'logo'             => '/assets/brand/icon.svg',
        'copyright'        => '© 2026 Example',
        'features'         => ['guardians' => false, 'country' => false],
    ],
    'pepper' => '<64 حرفًا عشوائيًا>',
    'secret' => '<عشوائي>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

بعض المفاتيح التي يسهل إغفالها:

| المفتاح | الشرح |
| --- | --- |
| `app.base_url` | canonical و`redirect_uri` الخاص بـ OAuth وروابط البريد تستخدمه كلها — **تغيير النطاق يتطلب تعديله هنا** |
| `app.pretty_urls` | القيمة `false` تستخدم `index.php?page=`؛ فعّله عندما لا تكون العناوين الجميلة مهيأة |
| `app.features` | الميزتان الاختياريتان `guardians` و`country`، مغلقتان افتراضياً |
| `pepper` | يشارك في تجزئة كلمات المرور؛ **لا تغيّره أبداً بعد وجود مستخدمين** |
| `redis.db` | عند تشغيل عدة برامج على نفس Redis، خصّص لكل موقع قاعدة خاصة به |

## config/\*.php

الشرح التفصيلي لكل مفتاح في كل ملف له صفحاته في [مرجع الإعدادات](config/index.nomen). هنا فقط طريقة التغيير:

```php
// config/brand.php: تعديل القيم الافتراضية
'name' => \Nomen\Src\Env::get('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

تعديل القيم الحرفية هنا لا يؤثر إلا في حالة «غياب الطبقتين الأوليين». القيم المضبوطة مسبقاً في لوحة الإدارة لا تُستبدل لاحقاً.

## إعدادات لوحة الإدارة

لوحة الإدارة ← صفحة «الإعدادات»، تُكتب في `site_settings`:

| المفتاح | الشرح |
| --- | --- |
| `security.login_2fa` | سياسة التحقق بخطوتين على مستوى الموقع |
| `cache.backend` | نهاية خلفية للتخزين المؤقت |
| `api.nomen_api` | المفتاح العام لواجهة API الخاصة بالموقع |
| `homepage.*` | نمط الصفحة الرئيسية والعنوان والأزرار والروابط |
| `login.method_*` | مفاتيح طرق تسجيل الدخول الخمس |
| `security.2fa_method_*` | مفاتيح طرق التحقق بخطوتين (`oauth_<slug>` يقابل مزوّدي الطرف الثالث) |

تغييرات لوحة الإدارة تسري **فوراً** (يقرأ الطلب التالي قاعدة البيانات)؛ لا حاجة لإعادة تحميل PHP.

## متى تسري التغييرات

| ما الذي تغيّر | كيفية السريان |
| --- | --- |
| `.env` / `config/*.php` | الطلب التالي. مع تفعيل opcache وتعطيل التحقق من الطابع الزمني، أعد تحميل PHP-FPM |
| إعدادات لوحة الإدارة | الطلب التالي |
| الواجهة الأمامية `frontend/` | أعد البناء (`npm run build`)؛ لا حاجة لأي شيء عند النشر من حزمة الإصدار |
| سمة / إضافة | الطلب التالي |
| nginx | مرر `nginx -t` أولاً، ثم `reload` |

## التحقق من سريان الإعداد

```bash
# الإصدار الذي يعمل فعلياً على هذا الموقع
curl -s https://your-site.example/api/version

# مصدر الإصدارات الرسمي (إضافة official؛ يوجَد فقط في الموقع الرسمي)
curl -s https://nomenid.org/official-api/releases/latest

# صفحة الإصدار تعرض اسم الموقع والسمة واللغة
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

عندما يمنع إعداد خاطئ الموقع من الإقلاع، فعّل `APP_DEBUG=1` مؤقتاً (**أغلقه فور الانتهاء من التحقق**) لترى أي ملف وأي سطر بالضبط.

## مطبات

- **عدّلت `config/app.php` ولم يسري التغيير**: يوجد مفتاح بنفس الاسم في `.env` أو `installed.php` بأولوية أعلى.
- **غيّرت النطاق في nginx فقط**: `base_url` لم يتغير، فتبقى عمليات رد تسجيل الدخول وروابط البريد على النطاق القديم.
- **`config('app.pepper')` لا يُرجع شيئاً**: ملفات الإعداد تُستدعى كاملة عبر `require`؛ اقرأ المفاتيح بـ `$config['pepper']`.
- **تم استبدال `installed.php` بحزمة ترقية**: الأمر إعادة تثبيت — لا يتصل بقاعدة البيانات ويتغير `pepper`.

## قائمة التحقق

- [ ] `.env` و`installed.php` كلاهما في النسخ الاحتياطية
- [ ] `base_url` مطابق للعنوان الفعلي (يشمل https)
- [ ] `APP_PEPPER` محفوظ في مكان آمن
- [ ] `APP_DEBUG` مغلق في بيئة الإنتاج
- [ ] بعد تعديل الإعداد، تحققت عبر `/api/version`
