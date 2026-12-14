<h1>লেআউট</h1>

লেআউট হলো পৃষ্ঠার বাইরের খোলস: `<html>`, head, হেডার, ফুটার ও স্ক্রিপ্ট। কোর টেমপ্লেট শুধু মূল কনটেন্টের জন্য দায়ী; `Response::view()` কনটেন্ট রেন্ডার করে স্ট্রিং আকারে `$content`-এ রাখে, তারপর `require` করে লেআউট।

তিনটি লেআউটের দায়িত্ব আলাদা, লেখার ধরনও আলাদা:

| লেআউট | বৈশিষ্ট্য |
| --- | --- |
| `default` | সম্পূর্ণ PHP আউটপুট: হেডার নেভিগেশন, ফুটার, মোবাইল ড্রয়ার ও স্ক্রিপ্ট — সব এখানে |
| `app` | শুধু মাউন্ট পয়েন্ট ও অ্যাসেট; ইন্টারফেসের খোলস ফ্রন্টএন্ড কম্পোনেন্ট রেন্ডার করে |
| `admin-app` | আগেরটির মতোই, অ্যাডমিন এলাকার জন্য |

## ডিফল্ট লেআউট

স্কেলেটন সংস্করণের (`layouts/default.php`) গঠন:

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

### যেগুলো বাদ দেওয়া যাবে না সেই চারটি লাইন

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` কোরের generator / সংস্করণ / স্কিন / ভাষার meta আর প্লাগইনের head কনটেন্ট আউটপুটের দায়িত্বে আছে। এগুলো বাদ দিলে ট্যাগগুলোই থাকবে না।
- `body.start` / `body.end` হলো সেই জায়গা যেখানে প্লাগইন স্ক্রিপ্ট ও ওভারলে যোগ করে।
- তৃতীয় প্যারামিটারটি হলো লেআউটের নাম (`default` / `app` / `admin`); প্লাগইন এটির সাহায্যে বোঝে — «এই আইটেমটি আমি শুধু app লেআউটে যোগ করব»।

`Csrf::field()` একটি গ্লোবাল লুকানো CSRF ফিল্ড আউটপুট করে; ফ্রন্টএন্ড স্ক্রিপ্ট এটি থেকে token নেয়। **বাদ দেবেন না।**

### কী কী ভেরিয়েবল আছে

| ভেরিয়েবল | ব্যাখ্যা |
| --- | --- |
| `$content` | পৃষ্ঠার মূল কনটেন্ট, আউটপুট করতেই হবে |
| `$title` | পৃষ্ঠার শিরোনাম, সেট না-ও থাকতে পারে |
| `$extraCss` | অতিরিক্ত স্টাইল ঠিকানার অ্যারে, নাও থাকতে পারে |
| `$extraJs` | অতিরিক্ত স্ক্রিপ্ট ঠিকানা, নাও থাকতে পারে |

`$title`-এর যুক্ত করার পদ্ধতি কোরের মতোই:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### নেভিগেশন

নেভিগেশন আইটেম `Nav::items($userId)` দেয়; কোর ও প্লাগইন দুটোই এতে যোগ করে, তাই লেআউটে হาร์্ডকোড করবেন না:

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

প্রতিটি আইটেমে `key` / `href` / `label` / `icon` থাকে। `key` বিশেষ প্রক্রিয়াকরণের জন্য ব্যবহৃত হয় (যেমন `notifications`-এ অপঠিত সংখ্যা যোগ করা)।

### ফুটার

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

এটি আগে `config/footer.php` খোঁজে (যা সাইট মালিক নিজে বদলান); না থাকলে বর্তমান স্কিনের `partials/footer.php` ব্যবহার করে। তাই **স্কিনের সঙ্গে একটি `partials/footer.php` থাকতে হবে**; নইলে সাইট মালিক কনফিগ না করলে ফুটার খালি থেকে যায়।

পার্শিয়ালের ভেতরে ব্যবহারযোগ্য ভেরিয়েবল: `$brand`, `$links`, `$layout`।

### ভাষা ও RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

RTL ভাষাগুলোকে মিরর করা স্টাইল লোড করতে হবে:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

ভাষা নির্বাচক শুধু তখনই দেখা যায় যখন ভাষা পরিবর্তনের অনুমতি আছে:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### মোবাইল ড্রয়ার

`_mobile_menu` কোরের একটি পার্শিয়াল; স্কিন এটি ওভাররাইড করতে পারে। ব্যবহার:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

ড্রয়ার না চাইলে পুরোটা আউটপুটই করবেন না; কোরের আর কোথাও এটির উপর নির্ভর নেই।

### থিম পরিবর্তন

কোরের `app.js`-এর ভেতরে `toggleTheme()` আছে; লেআউটে একটি বাটন যোগ করলেই কাজ হবে:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

প্রথম লোডে ঝলকানি এড়ান: CSS-এর আগে একটি ইনলাইন স্ক্রিপ্ট দিয়ে `data-theme` সেট করে নিন (স্কেলেটন ও অফিসিয়াল স্কিন দুটোতেই এই অংশ আছে, হুবহু কপি করুন)।

## app / admin-app লেআউট

এই দুটি শুধু ডকুমেন্টের খোলস ও অ্যাসেট আউটপুট করে; ইন্টারফেস ফ্রন্টএন্ড রেন্ডার করে:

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

- `ViteAssets::entry()` বিল্ড আউটপুট থেকে সঠিক হ্যাশযুক্ত ফাইল নাম খোঁজার দায়িত্বে আছে; `/assets/dist/app-xxxx.js` হাতে লিখবেন না।
- অ্যাডমিন সংস্করণে `src/entries/admin.js` বসান, আর `admin.css` head-এ যোগ করুন।
- এই দুটি পৃষ্ঠা **নয়** PHP হেডার-ফুটার আউটপুট করবে; Vue কম্পোনেন্ট নিজে আঁকে; ডুপ্লিকেট নেভিগেশন দুই স্তরে জমে যায়।
- `<meta name="robots" content="noindex">` যোগ করুন; লগইনের পরে থাকা পৃষ্ঠা ইনডেক্স হওয়া উচিত নয়।

## চেকলিস্ট

- [ ] তিনটি লেআউটই আছে
- [ ] তিনটি `layout.*` হুকই কল করা হয়েছে, তৃতীয় প্যারামিটার সঠিক লেখা
- [ ] `$content` আউটপুট হয়েছে
- [ ] `Csrf::field()` `</body>`-এর আগে আছে
- [ ] `Footer::render()` কল হয়েছে, `partials/footer.php` আছে
- [ ] `Plugins::styles()` / `scripts()` দুটোই লুপ করে আউটপুট হয়েছে (প্লাগইনের অ্যাসেট এভাবেই লোড হয়)
- [ ] RTL স্টাইল যুক্ত হয়েছে
- [ ] মোবাইলে নেভিগেশন জড়ো হয়ে যায় না
