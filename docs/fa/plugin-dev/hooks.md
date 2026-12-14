<h1>هوکها</h1>

هوکها دریچههایی هستند که هسته بهصورت فعال باز میکند و دو نوع دارند: `run` یعنی «اتفاقی افتاد، خبر بده» و `filter` یعنی «این مقدار را هنوز میتوانی تغییر دهی».

**اینکه «اجازه عبور داده شود یا نه» در مواردی مانند بررسی رمز عبور، تأیید دو مرحلهای و بازبینی بازیابی همچنان با هسته است**؛ افزونه نمیتواند کاربر را از تأیید معاف کند. وقتی بخواهی بر اساس IP، دستگاه یا سطح ریسک تصمیم بگیری که «این ورود را از همان ابتدا جلویش را بگیریم یا نه»، از `auth.login.pre` / `auth.register.pre` استفاده کن: این هوکها فقط میتوانند اجازه دهند، رد کنند یا یک تأیید انسانی اضافه بخواهند؛ رمز عبور را نمیبینند و نمیتوانند عامل دوم را دور بزنند.

## دو نوع معنا

|  | چه چیزی به بازخوان (callback) میرسد | بازخوان چه برمیگرداند | چه کسی تحت تأثیر قرار میگیرد |
| --- | --- | --- | --- |
| `run` | پارامترهای رویداد | `null` / `true` ادامه میدهد، `false` قطع میکند | فقط بازخوانهای بعدی |
| `filter` | مقدار فعلی + پارامترهای زمینه | `null` تغییری ایجاد نمیکند، هر مقدار دیگر جایگزین میشود | نتیجهای که هسته میگیرد |

بازخوانهای `run` **فقط میتوانند `null`، `true` یا `false` برگردانند**. برگرداندن هر مقدار دیگری مثل آرایه یا رشته، `UnexpectedValueException` پرتاب میکند و کل درخواست 500 میشود—این رایجترین چالهای است که میتوانی در آن بیفتی و نوشتن چیزی مثل `return $this->log(...)` دقیقاً همین اشتباه است.

رویدادهای `run` بهصورت پیشفرض قابل قطع هستند (اولین بازخوانی که `false` برگرداند، همهٔ بازخوانهای بعدی را متوقف میکند). در رویدادی که بهصورت `abortable: false` اعلام شده باشد، برگرداندن `false` مستقیماً `RuntimeException` پرتاب میکند.

## ثبت در مانیفست

سه شکل نوشتن وجود دارد؛ اولویت پیشفرض 10 است و هرچه عدد کوچکتر باشد زودتر اجرا میشود:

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

همچنین میتوانی آن را در کد بنویسی (داخل `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

هرچه را میشود در مانیفست بیان کرد، نیازی به کدنویسی ندارد: ثبتهایی که در کد انجام میشوند سختتر پیدا میشوند و موقع عیبیابی باید دو جا را بگردی.

## برداشتن یا جایگزین کردن بازخوانهای دیگران

افزونهها لازم نیست کد یکدیگر را تغییر دهند؛ هر کسی که دیرتر بارگذاری شود میتواند چیزی را که دیگری آویزان کرده بردارد:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` برمیگرداند که آیا واقعاً برداشته شده است یا نه. نامهای قدیمی که با نام مستعار (`Hooks::alias()`) ثبت شدهاند هم حساب میشوند؛ لازم نیست از دو جا برداشته شوند.

جایگزین کردن رفتار هسته یعنی پیادهسازی خودت را روی `Hooks::EARLY` آویزان کنی و بعد بازخوان هسته را با `remove()` برداری. منشأ بازخوانهای هسته بهصورت `core` علامت میخورد و با `php bin/nomen hooks` میبینی روی هر رویداد چه کسی هست.

ثابتهای اولویت: `Hooks::EARLY` (5)، `Hooks::DEFAULT_PRIORITY` (10)، `Hooks::LATE` (20). عدد را هم میتوانی بنویسی.

## تشخیص زمینه داخل بازخوان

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

- `Hooks::did($event)`: تعداد دفعاتی که در درخواست فعلی رخ داده، از جمله همان دفعهٔ قطعشده.
- `Hooks::doing($event)`: آیا الان داخل پشتهٔ بازخوانهای این رویداد هستیم (وقتی رخ دادنها تو در تو هستند به کار میآید).
- `Hooks::current()`: نام رویدادی که الان در حال اجراست؛ خارج از بازخوان `null` برمیگرداند.

## all: هوکی که همهٔ رویدادها را میبیند

برای عیبیابی، ردیابی رویداد یا آمارگیری لازم نیست رویداد به رویداد آویزان شوی:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

این هوک قبل از رخ دادن هر رویداد صدا زده میشود و نام رویداد و آرایهٔ پارامترها را میگیرد. **مقدار بازگشتی همیشه نادیده گرفته میشود** و نمیتواند قطع کند—برای تغییر مقدار باید روی همان رویداد خاص آویزان شوی. `all` خودش دوباره `all` را رخ نمیدهد؛ بازگشتی (recursion) در کار نیست.

## شکل نوشتن filter

اولین پارامتر مقدار فعلی است و پارامترهای بعدی زمینه هستند:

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

برگرداندن `null` یعنی چیزی را تغییر نمیدهی. اگر میخواهی «بقیه اول تغییر دهند و من آخرش جمعوجورش کنم»، `priority` را بزرگتر بنویس.

**مقدار بازگشتی `filter` همانطور که هست استفاده میشود**؛ پس وقتی رشتههایی را داخل هوکهایی مثل `meta.tags` یا `layout.head` میگذاری، ورودیهای کاربر داخل آنها را باید خودت escape کنی: `htmlspecialchars()`.

## چند مورد پرکاربرد

### `auth.notice` / `homepage.sections`: گذاشتن محتوا در صفحه

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` زیر سربرگ صفحات ورود و ثبتنام قرار میگیرد و در هر دو مسیر رندر (PHP و Vue) کار میکند؛ راحتترین جا برای «آویزان کردن یک اطلاعیه» است. `homepage.sections` یک آرایه است: آرایهای از تکههای HTML برمیگرداند که به انتهای بدنهٔ صفحهٔ اصلی پیشفرض اضافه میشوند.

### `nav.items`: افزودن پیوند به ناوبری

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

چیدمان PHP و پوستهٔ Vue از این نتیجه مشترکاً استفاده میکنند؛ یک بار اضافه کنی، در هر دو طرف دیده میشود. `href` باید یک آدرس داخلی سایت یا یک آدرس مطلق کامل باشد.

### `user.registered` / `user.login.succeeded`: ثبت خودت

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

بازخوان `run` اگر **مقدار بازگشتی نداشته باشد** یعنی `null` برمیگرداند؛ بهجز `return true;` عبارت دیگری ننویس.

### `meta.tags`: افزودن برچسبهای meta

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

آنهایی که با `og:` شروع میشوند با `property` خروجی میگیرند و بقیه با `name`. مقادیر یک بار escape میشوند.

### `oauth.authorize.quick`: رد شدن از صفحهٔ تأیید

این یک هوک استراتژی محصول است و اولین پارامتری که میگیرد `null` است:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

رشتهٔ برگشتی بهعنوان پارامتر `spicallogin` به طرفِ متصلشده ارسال میشود، پس اطلاعات کاربر را داخلش نگذار. منطق تصمیمگیری را باید خودت شفاف بنویسی، و برگرداندن `null` بهصورت پیشفرض امنترین گزینه است.

برنامههایی که قبلاً مجوز گرفتهاند مستقیم هدایت (redirect) میشوند (کاربر قبلاً روی تأیید کلیک کرده است)؛ آنهایی که هنوز مجوز نگرفتهاند اول یک صفحهٔ میانی (انیمیشن تیک) نشان میدهند و بعد خودکار ارسال میشوند، صفحهٔ میانی `spicallogin` را حمل نمیکند تا طرفِ متصلشده دوباره یک اعلان نشان ندهد.

### `oauth.authorize.quick.settings`: ورودی تنظیمات صفحهٔ میانی

روی صفحهٔ میانی این جمله هست که «هر وقت خواستی میتوانی ورود سریع را در تنظیمات خاموش کنی»؛ این هوک مشخص میکند پیوند به کجا اشاره کند:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

فقط وقتی رخ میدهد که `oauth.authorize.quick` ورود سریع را تأیید کرده باشد و صفحهٔ میانی هم قرار باشد رندر شود. هسته آدرس صفحهٔ تنظیمات هیچ افزونهای را از پیش ثابت نمیکند.

### `oauth.scopes`: افزونه scope خودش را اضافه میکند

جدول کامل «scope =\> توضیح صفحهٔ مجوز» را برمیگرداند. هسته بهصورت داخلی `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys` را دارد؛ افزونه فقط کافی است مدخلهای خودش را اضافه کند. صفحهٔ مجوز، ثبت برنامه و سند کشف OIDC همه اینها را با هم میخوانند:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

scope فقط مسئول «امکان گرفتن» است؛ دادهها را باید خودت در `userinfo.claims` (`/api/userinfo`) یا `oidc.claims` (id\_token) اضافه کنی. طرفِ برنامه هم باید هنگام ثبت این scope را تیک بزند؛ وگرنه در درخواست مجوز حذف میشود.

## کنترل ریسک ورود / ثبتنام: `auth.login.pre` / `auth.register.pre`

این دو هوکِ «یکجا جلویش را بگیر» هستند و یک آرایه برمیگردانند:

| کلید | توضیح |
| --- | --- |
| `decision` | `allow` (اجازه دادن)، `block` (رد کردن)، `challenge` (خواستن تأیید انسانی)، `degraded` (سرویس وابسته در دسترس نیست) |
| `message` | متن نهایی که به کاربر نشان داده میشود؛ اگر خالی بماند هسته از متن جایگزین داخلیاش استفاده میکند |
| `payload` | فقط در پاسخ خطای AJAX ادغام میشود تا فرانتاند خودش آن را پردازش کند (مثلاً راهاندازی اثبات کار) |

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

`auth.login.pre` رمز عبور، کد تأیید ایمیل و ورود طرف سوم را پوشش میدهد؛ `auth.register.pre` صفحهٔ ثبتنام هسته و نخستین ساخت حسابِ طرف سوم را پوشش میدهد. `context` شامل `identifier`، `accounts` (فقط `id` / `username` / `email`)، `ip` و `user_agent` است؛ **رمز عبور در آن نیست**. برگرداندن `challenge` باعث میشود این کلاینت در تلاش بعدی یک کپچای تصویری بخواهد.

وقتی خود سرویس کنترل ریسک در دسترس نیست، باید صریحاً یکی از استراتژیها را انتخاب کنی: `allow` (اجازه دادن) یا `degraded` (رد کردن و اعلام اینکه سرویس در دسترس نیست) برگردان. نگذار استثناها از هوک بیرون بزنند—آنوقت ورود همه به 500 میخورد.

برای ثبت تعداد شکستها یا گزارش نتیجهٔ کنترل ریسک از `auth.login.failed` (`message, userId, context`) استفاده کن. برای ورود موفق از `user.login.succeeded` و برای ثبتنام موفق از `user.registered`.

`auth.page` (`page, context`) قبل از رندر شدن صفحات ورود، ثبتنام و کلید موقت رخ میدهد؛ برای گذاشتن cookie دستگاه یا از پیش آماده کردن وضعیت چالش مناسب است. فقط وقتی اجرا میشود که این صفحات واقعاً رندر شوند، نه در هر درخواست.

## رهگیری در جریان رمز عبور / بازیابی: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

این سه هوک از همان شکل تصمیمگیری کنترل ریسک ورود استفاده میکنند، اما **`challenge` ندارند**—جریان رمز عبور و بازیابی هیچ ورودی تأیید انسانی ندارد. `decision` فقط میتواند `allow` (اجازه دادن)، `block` (متوقف کردن این عملیات) یا `degraded` (سرویس وابسته در دسترس نیست) باشد؛ `message` متن نهایی است و `payload` فقط در پاسخ خطای AJAX ادغام میشود.

`user.password.change.pre` قبل از نوشتن هش جدید رمز عبور رخ میدهد و چهار ورودی را پوشش میدهد که با `context.source` از هم تشخیص داده میشوند: `settings` (تغییر رمز از صفحهٔ تنظیمات)، `recovery` (تغییر رمز در جریان بازیابی)، `email_code` (بازنشانی با کد تأیید ایمیل)، `admin` (بازنشانی توسط مدیر؛ علاوه بر آن `admin_id` / `admin_username` هم میگیرد). `context.new_password` **رمز عبور جدید بهصورت متن ساده** است و برای مقایسه با رمزهای ضعیف یا پایگاههای دادهٔ لو رفته مناسب است؛ افزونه باید مراقب باشد آن را در لاگ ننویسد. بررسیهای طول، تأیید و رمز قبلی هسته همه قبل از این مرحله انجام شدهاند؛ چیزی که افزونه رهگیری میکند حالتِ «اعتبارسنجی قبول شده ولی سیاست اجازه نمیدهد» است.

`recovery.submit.pre` قبل از نوشتن درخواست بازیابی در پایگاه داده و ارسال اطلاعرسانی رخ میدهد؛ `context` شامل `user_id`، `username`، `account_email`، `contact_email`، `description`، `birth_match` / `gender_match`، `attachments`، `ip` و `user_agent` است. اگر جلویش گرفته شود به صفحهٔ درخواست برمیگردد و محتوای پر شده حفظ میشود و هیچ تیکتی ایجاد نمیشود.

`recovery.review.pre` قبل از اینکه مدیر پیوند بازیابی را تأیید، رد یا دوباره ارسال کند رخ میدهد؛ `context.action` یکی از `approve` / `reject` / `resend` است و علاوه بر آن `request` (ردیف تیکت)، `user` (ردیف حساب)، `admin_id`، `admin_username` و `note` میگیرد. برای سیاستهای سایت مثل «تیکتهای پرریسک باید توسط دو نفر بازبینی شوند» مناسب است.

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

## تأیید انسانی: `auth.human_check`

اگر سایت بخواهد بهجای کپچای حسابی هسته از طرحهایی مثل PoW یا چالشهای طرف سوم استفاده کند، از این filter استفاده کن:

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

- `required`: آیا این بار کپچا لازم است یا نه؛ با `false` صفحه کادر ورودی را نشان نمیدهد.
- `verified`: افزونه قبلاً تأیید انسانی را کامل کرده؛ با `true` هسته دیگر کپچا را بررسی نمیکند.
- `context.page` یکی از `login` / `register` است و `context.stage` یکی از `render` (هنگام رندر صفحه) / `verify` (هنگام ارسال) است.
- مقدار پیشفرض رفتار اصلی هسته است: ورود بر اساس تعداد دفعات از یک IP تعیین میشود و ثبتنام همیشه آن را میخواهد. برگرداندن چیزی غیر از آرایه یا پرتاب استثنا هم طبق مقدار پیشفرض پردازش میشود.

## SEO و سربرگهای پاسخ

### `meta.robots`: کنترل noindex

آرایهای از دستورها برمیگرداند. چیدمان پنل بهصورت پیشفرض `noindex, nofollow` است؛ برای بقیهٔ صفحهها میتوانی بر اساس مسیر تصمیم بگیری:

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

دستورها به شکل `<meta name="robots" content="noindex, nofollow">` کنار هم قرار میگیرند؛ آرایهٔ خالی یعنی این خط خروجی داده نمیشود. `meta.tags` هم میتواند `robots` را تغییر دهد، اما `meta.robots` صریحتر است؛ وقتی بر اساس مسیر تصمیم میگیری اولویت با آن است.

### `http.headers`: سربرگهای پاسخ مانند CSP و HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` یکی از `view` / `json` / `redirect` است. آرایهٔ مقادیر بهصورت چند سربرگ همنام ارسال میشود؛ خطوط جدید داخل نام و مقدار سربرگ حذف میشوند.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): قبل از خروجی دادن HTML کامل صفحه؛ برای تزریق اسکریپتهای تحلیل یا تغییر یکدست پیوندها مناسب است.
- `robots.txt` (`body`): بدنهٔ کامل را برمیگرداند و میتوانی `Disallow` به آن اضافه کنی.
- `sitemap.xml` (`xml`): XML کامل را برمیگرداند.

## چرخهٔ حیات درخواست

این هوکها کاری به قابلیت خاصی ندارند؛ درزهای **خود درخواست** را میدهند:

| هوک | نوع | پارامترها | کاربرد |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | قبل از تطبیق مسیر؛ برگرداندن `false` یعنی پاسخ را خودت دادهای و دیگر تطبیق انجام نمیشود |
| `route.not_found` | run | `method, path` | وقتی هیچ مسیری تطبیق نخورد، قبل از 404 یکپارچه؛ برگرداندن `false` یعنی خودت آن را مدیریت کردهای |
| `api.request` | filter | `params` | بعد از ادغام پارامترهای `/nomen-api` و قبل از اعتبارسنجی؛ پارامترها قابل تغییرند |
| `api.response` | filter | `data` | قبل از کدگذاری پاسخ عادی `/nomen-api` |

`request.before` برای صفحهٔ تعمیرات، مسدود کردن IP یا تغییر مسیر کل سایت مناسب است؛ `route.not_found` برای پیوندهای ثابت سفارشی یا تغییر مسیر آدرسهای قدیمی مناسب است. وقتی این دو `false` برمیگردانند **باید خودت پاسخ را بفرستی** (`Response::redirect()` / `Response::view()` / `echo` همه درست هستند)؛ وگرنه بازدیدکننده یک 200 خالی میبیند.

## اطلاعرسانی تغییرات حساب

`user.password.changed` (`userId, source`)، `user.email.changed` (`userId, oldEmail, newEmail`)، `user.profile.changed` (`userId, profile, before`)، `user.avatar.changed` (`userId, oldAvatar, newAvatar`)، `user.deleted` (`userId, username, email`) بعد از موفقیت عمل مربوطه رخ میدهند. `source` یکی از `settings` / `recovery` / `email_code` است؛ وقتی باید منشأ تغییر رمز را تشخیص دهی از آن استفاده کن. هوک آواتار نام فایل را میدهد، بدون پیشوند `/assets/avatars/`. این هوکها بعد از نوشتن در پایگاه داده اجرا میشوند؛ هوک حذف حساب، قبل از حذف.

## هوکهای اختصاصی افزونه

افزونه هم میتواند هوکهای خودش را باز کند تا افزونههای دیگر به آنها وصل شوند. اول در `plugin.json` اعلام کن:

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

اگر مقدار یک رشته باشد، یک توضیح است؛ اگر یک شیء باشد میتواند `type` (`run` / `filter`)، `args` و `since` داشته باشد.

قوانین:

- نام هوک باید با slug افزونه و یک نقطه شروع شود (`bookmarks.`)؛ هسته برای نامهای نامنطبق یک خط لاگ ثبت میکند و از آنها میگذرد.
- اعلام فقط ثبت است؛ رخ دادن واقعی همچنان با صدا زدن `Hooks::run()` / `Hooks::filter()` انجام میشود:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- همچنین میتوانی آن را با کد داخل `boot` ثبت کنی؛ نتیجه همان است:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- افزونههای دیگر مثل یک هوک عادی مشترک میشوند؛ هم در بخش `hooks` مانیفست و هم در `boot` میتوانی بنویسی.
- `php bin/nomen hooks` فهرست هوکهای هسته (نوع، پارامترها)، شنوندههای **زمان اجرا**، هوکهایی که هر افزونه اعلام کرده و هوکهای منسوخ را فهرست میکند؛ `php bin/nomen hooks bookmarks.saved` نوع، پارامترها و شنوندههای یک هوک تکی را نشان میدهد. فهرست هسته را `src/HookCatalog.php` تأمین میکند، docgen آن را از `hooks.json` تولید میکند و CI بررسی میکند که منسوخ نشده باشد.

### تغییر نام و منسوخ کردن: `Hooks::alias()`

وقتی باید نام هوک عوض شود، نام قدیمی را مستقیم حذف نکن—افزونههای قدیمی بیصدا از کار میافتند. یک نام مستعار اضافه کن:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

در هر دو جهت کار میکند: وقتی نام جدید رخ میدهد، شنوندههای قدیمی هم اجرا میشوند و وقتی نام قدیمی رخ میدهد، شنوندههای جدید هم اجرا میشوند؛ اولین بار که نام قدیمی استفاده شود، یک اعلان منسوخ شدن در `error_log` نوشته میشود. **پارامترها باید سازگار بمانند**؛ نام مستعار فقط نام را عوض میکند، نه ترتیب و معنای پارامترها را.

## همهٔ هوکها

فهرست کامل گروهبندیشده بر اساس دامنه (نوع، پارامترها، زمان، فایلِ رخدهنده) در [مرجع هوکها](../hooks/index.nomen) است. آن فهرست بهصورت خودکار تولید میشود؛ اگر هوکی در کد حذف شود و اسناد هماهنگ نمانند، CI خطا میدهد.

## اشکالزدایی

اول مطمئن شو افزونه بارگذاری شده است:

```bash
php bin/nomen plugins list
```

بعد ببین هوک ثبت شده است یا نه. سریعترین راه این است که موقتاً در خط اول بازخوان خودت بنویسی:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` در لاگ خطاهای سرور نوشته میشود و روی صفحه دیده نمیشود. یادت باشد بعد از اتمام اشکالزدایی آن را حذف کنی.

اگر هوکی در صفحههایی که Vue رندر میکند اثر نکرد، اول مشخص کن کدام مسیر رندر است: `auth.notice` هر دو مسیر را طی میکند، در حالی که دستهٔ `admin.*` فقط روی دادههایی اثر میگذارد که `/api/admin/*` برمیگرداند؛ کش صفحه یا وضعیت فرانتاند ممکن است باعث شود فکر کنی اثر نکرده است.
