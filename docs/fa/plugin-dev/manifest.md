<h1>فیلدهای مانیفست</h1>

`plugin.json` یک JSON سختگیرانه است (نمیتوان نظر `//` نوشت — یک خط اضافه کافی است تا کل افزونه بارگذاری نشود). حداقل به `name`، `version` و حداقل یکی از `autoload` / `boot` نیاز دارید؛ بقیه را در صورت نیاز اضافه کنید.

مانیفست قالب (skeleton):

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## نمای کلی فیلدها

| فیلد | نوع | توضیح |
| --- | --- | --- |
| `name` | رشته | نام نمایشی، در `/special/version` فهرست میشود |
| `version` | رشته | شماره نسخه خود افزونه، ربطی به نسخه هسته ندارد |
| `description` | رشته | **آن را بهصورت جمله منبع انگلیسی بنویسید**؛ هنگام رندر از `t()` میگذرد؛ ترجمهها در `i18n/<زبان>.json` |
| `license` | رشته | شناسه SPDX، مانند `Apache-2.0`، `GPL-3.0-only` |
| `author` | آرایه | نام نویسنده، یک یا چند نام |
| `homepage` | رشته | آدرس صفحه معرفی افزونه، از `/special/version` به آن پیوند داده میشود |
| `requires.Nomen` | رشته | محدودیت نسخه مانند `>=1.2.0`، `>=1.5`؛ اگر برآورده نشود کل افزونه رد میشود |
| `requires.php` | آرایه | افزونههای PHP مورد نیاز؛ اگر یکی نباشد رد میشود، مانند `["curl", "fileinfo"]` |
| `autoload` | شیء | PSR-4: پیشوند فضای نام ← دایرکتوری، نسبت به ریشه افزونه |
| `boot` | آرایه | `[کلاس، متد]`، پس از پایان همه ثبتها یک بار صدا زده میشود |
| `hooks` | شیء | نام رویداد ← بازخوانی (callback)، ببینید [هوکها](hooks.nomen) |
| `nomenCode` | شیء | ثبت تگها / توابع / دستورهای NomenCode در مانیفست |
| `provides` | شیء | هوکهایی که خودتان صادر میکنید ← توضیح؛ باید با slug افزونه بهعلاوه یک نقطه شروع شوند؛ ببینید [هوکهای خودتان](hooks.md#هوکهای-خودتان) |
| `specialPages` | شیء | صفحات `/special/<slug>` |
| `adminPages` | شیء | صفحات `/admin/<slug>` |
| `mounts` | شیء | اعلان نقاط اتصال عمومی؛ صفحه «نقاط اتصال افزونهها» در پنل مدیریت مسیرها را نشان میدهد و تغییر میدهد |
| `requires.plugins` | شیء | افزونههای دیگری که به آنها وابسته هستید؛ ترتیب بارگذاری را تعیین میکنند؛ نبودشان یعنی بارگذاری نمیشود |
| `requires.message` | رشته | پیشنیازها را با NomenCode توضیح دهید؛ بدون آن پنل مدیریت بهصورت خودکار از روی وابستگیها وضعیت را فهرست میکند |
| `permissions` | شیء | اعلان تواناییها (ability) و اعطای مجوزهای پیشفرض |
| `settings` | شیء | اعلان فیلدهای تنظیمات؛ هسته اعتبارسنجی و ذخیره را بر عهده دارد |
| `assets` | شیء | اعلان استایلها / اسکریپتها بههمراه وابستگیها و شرایط صفحات |
| `schedule` | شیء | اعلان کارهای زمانبندیشده |
| `lifecycle` | شیء | بازخوانیهای فعالسازی / غیرفعالسازی / ارتقا / حذف نصب |

## دو نوع requires

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

مقایسه نسخه از `version_compare` در PHP استفاده میکند؛ همه شکلهای `>=`، `<` و `^` پذیرفته میشوند. در شمارههای نسخه quick-build (`1.5.0+qb.20261112`) قبل از مقایسه بخش بعد از `+` حذف میشود، پس توسعه در برابر نسخه qb نیازی به تغییر محدودیتها ندارد.

**برآورده نشدن نیازمندی صفحه خطا تولید نمیکند** — فقط یک خط در `error_log`، و `php bin/nomen plugins list` `فعال نیست` یا `فعال شده اما بارگذاری ناموفق` نشان میدهد. اگر نمیدانید چرا افزونهای واکنش نشان نمیدهد، از اینجا شروع کنید.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

پیشوند باید به `\\` ختم شود (بکاسلش escapeشده در JSON). کلاس `Nomen\Plugin\Example\Hooks` با `src/Hooks.php` متناظر است. نام فایل و نام کلاس باید دقیقاً یکسان باشند، حتی از نظر حروف بزرگ و کوچک — لینوکس به بزرگی و کوچکی حروف حساس است و تستهای حروف کوچک روی ویندوز گولزنندهاند.

یک افزونه میتواند چند پیشوند ثبت کند، یا افزونهای بنویسد که اصلاً به دایرکتوری `src/` نیاز ندارد (توابع هوک خالص که داخل `boot` نوشته میشوند).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

ترتیب ثبت: `autoload` ← `hooks` ← `provides` (فقط ثبت) ← `specialPages` ← `adminPages` ← `mounts` ← **`boot`**. پس `boot` میتواند مستقیم از همه چیزهای ثبتشده استفاده کند، اما کد داخل هوکها نمیتواند فرض کند `boot` اجرا شده است (آخر از همه اجرا میشود).

`boot` برای اینها مناسب است: ثبت مسیرها (`Plugins::route()`)، ثبت صفحات مدیریت (`Admin::page()`)، ثبت دستورها (`Plugins::command()`)، ثبت درایورهای کش (`Cache::registerDriver()`).

نامناسب برای: کوئری دیتابیس، ارسال ایمیل، نوشتن لاگ. `boot` در هر درخواست اجرا میشود.

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- آدرس `/special/<slug>` است؛ slug همان کلید اینجاست.
- `title` بهصورت جمله منبع انگلیسی نوشته میشود و هنگام رندر از `t()` میگذرد.
- `access` می‌تواند `public`، `auth`، `admin` یا `can:bookmarks.manage` باشد (برای چند مورد `can:a|b` نوشته می‌شود). `admin` مستلزم ورود و مدیر بودن است؛ `can:` مستلزم ورود و داشتن آن توانایی است؛ در غیر این صورت 302 به صفحهٔ ورود یا 403.
- `handler` یک رشته HTML برمیگرداند؛ هسته آن را داخل پوسته صفحه ویژه قرار میدهد (`templates/special.php`).

جزئیات در [صفحهها و مسیرها](pages-and-routes.nomen).

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` اگر رشته باشد متن منو است؛ اگر `false` باشد صفحه وارد منو نمیشود (فقط مستقیم از `/admin/<slug>` در دسترس است).
- `ability` توانایی لازم برای دیدن صفحه و فراخوانی APIهای داده است؛ اگر نوشته نشود فقط `admin.access` لازم است. منوها، APIهای صفحه و کنترلرها بر اساس آن مهار می‌شوند.
- `group` نام گروه نوار کناری است؛ ننویسید تا صفحه کنار صفحات هسته تخت بماند.
- هرچه `order` کوچکتر باشد، جلوتر میآید.

جزئیات در [صفحههای مدیریت](admin-pages.nomen).

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

نقطه اتصال یک **اعلان ورودی عمومی** است، نه مسیر (route). کارش این است: صفحه «نقاط اتصال افزونهها» در پنل مدیریت فهرست میکند افزونه کدام آدرس را گرفته و صاحب سایت میتواند مسیر را تغییر دهد؛ پس از تغییر در `config/plugins/<slug>.json` نوشته میشود و افزونه با `Plugins::config()` دوباره آن را میخواند.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');
```

مسیرهای واقعی همچنان باید در `boot` با `Plugins::route()` ثبت شوند و مسیر از `mountUrl()` گرفته شود — هاردکد نکنید.

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- هنگام راهاندازی بر اساس این جدول مرتب میشود؛ افزونههای وابسته اول بارگذاری میشوند.
- وابستگیای که نصب نشده، فعال نشده یا نسخهاش برآورده نمیشود یعنی: **این افزونه اصلاً بارگذاری نمیشود**؛ دلیل در `error_log` و `plugins list` دیده میشود.
- شکل محدودیت مثل `requires.Nomen`: `>=1.4`، `^1.4`، `~1.4.2`؛ رشته خالی یعنی هر نسخهای.
- یکپارچهسازیهایی که «اگر بود استفاده میشود، نبود هم خوب کار میکند» اینجا نمیروند؛ با `class_exists` / هوکها تصمیم بگیرید.

## requires.message

اختیاری، یک تکه NomenCode که توضیح میدهد چرا این افزونهها لازم هستند. صفحه `/special/plugins` پنل مدیریت آن را بهصورت متن توصیفی رندر میکند؛ اگر ننویسید: با وابستگی برچسبهای وضعیت فهرست میشوند (فعال / نصب نشده / نسخه خیلی قدیمی / بارگذاری ناموفق) و بدون وابستگی «هیچ افزونه پیشنیازی وجود ندارد» نشان داده میشود.

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` بهصورت جمله منبع انگلیسی نوشته میشود و قبل از رندر از `t()` میگذرد؛ برای ترجمه، کل جمله (شامل سینتکس `{}`) را در `i18n/<زبان>.json` خود افزونه کپی کنید. سینتکس در [NomenCode](../nomencode.nomen).

## nomenCode

یک افزونه میتواند بدون دست زدن به هسته، سینتکس NomenCode خودش را ثبت کند. پس از نصب، فعالسازی و اتصال autoload، هسته از این جدول ثبت میکند:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`: `{ref}...{/ref}`، بازخوانی `($inner, $context)`.
- `functions`: `{references}` / `{references:آرگومان|آرگومان}`، بازخوانی `($args, $context)`.
- `directives`: `@cite|...`، مقادیر مانند گزینههای `NomenCode::registerDirective()`؛ برای استفاده بدون قالب `"bare": true` بنویسید.
- بازخوانیای که رشته برمیگرداند بهصورت متن ساده escape میشود؛ برگرداندن `['html' => ...]` عیناً خروجی داده میشود.
- میتوانید مستقیماً در `boot` هم `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` صدا بزنید؛ نتیجه یکسان است. سینتکس در [NomenCode](../nomencode.nomen).

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- نام تواناییها از حروف کوچک، اعداد و نقطه استفاده میکند؛ پیشوند افزونه (`bookmarks.`) توصیه میشود تا با هسته یا افزونههای دیگر تداخل نام نداشته باشد.
- `label` / `description` کلیدهای دیکشنری هستند و هنگام رندر از `t()` میگذرند.
- `defaults` فقط جاهای خالی را پر میکند که کسی تعیین نکرده: قوانین نوشتهشده در پنل مدیریت و `config/permissions.php` هر دو بر آن غلبه میکنند. ارتقای افزونه که مقادیر پیشفرض را تغییر دهد، انتخابهای صاحب سایت را بیسروصدا برنمیگرداند.
- داوری همچنان فقط بر اساس توانایی است: در میدل‌ور مسیر `['can:bookmarks.manage']` بنویسید، یا در کد `Gate::can('bookmarks.manage')`. برای هر یک از توانایی‌ها از `Gate::canAny()` / `Gate::userCanAny()` یا میدل‌ور `can:a|b` استفاده کنید.
- داوری مالکیت در `boot` با `Permissions::register('bookmarks.edit', [...], $checker)` یا مستقیماً با `Permissions::owns()` فراخوانی می‌شود.
- هوک فیلتر `gate.groups` می‌تواند بر اساس منبع بیرونی گروه‌ها را به کاربر اضافه یا حذف کند؛ `permissions.changed` پس از تغییر قواعد، نقش‌ها، گروه‌های سفارشی و عضویت کاربران فعال می‌شود تا کش پاک شود یا با سامانه‌های بیرونی همگام‌سازی صورت گیرد. هر دو فقط در کد افزونهٔ سمت سرور استفاده می‌شوند.

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| کلید | توضیح |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | وقتی مقداری ذخیره نشده استفاده میشود؛ مقدار نامعتبر به پیشفرض نوع برمیگردد و لاگ میشود |
| `label` / `description` | کلیدهای دیکشنری |
| `required` | ارسال مقدار خالی را رد میکند |
| `secret` | در خروجی پنل مدیریت بازتاب داده نمیشود؛ فقط ماسک نشان داده میشود |
| `min` / `max` | بازه فیلدهای عددی |
| `max_length` | طول برش رشتهها |
| `pattern` | عبارت منظمی که رشته باید با آن مطابقت کند، مانند `/^[a-z0-9-]+$/` |
| `options` | مقادیر نامزد برای `enum` |

مقادیر در `config/plugins/<slug>.settings.json` زندگی میکنند، نه در دایرکتوری افزونه، بنابراین ارتقای افزونه آنها را بازنویسی نمیکند. خواندن و نوشتن:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

$data = PluginSettings::export('bookmarks');

$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

از خط فرمان هم میتوان تغییرشان داد:

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- مسیرها نسبت به دایرکتوری `assets/` افزونه است؛ `styles` فقط `.css` میگیرد و `scripts` فقط `.js`.
- `deps` با اشاره به فایل دیگری از همان نوع، ترتیب را تضمین میکند؛ اشتباه تایپی فقط لاگ میشود و منبع گم نمیشود.
- `when` یک کاراکتر عام مسیر است، `*` با هر کاراکتری مطابقت دارد؛ ننویسید یعنی بارگذاری در کل سایت. `/admin*` هم با `/admin` و هم با `/admin/users` مطابقت دارد.
- هرچه `priority` کوچکتر باشد زودتر خروجی میگیرد؛ فقط بین منابعی که رابطه وابستگی ندارند مقایسه میشود.
- میتوانید در `boot` هم با `Plugins::style()` / `Plugins::script()` داینامیک ثبت کنید؛ هر دو ادغام و از تکرار پاک میشوند.

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- شناسه کارهایی که نقطه ندارند بهصورت خودکار پیشوند `<slug>.` میگیرند؛ `every` بر حسب ثانیه است، حداقل 30.
- `daily_at` از `HH:MM` منطقه زمانی سایت استفاده میکند؛ یا این یا `every`.
- کارها در فهرست کارهای صفحه تنظیمات مدیریت دیده میشوند و با `php bin/nomen schedule run` هم اجرا میشوند.
- برای کنترل بیشتر (ثبت داینامیک، افزودن کار شرطی) همچنان میتوان از هوک `schedule.tasks` استفاده کرد.

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- فقط با `php bin/nomen plugins enable/disable/upgrade/uninstall` اجرا میشوند؛ درخواستهای عادی به آنها دست نمیزنند.
- ترتیب: مهاجرتها ← `install` (فقط بار اول) ← `enable`. `enable` یک آرگومان میگیرد که میگوید آیا اولین نصب است.
- `upgrade($from, $to)` فقط وقتی صدا زده میشود که نسخه مانیفست تغییر کرده باشد؛ `$purge` در `uninstall($purge)` یعنی صاحب سایت خواسته تنظیمات سایت پاک شود.
- اگر بازخوانیای استثنا پرتاب کند، فعالسازی / غیرفعالسازی متوقف میشود؛ فهرست `enabled` نوشته نمیشود.
- جزئیات و روش بازگشت در [چرخه عمر](lifecycle.nomen).

## خطاهای رایج

| نشانه | علت |
| --- | --- |
| فهرست افزونهها `فعال شده اما بارگذاری ناموفق` نشان میدهد و لاگ میگوید «قابل صدا زدن نیست» | نام کلاس یا متد در `hooks` اشتباه نوشته شده، یا پیشوند `autoload` با `namespace` هماهنگ نیست |
| تغییرات اثر نمیکند | فایلها هستند اما به `enabled` اضافه نشدهاند؛ یا opcache تازه نشده |
| `plugin.json` `specialPages` را اعلان کرده ولی 404 میدهد | اگر بزرگی و کوچکی حروف کلید درست است، ببینید `handler` قابل صدا زدن هست یا نه؛ slug صفحههای ویژه با حروف کوچک تطبیق داده میشود |
| توضیح در سایت چینی هنوز انگلیسی است | `i18n/zh-hans.json` این مدخل را ندارد؛ کلید `description` خود جمله منبع انگلیسی است |

هنگام خواندن تنظیمات / متغیرهای محیطی، برای کلیدهایی که 0 مقدار معتبر است (مانند حد بالای یک کلید) **از `?:` بهعنوان fallback استفاده نکنید** — در PHP، `"0"` falsy است، پس 0ای که کاربر گذاشته بیسروصدا به پیشفرض برمیگردد و هیچ خطایی دیده نمیشود. برای آرایهها از `??` استفاده کنید و برای متغیرهای محیطی بررسی صریح خالی بودن:

```php
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
