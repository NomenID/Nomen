<h1>نمای کلی پیکربندی</h1>

پیکربندی سه لایه دارد، از بالاترین اولویت به پایین‌ترین:

```
.env  →  config/installed.php  →  مقادیر لفظی در config/*.php
```

فایل‌هایی مانند `config/app.php` ابتدا `.env` را می‌خوانند، سپس `installed.php`، و تنها اگر هیچ‌کدام نباشد از مقادیر پیش‌فرض نوشته‌شده در فایل استفاده می‌کنند. آنچه در صفحهٔ «تنظیمات» پنل مدیریت تغییر می‌دهید در جدول `site_settings` پایگاه داده ذخیره می‌شود و اولویت آن **بالاتر** از سه لایهٔ بالاست (یک بازنویسی در زمان اجرا است).

## هر یک از سه مکان چه چیزی را مدیریت می‌کند

| مکان | چه کسی تغییر می‌دهد | وارد git می‌شود؟ |
| --- | --- | --- |
| `.env` | تیم عملیات، دستی | خیر (`.gitignore` جلویش را می‌گیرد) |
| `config/installed.php` | نصاب می‌سازد، بعد دستی تغییر می‌کند | خیر (هنگام استقرار حذف می‌شود) |
| `config/*.php` | توسعه‌دهندگان / مدیر سایت مقادیر پیش‌فرض را تغییر می‌دهند | بله |
| `config/autoupdate.php` | مدیر سایت منبع به‌روزرسانی / پشتیبان‌گیری / زمان‌بندی را تنظیم می‌کند | قالب بله؛ نسخهٔ تغییرداده‌شدهٔ سایت هنگام ارتقا حفظ می‌شود |
| `config/passwords.php` | الگوریتم هش رمز عبور / پارامترها / سیاست ارتقا | قالب بله؛ نسخهٔ تغییرداده‌شدهٔ سایت هنگام ارتقا حفظ می‌شود |
| «تنظیمات» پنل مدیریت | مدیر سایت | وارد پایگاه داده می‌شود |

**هنگام ارتقا `config/installed.php` و `.env` را حذف کنید**، وگرنه مثل نصب دوباره است؛ سایت‌هایی که `config/autoupdate.php` را تغییر داده‌اند نیز آن را حذف کنند (به‌روزرسانی خودکار خودش آن را بازنویسی نمی‌کند).

فایل‌های پیکربندی اختیاری (`genders.php`، `countries.php`، `consent-age*.php`، `email-policy.php`، `identity-providers.php`، `plugins.php`، `skins.php`، `brand.php`، `autoupdate.php`، `passwords.php`) **در صورت نبود، از مقادیر پیش‌فرض داخلی استفاده می‌کنند** بدون خطا؛ `config/app.php` (شامل اتصال پایگاه داده) و `installed.php` همچنان الزامی هستند.

## تغییرات محلی سایت: `config/NomenModification.php`

وقتی برای یک تغییر کوچک نمی‌خواهید افزونه بنویسید، کد را در این فایل بگذارید. این فایل پس از بارگذاری افزونه‌ها اجرا می‌شود و می‌توانید مستقیماً از `Nomen\Src\Hooks::add()` و `Nomen\Src\Nav::add()` استفاده کنید — هوک‌ها و ناوبری دقیقاً مانند افزونه‌ها کار می‌کنند. ارتقا آن را بازنویسی نمی‌کند (مانند سایر فایل‌های `config/*.php`، نسخهٔ سایت حفظ می‌شود).

```php
use Nomen\Src\Hooks;

Hooks::add('oauth.scopes', static function (array $scopes): array {
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
});
```

موارد ناوبری قبل از ناوبری هسته ثبت می‌شوند؛ مواردی که نامی همسان با موارد هسته دارند توسط هسته گرفته می‌شوند. برای تغییر متن / نمایان بودن یک مورد ناوبری هسته، از هوک `nav.items` استفاده کنید. این فایل در ابتدای درخواست اجرا می‌شود؛ خروجی، کار سنگین یا منطقی که به وضعیت ورود وابسته است در آن نگذارید.

## .env

```env
APP_URL=https://id.example.com
APP_PEPPER=<۶۴ کاراکتر تصادفی>
APP_DEBUG=0
APP_LANGUAGE=zh-hans

DB_DRIVER=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=nomen
DB_USER=nomen
DB_PASS=<رمز عبور>
# برای SQLite از این خط استفاده کنید، driver را sqlite بنویسید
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
SMTP_PASSWORD=<رمز عبور>
SMTP_FROM_EMAIL=noreply@example.com
SMTP_FROM_NAME=Example
SMTP_ENCRYPTION=tls

DEFAULT_SKIN=nomen-2026
FEATURE_GUARDIANS=0
FEATURE_COUNTRY=0
```

**`.env` با CRLF اشکالی ندارد** (هنگام تجزیه trim می‌شود)، اما در مقادیر خارج از علامت نقل‌قول فاصله نگذارید.

## installed.php

آنچه نصاب می‌نویسد، تقریباً:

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
    'pepper' => '<۶۴ کاراکتر تصادفی>',
    'secret' => '<تصادفی>',
    'smtp'   => ['host' => '', 'port' => 587, 'username' => '', 'password' => '',
                 'from_email' => '', 'from_name' => '', 'encryption' => 'tls'],
];
```

چند کلید که به‌راحتی نادیده گرفته می‌شوند:

| کلید | توضیح |
| --- | --- |
| `app.base_url` | canonical، `redirect_uri` اوث و لینک‌های ایمیل همه از آن استفاده می‌کنند — **تغییر دامنه مستلزم تغییر آن در اینجاست** |
| `app.pretty_urls` | مقدار `false` از `index.php?page=` استفاده می‌کند؛ وقتی URLهای زیبا پیکربندی نشده آن را فعال کنید |
| `app.features` | دو ویژگی اختیاری `guardians` / `country`، به‌طور پیش‌فرض غیرفعال |
| `pepper` | در هش کردن رمز عبور شرکت می‌کند؛ **پس از وجود کاربران هرگز آن را تغییر ندهید** |
| `redis.db` | وقتی چند برنامه یک Redis را به اشتراک می‌گذارند، به هر سایت یک پایگاه جداگانه بدهید |

## config/\*.php

توضیح دقیق هر کلید از هر فایل صفحات مخصوص خود را در [مرجع پیکربندی](config/index.nomen) دارد. اینجا فقط نحوهٔ تغییر:

```php
// config/brand.php: تغییر مقادیر پیش‌فرض
'name' => getenv('BRAND_NAME') ?: ($app['name'] ?? 'Nomen'),
```

تغییر مقادیر لفظی در اینجا فقط حالت «هیچ‌کدام از دو لایهٔ اول وجود ندارد» را تحت تأثیر قرار می‌دهد. مقادیری که قبلاً در پنل مدیریت تنظیم شده‌اند به عقب بازنویسی نمی‌شوند.

## تنظیمات پنل مدیریت

پنل مدیریت ← صفحهٔ «تنظیمات»، در `site_settings` نوشته می‌شود:

| کلید | توضیح |
| --- | --- |
| `security.login_2fa` | سیاست تأیید دومرحله‌ای در سطح سایت |
| `cache.backend` | پشتیبان کش |
| `api.nomen_api` | کلید اصلی API سایت |
| `homepage.*` | حالت صفحهٔ اصلی، عنوان، دکمه‌ها، لینک‌ها |
| `login.method_*` | کلیدهای پنج روش ورود |
| `security.2fa_method_*` | کلیدهای روش‌های تأیید دومرحله‌ای (`oauth_<slug>` متناظر با ارائه‌دهندگان ثالث) |

تغییرات پنل مدیریت **فوراً اعمال می‌شود** (درخواست بعدی پایگاه داده را می‌خواند)؛ نیازی به reload کردن PHP نیست.

## چه زمانی تغییرات اعمال می‌شود

| چه چیزی تغییر کرد | چگونه اعمال می‌شود |
| --- | --- |
| `.env` / `config/*.php` | درخواست بعدی. اگر opcache فعال و بررسی برچسب زمانی غیرفعال باشد، PHP-FPM را reload کنید |
| تنظیمات پنل مدیریت | درخواست بعدی |
| فرانت‌اند `frontend/` | دوباره بسازید (`npm run build`)؛ هنگام استقرار از بستهٔ انتشار کاری لازم نیست |
| پوسته / افزونه | درخواست بعدی |
| nginx | اول `nginx -t`، بعد `reload` |

## بررسی اعمال پیکربندی

```bash
# نسخه‌ای که واقعاً روی این سایت اجرا می‌شود
curl -s https://your-site.example/api/version

# منبع انتشار رسمی (افزونهٔ official؛ فقط سایت رسمی دارد)
curl -s https://nomenid.org/official-api/releases/latest

# صفحهٔ نسخه، نام سایت، پوسته و زبان را نشان می‌دهد
curl -s https://your-site.example/special/version | grep -o '<title>[^<]*'
```

وقتی پیکربندی اشتباه مانع راه‌اندازی سایت می‌شود، `APP_DEBUG=1` را موقتاً فعال کنید (**بلافاصله پس از بررسی خاموش کنید**) تا ببینید دقیقاً کدام فایل و کدام خط.

## دام‌ها

- **`config/app.php` را تغییر دادم اما اعمال نشد**: کلیدی هم‌نام در `.env` یا `installed.php` هست (اولویت بالاتر).
- **دامنه را فقط در nginx تغییر دادم**: `base_url` دست‌نخورده، پس کالِبک‌های ورود و لینک‌های ایمیل همه به دامنهٔ قدیمی اشاره می‌کنند.
- **`config('app.pepper')` چیزی برنمی‌گرداند**: فایل‌های پیکربندی کامل با `require` وارد می‌شوند؛ کلیدها را با `$config['pepper']` بخوانید.
- **`installed.php` توسط بستهٔ ارتقا بازنویسی شد**: مثل نصب دوباره است — پایگاه داده وصل نمی‌شود و `pepper` تغییر کرده است.

## فهرست بررسی

- [ ] `.env` و `installed.php` هر دو در پشتیبان‌گیری هستند
- [ ] `base_url` با آدرس واقعی هم‌خوانی دارد (شامل https)
- [ ] `APP_PEPPER` در جای امن ذخیره شده
- [ ] `APP_DEBUG` در محیط تولید غیرفعال است
- [ ] پس از تغییر پیکربندی، با `/api/version` بررسی شده
