<h1>التخطيط</h1>

التخطيط هو الهيكل الخارجي للصفحة: `<html>` وhead ورأس الصفحة وتذييلها والسكربتات. قالب النواة مسؤول فقط عن المحتوى، و`Response::view()` يحوّل المحتوى إلى سلسلة نصية ويضعه في `$content`، ثم يستدعي `require` التخطيط.

المسؤوليات مختلفة بين التخطيطات الثلاثة، وكذلك طريقة كتابتها:

| التخطيط | الخصائص |
| --- | --- |
| `default` | مخرجات PHP كاملة: ناوبرية رأس الصفحة، التذييل، درج الجوال، والسكربتات كلها هنا |
| `app` | فقط نقطة التثبيت والأصول، هيكل الواجهة ترسمه مكونات الواجهة الأمامية |
| `admin-app` | مثل السابق، مخصص للوحة الإدارة |

## التخطيط الافتراضي

هيكل النسخة الأساسية (`layouts/default.php`):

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

### الأسطر الأربعة التي لا يجوز تفويتها

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` مسؤول عن إخراج وسوم meta الخاصة بـ generator / الإصدار / المظهر / اللغة في النواة، إضافةً إلى محتوى head للإضافات. إن حذفت هذه الأسطر، اختفت الوسوم.
- `body.start` / `body.end` هما موضع إضافة السكربتات والطبقات العائمة من قبل الإضافات.
- المعامل الثالث هو اسم التخطيط (`default` / `app` / `admin`)، وتعتمد عليه الإضافات للتمييز: «هذا العنصر أضيفه في تخطيط app فقط».

`Csrf::field()` يخرج حقل CSRF خفيًا عامًا، تعتمد عليه سكربتات الواجهة الأمامية للحصول على token. **لا تحذفه.**

### ما المتغيرات الموجودة

| المتغير | الوصف |
| --- | --- |
| `$content` | محتوى الصفحة، يجب إخراجه |
| `$title` | عنوان الصفحة، قد لا يكون مضبوطًا |
| `$extraCss` | مصفوفة عناوين أنماط إضافية، قد لا تكون موجودة |
| `$extraJs` | عناوين سكربتات إضافية، قد لا تكون موجودة |

طريقة تركيب `$title` مطابقة للنواة:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### التنقل

عناصر التنقل تُعطى بواسطة `Nav::items($userId)`، وتضيف إليها النواة والإضافات على حد سواء، فلا تكتبها بشكل ثابت في التخطيط:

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

كل عنصر له `key` / `href` / `label` / `icon`. يُستخدم `key` للمعالجة الخاصة (مثل إضافة عدد غير المقروء إلى `notifications`).

### التذييل

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

يبحث أولًا عن `config/footer.php` (الذي يعدله مالك الموقع بنفسه)، وإن لم يوجد يستخدم `partials/footer.php` الخاص بالمظهر الحالي. لذلك **يجب أن يتضمن المظهر `partials/footer.php`**، وإلا كان التذييل فارغًا عندما لا يهيئه مالك الموقع.

المتغيرات المتاحة داخل الجزء: `$brand` و`$links` و`$layout`.

### اللغة و RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

اللغات ذات الاتجاه من اليمين إلى اليسار (RTL) يجب أن تحمّل الأنماط المعكوسة:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

منتقي اللغة لا يظهر إلا عندما يكون تبديل اللغة مسموحًا:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### درج الجوال

`_mobile_menu` جزء من النواة، ويمكن للمظهر تجاوزه. الاستخدام:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

إن لم ترد الدرج فلا تخرجه إطلاقًا؛ لا يعتمد عليه أي موضع آخر في النواة.

### تبديل السمة

يوجد `toggleTheme()` داخل `app.js` الخاص بالنواة، ويكفي إضافة زر في التخطيط لاستخدامه:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

تجنّب الوميض عند أول عرض: اضبط `data-theme` بسكربت مضمّن قبل CSS (الهيكل الأساسي والمظهر الرسمي كلاهما يحوي هذا المقطع، انسخه كما هو).

## التخطيطان app / admin-app

هذان لا يخرجان سوى هيكل المستند والأصول، وتُرسم الواجهة بواسطة الواجهة الأمامية:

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

- `ViteAssets::entry()` مسؤول عن إيجاد اسم الملف الصحيح ذي التجزئة (hash) من مخرجات البناء، فلا تكتب `/assets/dist/app-xxxx.js` يدويًا.
- نسخة لوحة الإدارة تستبدله بـ `src/entries/admin.js`، ثم أضف `admin.css` إلى head.
- **لا تخرج** هاتان الصفحتان رأس PHP وتذييله؛ مكونات Vue ترسم بنفسها؛ التنقل المكرر سيتكدس في طبقتين.
- أضف `<meta name="robots" content="noindex">`؛ الصفحات التي تتطلب تسجيل الدخول لا ينبغي أن تُفهرس.

## قائمة التحقق

- [ ] التخطيطات الثلاثة موجودة
- [ ] خطافات `layout.*` الثلاثة استُدعيت كلها، والمعامل الثالث مكتوب صحيحًا
- [ ] `$content` أُخرج
- [ ] `Csrf::field()` قبل `</body>`
- [ ] `Footer::render()` استُدعيت، و`partials/footer.php` موجود
- [ ] `Plugins::styles()` / `scripts()` كلاهما عُدّ عليه وأُخرج (أصول الإضافات تُحمَّل بهذا)
- [ ] أنماط RTL موصولة
- [ ] التنقل على الهاتف لا يتزاحم
