<h1>פריסה</h1>

הפריסה היא המעטפת של הדף: `<html>`, head, הדר, פוטר וסקריפטים. תבנית הליבה אחראית רק על גוף התוכן; `Response::view()` מרנדר את הגוף למחרוזת, מכניס אותה אל `$content`, ואז `require` את הפריסה.

שלוש הפריסות שונות זו מזו באחריות שלהן וגם באופן הכתיבה:

| פריסה | מאפיינים |
| --- | --- |
| `default` | פלט PHP מלא: ניווט בהדר, פוטר, מגירת מובייל וסקריפטים — הכל כאן |
| `app` | רק נקודת הרכבה ומשאבים; מעטפת הממשק מורנדרת על־ידי רכיבי הפרונטאנד |
| `admin-app` | כמו למעלה, עבור האזור הניהולי |

## פריסת default

המבנה הבסיסי של גרסת השלד (`layouts/default.php`):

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

### ארבע השורות שאסור לשכוח

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` אחראי על פליטת ה־meta של הליבה — generator / גרסה / סקין / שפה — וגם על תוכן ה־head של התוספים. אם תשמיטו אותו, התגיות האלה ייעלמו.
- `body.start` / `body.end` הם המקומות שבהם תוספים מוסיפים סקריפטים ושכבות־על.
- הפרמטר השלישי הוא שם הפריסה (`default` / `app` / `admin`); תוספים משתמשים בו כדי להבחין: "את השורה הזו אני מוסיף רק בפריסת app".

`Csrf::field()` פולט שדה CSRF נסתר גלובלי; סקריפטי הפרונטאנד שולפים ממנו את ה־token. **אל תוותרו עליו.**

### אילו משתנים זמינים

| משתנה | הסבר |
| --- | --- |
| `$content` | גוף הדף — חובה לפלוט אותו |
| `$title` | כותרת הדף, אולי לא הוגדרה |
| `$extraCss` | מערך כתובות סגנון נוספות, אולי אין |
| `$extraJs` | כתובות סקריפטים נוספים, אולי אין |

הרכבת `$title` זהה לזו של הליבה:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### ניווט

פריטי הניווט מסופקים על־ידי `Nav::items($userId)`; גם הליבה וגם תוספים מוסיפים אליהם — אל תקבעו אותם בקוד בתוך הפריסה:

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

לכל פריט יש `key` / `href` / `label` / `icon`. `key` משמש לטיפול מיוחד (למשל `notifications` כדי להוסיף ספירת הודעות שלא נקראו).

### פוטר

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

הוא מחפש קודם את `config/footer.php` (מה שמנהל האתר הגדיר), ואם אין, משתמש ב־`partials/footer.php` של הסקין הנוכחי. לכן **הסקין צריך לכלול `partials/footer.php`** — אחרת הפוטר יהיה ריק כשהמנהל לא הגדיר כלום.

המשתנים הזמינים בתוך הקטע: `$brand`, `$links`, `$layout`.

### שפה ו־RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

שפות RTL צריכות לטעון סגנון מראה:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

בורר השפה מופיע רק כשהחלפת שפה מותרת:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### מגירת מובייל

`_mobile_menu` הוא קטע של הליבה; סקין יכול לעקוף אותו. השימוש:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

אם לא רוצים מגירה, פשוט לא פולטים אותה; אין שום מקום אחר בליבה שתלוי בה.

### החלפת ערכת נושא

ב־`app.js` של הליבה יש `toggleTheme()`; הוסיפו כפתור בפריסה וזה עובד:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

הימנעו מהבהוב בטעינה הראשונית: הגדירו את `data-theme` עם סקריפט מוטבע לפני ה־CSS (השלד והסקין הרשמי כוללים את הקטע הזה — פשוט העתיקו).

## פריסות app / admin-app

שתי אלה פולטות רק את שלד המסמך והמשאבים; הממשק מורנדר בפרונטאנד:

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

- `ViteAssets::entry()` מוצא את שם הקובץ עם ה־hash הנכון מתוך תוצרי הבנייה — אל תכתבו ביד `/assets/dist/app-xxxx.js`.
- בגרסה הניהולית החליפו ל־`src/entries/admin.js` והוסיפו את `admin.css` אל ה־head.
- בשני הדפים האלה **אל** תפלוטו הדר ופוטר PHP — רכיבי ה־Vue מציירים אותם בעצמם; ניווט כפול יוצר שכבות כפולות.
- הוסיפו `<meta name="robots" content="noindex">` — דפים אחרי התחברות לא צריכים להופיע באינדקס.

## רשימת בדיקה

- [ ] שלוש הפריסות קיימות
- [ ] שלושת ה־hooks `layout.*` נקראו, והפרמטר השלישי כתוב נכון
- [ ] `$content` פולט
- [ ] `Csrf::field()` לפני `</body>`
- [ ] `Footer::render()` נקרא, ו־`partials/footer.php` קיים
- [ ] `Plugins::styles()` / `scripts()` עברו בלולאה ופולטו (כך נטענים משאבי התוספים)
- [ ] סגנון ה־RTL מחובר
- [ ] בנייד הניווט לא נדחס למקשה אחת
