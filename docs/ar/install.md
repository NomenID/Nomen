<h1>التثبيت</h1>

طريقتان للتثبيت: معالج الويب (موصى به) وسطر الأوامر. بعد التثبيت هناك بضعة أمور إلزامية؛ تخطّيها يترك مشاكل خفية.

## المتطلبات

| العنصر | المتطلب | أمر الفحص |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| الامتدادات | `openssl` أو `mbstring` أو `pdo_mysql` أو `pdo_sqlite` | `php -m` |
| امتدادات اختيارية | `gd` و`fileinfo` و`curl` و`redis` | كما سبق |
| قاعدة البيانات | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| خادم الويب | nginx (Apache صالح أيضًا؛ الأمثلة مكتوبة لـ nginx) | — |

الامتدادات الاختيارية المفقودة تؤدي إلى **تخفيض** وليس خطأ: بدون `gd` يصبح رفع الصورة الرمزية حقل رابط؛ بدون `fileinfo` يحسم امتداد الملف؛ بدون `redis` تعود الجلسات والكاش إلى الملفات. `php bin/nomen doctor` يعرض ما هو متاح حاليًا.

Argon2 اختياري أيضًا: عندما لا يكون PHP مبنيًا مع Argon2، تتحول كلمات المرور تلقائيًا إلى bcrypt، مع سطر `[SECURITY] تم تخفيض إعدادات تجزئة كلمات المرور` في السجل. على الخوادم ذات الذاكرة المحدودة يمكنك ضبط `memory_cost` إلى 19456 (19 ميبيبايت) في `config/passwords.php` والاستمرار في استخدام Argon2id.

## 1. وضع الملفات

```bash
cd /www/wwwroot
unzip nomen-<version>.zip -d nomenid
```

**وجّه جذر الويب إلى `public/`، وليس إلى جذر المشروع.** إذا وجهته خطأً، يصبح كل من `config/` و`data/` قابلين للتنزيل.

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

بدون `try_files` لا يفتح إلا الصفحة الرئيسية؛ بدون `/plugin-assets/` تختفي كل أنماط الإضافات؛ بدون `/.well-known/` يعيد مستند اكتشاف OIDC خطأ 404.

## 2. الصلاحيات

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

الملفات المستخرجة من حزمة الإصدار تكون غالبًا 666؛ **يجب أن تكون 644**، وإلا فلن تستطع اللوحة والبرامج النصية تعديلها وقد تُعامل كملفات قابلة للتنفيذ.

## 3. تشغيل معالج التثبيت

افتح جذر الموقع في المتصفح؛ سيعيد توجيه 302 إلى `/nomen-install/`. الخطوات:

1. **فحص البيئة**: الامتدادات، صلاحيات الكتابة في الدلائل، إصدار PHP. أصلح ما يظهر بالأحمر أولًا.
1. **قاعدة البيانات**: أدخل المضيف واسم القاعدة والحساب وكلمة المرور. **استخدم حسابًا مخصصًا لهذه القاعدة، وليس root**.
1. **معلومات الموقع**: اسم الموقع، العنوان (يبدأ بـ `https://`، دون شرطة مائلة في النهاية)، اللغة الافتراضية، وهل يُسمح بتغيير اللغة. تتضمن هذه الخطوة أيضًا مفتاح «العناوين القصيرة» — أطفئه إذا لم يكن الخادم يملك إعادة كتابة عناوين.
1. **المشرف**: الحساب، البريد الإلكتروني، كلمة المرور.
1. **الامتدادات**: حدد الإضافات التي تريد تفعيلها.
1. **البريد**: SMTP. يمكن تركه فارغًا وإكماله لاحقًا في لوحة الإدارة.
1. **التأكيد**: راجع كل شيء ثم انقر على تثبيت.

بعد التثبيت، احذف أو أعد تسمية `public/nomen-install/` (اختياري، لكنه موصى به للمواقع العامة).

## 4. إلزامي بعد التثبيت

### 1. تعيين pepper

```env
APP_PEPPER=<64 حرفًا عشوائيًا>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**بمجرد وجود مستخدمين، لا يجوز تغيير pepper أبدًا**: فهو يدخل في كل تجزئة كلمة مرور — تغييره يقفل الجميع خارجًا بلا عودة. المثبت يولد واحدًا، لكن **عند ترحيل موقع قديم من برنامج آخر، تأكد من ضبطه**. إذا لم يكن مضبوطًا، يظهر في سجل الأخطاء `[SECURITY] APP_PEPPER غير مضبوط`.

### 2. إيقاف التصحيح

```env
APP_DEBUG=0
```

### 3. إعداد SMTP

يعمل بدونه أيضًا، فقط لا يرسل شيئًا (تفعيل التسجيل واستعادة كلمة المرور والإشعارات كلها تُتجاوز بصمت).

### 4. راجع كل شيء

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://mawqik.example/api/version
```

`doctor` يبلغ عن اتصال قاعدة البيانات وصلاحيات الدلائل وpepper والامتدادات الاختيارية.

إضافات مثل GeoIP والبحث تحتاج تبعيات إضافية (geoip2 / mmdb، محرك بحث خارجي)؛ تعمل بدونها، مع وظائف في وضع خامل فقط؛ طريقة تثبيتها في [الإضافات الرسمية](plugins/index.nomen).

## 5. التثبيت عبر سطر الأوامر

لا تريد معالج الويب:

```bash
php bin/nomen install
```

يسأل نفس الأسئلة بشكل تفاعلي. مناسب للنشر عبر البرمجة النصية؛ وبعده تنطبق نفس الأمور الأربعة أعلاه.

## 6. الترقية

منذ 1.9.1 يُنصح باستخدام `bin/nomen deploy`: يشارك قواعد التحديث التلقائي — محاكاة أولًا، ثم بعد التأكيد نسخ احتياطي تلقائي، وتجاوز ملفات الموقع الخاصة، وتشغيل عمليات الترحيل.

```bash
php bin/nomen deploy /tmp/nomen-<version>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<version>.zip
```

الاستبدال اليدوي:

```bash
# 1. النسخ الاحتياطي
mysqldump --single-transaction -u<المستخدم> -p <القاعدة> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. استبدل الملفات، باستثناء هذه
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini (مقفل بـ chattr +i)
#    config/autoupdate.php (إذا عدلت مصدر التحديث / النسخ الاحتياطية / الجدولة)
#
#    قائمتا enabled في plugins.php وskins.php هما إعداد للموقع، وليستا قوالب من الحزمة —
#    استبدالهما من الحزمة يعيد إضافاتك / أسطحك المفعّلة إلى الافتراضي.

# 3. الترحيل
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. التحقق
curl -s https://mawqik.example/api/version
```

يمكن للموقع أيضًا أن يشغل [التحديث التلقائي](ops/auto-update.nomen) بنفسه: ينسخ قاعدة البيانات والملفات أولًا، ثم يستبدل ويرحّل ويعيد الزيارة.

تفاصيل الترقية و«ما يُعدّ تغييرًا كاسرًا للتوافق» في [التوافق والترقيات](internals/compatibility.nomen).

## 7. تشغيل نسخة محليًا

يعمل دون nginx؛ خادم PHP المدمج يكفي:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` يحاكي `try_files` الخاص بـ nginx:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// خادم PHP المدمج يضع SCRIPT_NAME على المسار المطلوب نفسه للعناوين ذات الامتداد؛
// تحت nginx الحقيقي يكون /index.php. بدون هذا التصحيح، يعيد /plugin-assets/*.css و/sitemap.xml خطأ 404.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## استكشاف الأخطاء

| العرض | السبب |
| --- | --- |
| كل الصفحات 404، ولا يفتح إلا الرئيسية | `try_files` مفقود |
| عناوين الدلائل (`/w/`) تعيد 404 | `try_files` ينقصه `$uri/` |
| كل أنماط الإضافات تختفي والصفحات تفتح | في vhost قاعدة `location ~ .*\.(js\|css)?$` تسبق PHP؛ أضف `^~ /plugin-assets/` |
| خطأ 500 مع `[nomen] [xxxxxxxx]` في السجل | ابحث في سجل الأخطاء بهذا الرقم |
| يعيد التوجيه دائمًا إلى `/nomen-install/` | لم يُنشأ `config/installed.php`؛ التثبيت لم يكتمل |
| لا أحد يستطيع تسجيل الدخول | تغيّر pepper، أو أن القاعدة و`installed.php` غير متطابقين |
| الصينية تتحول إلى علامات استفهام | اتصال القاعدة ليس utf8mb4 |

## قائمة التحقق

- [ ] الجذر يشير إلى `public/`
- [ ] `try_files` يحوي `$uri/`؛ و`/plugin-assets/` و`/.well-known/` تمر
- [ ] مالك الملفات `www:www`، 644؛ الدلائل القابلة للكتابة 775
- [ ] `APP_PEPPER` قيمة عشوائية مخزنة في مكان آمن
- [ ] `APP_DEBUG` مطفأ
- [ ] SMTP مضبوط (أو قرار صريح بعدم إرسال البريد)
- [ ] `/api/version` يستجيب
- [ ] سكربت النسخ الاحتياطي مجدول
