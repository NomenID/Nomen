<h1>چیدمان</h1>

چیدمان پوستهٔ بیرونی صفحه است: `<html>`، head، سربرگ، پابرگ و اسکریپت‌ها. قالب هسته فقط مسئول محتوای اصلی است؛ `Response::view()` محتوا را رندر می‌کند و به‌صورت رشته در `$content` می‌گذارد، سپس چیدمان را با `require` بار می‌کند.

مسئولیت سه چیدمان با هم فرق دارد و طرز نوشتنشان هم فرق دارد:

| چیدمان | ویژگی‌ها |
| --- | --- |
| `default` | خروجی کامل PHP: ناوبری سربرگ، پابرگ، کشوی موبایل و اسکریپت‌ها همه این‌جا هستند |
| `app` | فقط نقطه اتصال و دارایی‌ها؛ پوستهٔ رابط کاربری را کامپوننت‌های فرانت‌اند رندر می‌کنند |
| `admin-app` | مثل بالا، مخصوص ناحیه مدیریت |

## چیدمان پیش‌فرض

ساختار نسخهٔ اسکلتی (`layouts/default.php`):

```php
<?php $brand = \Nomen\Src\Brand::all(); ?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="canonical" href="...">
    <title>...</title>
    <link rel="stylesheet" href="/css/style.css?v=k2f9xw6t">
    <?php foreach (\Nomen\Src\Plugins::styles() as $href): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($href) ?>">
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
</head>
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>

    <header>... 导航 ...</header>

    <main><?= $content ?></main>

    <?php \Nomen\Src\Footer::render('default'); ?>

    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <script src="/js/app.js?v=kbjnj594"></script>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
    <?= \Nomen\Src\Csrf::field() ?>
</body>
</html>
```

### چهار خطی که نباید جا بیفتد

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` مسئول خروجی متای generator / نسخه / پوسته / زبان هسته است، به‌علاوه محتوای head افزونه‌ها. اگر جا بیفتند، این تگ‌ها هم از بین می‌روند.
- `body.start` / `body.end` جای افزودن اسکریپت‌ها و لایه‌های شناور توسط افزونه‌ها هستند.
- پارامتر سوم نام چیدمان است (`default` / `app` / `admin`)؛ افزونه‌ها با آن تشخیص می‌دهند: «این مورد را فقط در چیدمان app اضافه می‌کنم».

`Csrf::field()` یک فیلد مخفی سراسری CSRF خروجی می‌دهد؛ اسکریپت‌های فرانت‌اند token را از آن می‌گیرند. **حذفش نکنید.**

### چه متغیرهایی وجود دارد

| متغیر | توضیح |
| --- | --- |
| `$content` | محتوای صفحه؛ باید خروجی گرفته شود |
| `$title` | عنوان صفحه؛ ممکن است تنظیم نشده باشد |
| `$extraCss` | آرایه‌ای از آدرس‌های استایل اضافی؛ ممکن است وجود نداشته باشد |
| `$extraJs` | آدرس اسکریپت‌های اضافی؛ ممکن است وجود نداشته باشد |

نحوهٔ ترکیب `$title` مثل هسته است:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### ناوبری

آیتم‌های ناوبری را `Nav::items($userId)` می‌دهد؛ هم هسته و هم افزونه‌ها به آن اضافه می‌کنند، پس آن‌ها را در چیدمان به‌صورت ثابت ننویسید:

```php
<?php
$navUserId = \Nomen\Src\Session::get('user_id');
$navUserId = $navUserId ? (int)$navUserId : null;
$navItems = \Nomen\Src\Nav::items($navUserId);
?>
<?php foreach ($navItems as $item): ?>
    <a href="<?= htmlspecialchars($item['href']) ?>"><?= htmlspecialchars($item['label']) ?></a>
<?php endforeach; ?>
```

هر آیتم `key` / `href` / `label` / `icon` دارد. `key` برای پردازش خاص استفاده می‌شود (مثلاً `notifications` تعداد خوانده‌نشده می‌گیرد).

### پابرگ

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

اول `config/footer.php` را پیدا می‌کند (همانی که مالک سایت خودش تغییر می‌دهد)؛ اگر نبود، از `partials/footer.php` پوستهٔ فعلی استفاده می‌کند. پس **پوسته باید یک `partials/footer.php` داشته باشد**؛ وگرنه وقتی مالک سایت چیزی پیکربندی نکرده، پابرگ خالی می‌ماند.

متغیرهای قابل استفاده داخل پارشال: `$brand`، `$links`، `$layout`.

### زبان و RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

زبان‌های RTL باید استایل‌های آینه‌ای بارگذاری کنند:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

انتخابگر زبان فقط وقتی ظاهر می‌شود که تغییر زبان مجاز باشد:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### کشوی موبایل

`_mobile_menu` پارشالی از هسته است؛ پوسته می‌تواند آن را بازنویسی کند. روش استفاده:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

اگر کشو نمی‌خواهید، اصلاً خروجی‌اش ندهید؛ هیچ جای دیگری از هسته به آن وابسته نیست.

### تغییر تم

داخل `app.js` هسته `toggleTheme()` وجود دارد؛ کافی است یک دکمه در چیدمان اضافه کنید تا کار کند:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

از پرش (فلش) در اولین نمایش جلوگیری کنید: قبل از CSS با یک اسکریپت inline، `data-theme` را تنظیم کنید (هم اسکلت و هم پوستهٔ رسمی این بخش را دارند؛ همان را کپی کنید).

## چیدمان app / admin-app

این دو فقط اسکلت سند و دارایی‌ها را خروجی می‌دهند؛ رابط کاربری را فرانت‌اند رندر می‌کند:

```php
<body>
    <?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'app') ?>
    <?= $content ?>
    <script src="<?= \Nomen\Src\I18n::catalogUrl() ?>"></script>
    <?= \Nomen\Src\ViteAssets::entry('src/entries/app.js') ?>
    <?php foreach (\Nomen\Src\Plugins::scripts() as $src): ?>
        <script src="<?= htmlspecialchars($src) ?>"></script>
    <?php endforeach; ?>
    <?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'app') ?>
</body>
```

- `ViteAssets::entry()` مسئول یافتن نام فایل درست با hash از خروجی بیلد است؛ `/assets/dist/app-xxxx.js` را دستی ننویسید.
- نسخهٔ مدیریت به `src/entries/admin.js` تغییر می‌کند و `admin.css` را به head اضافه می‌کند.
- این دو صفحه **نباید** سربرگ و پابرگ PHP خروجی بدهند؛ کامپوننت‌های Vue خودشان می‌کشند؛ ناوبری تکراری دو لایه روی هم می‌شود.
- `<meta name="robots" content="noindex">` را اضافه کنید؛ صفحه‌های بعد از ورود نباید ایندکس شوند.

## چک‌لیست

- [ ] هر سه چیدمان وجود دارند
- [ ] هر سه هوک `layout.*` صدا زده شده‌اند و پارامتر سوم درست نوشته شده
- [ ] `$content` خروجی گرفته شده
- [ ] `Csrf::field()` قبل از `</body>` است
- [ ] `Footer::render()` صدا زده شده و `partials/footer.php` وجود دارد
- [ ] هم `Plugins::styles()` / `scripts()` پیمایش و خروجی گرفته شده‌اند (دارایی‌های افزونه با این بارگذاری می‌شوند)
- [ ] استایل‌های RTL وصل شده‌اند
- [ ] ناوبری روی موبایل شلوغ و فشرده نمی‌شود
