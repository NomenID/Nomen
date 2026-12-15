<h1>صفحه‌های مدیریت</h1>

پوستهٔ مدیریت یک برنامهٔ Vue تک‌صفحه‌ای است؛ صفحه‌های افزونه‌ها همچنان **HTMLای هستند که سرور برمی‌گرداند**: فرانت‌اند `{title, description, tabs, body}` را از `/api/admin/plugin/<slug>` می‌گیرد و `body` را در پنل قرار می‌دهد. پس افزونه نیازی به دانستن Vue ندارد؛ فقط کافی است HTML خروجی بدهد.

## ثبت

در مانیفست بنویسید:

```json
"adminPages": {
    "bookmarks": {
        "title": "Bookmarks",
        "description": "Saved links and notes",
        "handler": ["Nomen\\Plugin\\Bookmarks\\AdminPage", "render"],
        "menu": "Bookmarks",
        "ability": "bookmarks.manage",
        "group": "Site",
        "order": 35
    }
}
```

یا در `boot` کد بنویسید (معادل):

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title'       => 'Bookmarks',
    'description' => 'Saved links and notes',
    'handler'     => [AdminPage::class, 'render'],
    'menu'        => 'Bookmarks',
    'ability'     => 'bookmarks.manage',
    'group'       => 'Site',
    'order'       => 35,
]);
```

| فیلد | توضیح |
| --- | --- |
| `title` | نام صفحه، به‌صورت جملهٔ انگلیسی اصلی نوشته می‌شود؛ هنگام رندر از `t()` می‌گذرد |
| `description` | خط توضیح زیر نام صفحه؛ آن هم از `t()` می‌گذرد |
| `handler` | رشتهٔ HTML برمی‌گرداند |
| `menu` | رشته = متن منو؛ `false` = وارد منو نمی‌شود و فقط با `/admin/<slug>` قابل دسترسی مستقیم است |
| `ability` | اختیاری. توانایی لازم برای دیدن صفحه و فراخوانی APIهای داده (مثلاً `bookmarks.manage`)؛ اگر نوشته نشود فقط `admin.access` لازم است. منوها، `/api/admin/plugin/<slug>` و کنترلرها بر اساس آن مهار می‌شوند |
| `group` | نام گروه نوار کناری؛ اگر ننویسید، همراه با صفحه‌های هسته به‌صورت هم‌سطح چیده می‌شود |
| `order` | هرچه کوچک‌تر باشد جلوتر می‌آید؛ صفحه‌های هسته از 10–30 استفاده می‌کنند |

در slug فقط `a-z`، `0-9` و خط تیره مجاز است؛ اگر اشتباه نوشته شود یک خط در لاگ ثبت می‌شود و صفحه ثبت نمی‌گردد. نقاط پایانی POST فرم‌ها هنگام ثبت مسیر خود باید همان میدل‌ور توانایی را هم داشته باشند، نه اینکه فقط API صفحه را مهار کنید.

## تب‌ها

```php
\Nomen\Src\Admin::page('bookmarks', [
    'title' => 'Bookmarks',
    'tabs'  => [
        ['id' => 'all',    'label' => 'All',    'handler' => [AdminPage::class, 'all']],
        ['id' => 'drafts', 'label' => 'Drafts', 'handler' => [AdminPage::class, 'drafts']],
    ],
]);
```

وقتی `tabs` وجود داشته باشد، `handler` دیگر استفاده نمی‌شود. فرانت‌اند با عوض کردن `?tab=<id>` دوباره JSON می‌گیرد تا تب را عوض کند، پس handler هر تب باید بتواند به‌طور مستقل رندر کند.

## فرم‌ها

به فرم `data-admin-ajax` اضافه کنید؛ ارسال را پوسته انجام می‌دهد: به `action` فرم POST می‌فرستد و پس از موفقیت پنل خودکار ت‌ازه‌سازی می‌شود.

```php
<form method="post" action="/admin/bookmarks/save" data-admin-ajax>
    <?= \Nomen\Src\Csrf::field() ?>
    <label class="a-field">
        <span><?= htmlspecialchars(t('URL')) ?></span>
        <input class="a-input" type="url" name="url" required>
    </label>
    <button class="a-btn a-btn--primary" type="submit"><?= htmlspecialchars(t('Save')) ?></button>
</form>
```

- اگر می‌خواهید اول یک کادر تأیید نشان داده شود: `data-admin-confirm="Delete this bookmark?"` (متن escape می‌شود، پس متن را مستقیم بنویسید).
- اگر بعد از پردازش می‌خواهید به یک صفحهٔ مدیریت برگردید: در فرم `<input type="hidden" name="_return" value="admin">` بگذارید و در کنترلر خودتان بررسی کنید.
- **CSRF الزامی است**: `Csrf::field()` یک فیلد مخفی خروجی می‌دهد؛ در تابع پردازش `Csrf::verify()`.
- لینک‌هایی که به `/admin/...` اشاره می‌کنند را SPA می‌گیرد؛ به لینک‌های خارجی `target="_blank"` اضافه کنید.

## استایل‌ها

مدیریت یک مجموعه کلاس آماده دارد؛ مستقیم استفاده کنید، نسخهٔ دیگری ننویسید:

| کلاس | کاربرد |
| --- | --- |
| `a-card` | ظرف کارت سفید |
| `a-table` | جدول |
| `a-btn` / `a-btn--primary` / `a-btn--danger` | دکمه‌ها |
| `a-input` / `a-select` / `a-textarea` | عناصر کنترل فرم |
| `a-field` | پوشش برچسب + کنترل |
| `a-tabs` | نوار تب‌ها |
| `a-empty` | حالت خالی |

CSS / JS اضافی لازم دارید:

```php
\Nomen\Src\Admin::style('/assets/skins/example/admin.css');
\Nomen\Src\Admin::script('/js/example-admin.js');
```

هر دو فقط در چیدمان مدیریت خروجی می‌شوند. مسیرها نسبت به ریشهٔ سایت هستند، نه دایرکتوری افزونه.

## تغییر صفحه‌های هستهٔ مدیریت

هر لیست در مدیریت یک `filter` باز می‌کند؛ افزونه‌ها می‌توانند به داده‌ها چیزی اضافه کنند (بدون حذف معنای فیلدهای هسته):

| هوک | چه می‌گیرد | چه اضافه می‌کند |
| --- | --- | --- |
| `admin.menu.items` | اقلام منوی نوار کناری | اقلام منوی سفارشی (آن‌هایی که وارد رجیستری `pages` نمی‌شوند) |
| `admin.dashboard.stats` | اعداد آمار صفحهٔ نمای کلی | کسر حساب‌های ویژه طبق معیارهای سایت |
| `admin.dashboard.cards` | کارت‌های آمار صفحهٔ نمای کلی | کارت‌های شمارندهٔ خود افزونه |
| `admin.dashboard.online` | کاربران آنلاین | فیلتر کردن لیست آنلاین |
| `admin.dashboard.recent_logs` | فعالیت‌های اخیر | فیلتر کردن لاگ‌های اخیر |
| `admin.dashboard.site` | بلوک اطلاعات سایت در صفحهٔ نمای کلی | تکمیل‌هایی مثل وضعیت اجرا، نسخه |
| `admin.dashboard.news` | کارت خبر صفحهٔ نمای کلی | اطلاعیه‌ها / خبرهای خود افزونه |
| `admin.dashboard.data` | کل دادهٔ نمای کلی | آخرین راه: تغییر فیلدها یا صفحه‌بندی |
| `admin.site_health.tests` | لیست تست‌های سلامت سایت | بررسی‌های سلامت خود افزونه |
| `admin.users.query` | کوئری لیست کاربران | افزودن `where` / `from` / `order` |
| `admin.users.filters` | گزینه‌های فیلتر لیست کاربران | افزودن گزینه‌های فیلتر |
| `admin.users.sorts` | گزینه‌های مرتب‌سازی لیست کاربران | افزودن روش‌های مرتب‌سازی |
| `admin.users.rows` | ردیف‌های لیست کاربران | یک ستون داده برای هر کاربر |
| `admin.users.data` | کل دادهٔ لیست کاربران | آخرین راه: تغییر فیلدها یا صفحه‌بندی |
| `admin.user.detail` | payload جزئیات کاربر | یک بلوک به صفحهٔ جزئیات اضافه می‌کند |
| `admin.apps.list` / `admin.apps.detail` | لیست / جزئیات برنامه‌ها | مثل بالا |
| `admin.logs.rows` | ردیف‌های لاگ فعالیت | مثل بالا |
| `admin.settings.data` | دادهٔ صفحهٔ تنظیمات | اضافه کردن بخش به صفحهٔ تنظیمات |
| `admin.settings.saved` | مقادیر تنظیمات ذخیره‌شده | مطابق آن ذخیره یا کش پاک شود |
| `admin.plugin.page.body` | HTML صفحهٔ مدیریت افزونه | افزودن چیزهایی به صفحهٔ افزونه‌های دیگر (کم‌استفاده) |

### کوئری لیست کاربران

`admin.users.query` `select`، `from`، `where`، `params`، `order`، `limit`، `offset` و `search` / `filter` / `sort` / `page` را می‌گیرد و همان ساختار را برمی‌گرداند. `where` آرایه‌ای از قطعات SQL است و `params` placeholderهای نام‌دار؛ `from` و `order` همان‌طور که هستند در SQL قرار می‌گیرند، امنیت را خود افزونه تضمین می‌کند. برای فیلتر با جدول مرتبط از `EXISTS` استفاده کنید، JOIN یک‌به‌چند ندهید، وگرنه مجموع صفحه‌بندی تکرار می‌شود. گزینه‌های فیلتر را در `admin.users.filters` اضافه کنید و در کوئری بر اساس `filter`، `where` مربوط را بگذارید.

### قالب تست‌های سلامت سایت

هر موردی که به `admin.site_health.tests` اضافه می‌شود:

```php
[
    'id'          => 'myplugin.queue',
    'label'       => t('Queue worker'),
    'status'      => 'recommended',         // good / recommended / critical
    'description' => t('The queue is not running.'),
    'value'       => '0 jobs',
    'links'       => [
        ['label' => t('Queue worker docs'), 'url' => 'https://example.com/queue'],
    ],
]
```

`label` / `description` را خود افزونه ترجمه می‌کند؛ هسته فقط دسته‌بندی و نمایش می‌دهد.

اقلام خبر صفحهٔ نمای کلی (`admin.dashboard.news`) از `{id, title, date, url, priority, summary}` استفاده می‌کنند؛ `priority` از `security` / `critical` / `normal` / `feature` است و فقط رنگ نشان را تغییر می‌دهد.

وقتی به `admin.users.rows` فیلد اضافه می‌کنید توجه کنید: **مقادیر حساس نگذارید**؛ لیست‌های مدیریت به CSV صادر می‌شوند.

## یک مثال کامل

```php
namespace Nomen\Plugin\Bookmarks;

use Nomen\Src\Admin;
use Nomen\Src\Csrf;
use Nomen\Src\Response;

final class AdminPage
{
    public static function render(): string
    {
        $rows = Store::all();

        $html = '<div class="a-card">';
        $html .= '<form method="post" action="/admin/bookmarks/save" data-admin-ajax class="a-field">';
        $html .= Csrf::field();
        $html .= '<input class="a-input" type="url" name="url" placeholder="https://" required>';
        $html .= '<button class="a-btn a-btn--primary" type="submit">' . htmlspecialchars(t('Save')) . '</button>';
        $html .= '</form>';
        $html .= '</div>';

        if ($rows === []) {
            return $html . '<p class="a-empty">' . htmlspecialchars(t('Nothing saved yet.')) . '</p>';
        }

        $html .= '<table class="a-table"><thead><tr>';
        $html .= '<th>' . htmlspecialchars(t('URL')) . '</th>';
        $html .= '<th>' . htmlspecialchars(t('Added')) . '</th>';
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr><td>' . htmlspecialchars($row['url']) . '</td>'
                . '<td>' . htmlspecialchars($row['created_at']) . '</td></tr>';
        }

        return $html . '</tbody></table>';
    }

    public static function save(): void
    {
        Csrf::verify();

        $url = trim((string)($_POST['url'] ?? ''));
        if ($url !== '') {
            Store::add($url);
        }

        Response::json(['success' => true]);
    }
}
```

آدرس `save` صفحهٔ `/admin/...` نیست، بلکه یک مسیر POST معمولی است که در `boot` ثبت می‌شود:

```php
Plugins::route('POST', '/admin/bookmarks/save', [AdminPage::class, 'save'], ['auth', 'admin']);
```

هدف POST هر فرم مدیریت می‌تواند هر آدرسی باشد؛ `data-admin-ajax` فقط خواستار برگرداندن JSON است.
