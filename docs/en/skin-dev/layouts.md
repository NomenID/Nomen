<h1>Layouts</h1>

A layout is the page shell: `<html>`, the head, the header, the footer and the scripts. Core templates only produce the body; `Response::view()` renders the body into a string, puts it in `$content`, and then `require`s the layout.

The three layouts have different jobs and different shapes:

| Layout | Characteristics |
| --- | --- |
| `default` | Complete PHP output: header navigation, footer, mobile drawer and scripts all live here |
| `app` | Only the mount point and assets; the UI shell is rendered by front-end components |
| `admin-app` | Same, for the admin area |

## The default layout

The skeleton layout's basic structure (`layouts/default.php`):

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

### The four lines you must not skip

```php
<?= \Nomen\Src\Hooks::filter('layout.head', '', 'default') ?>
<?= \Nomen\Src\Hooks::filter('layout.body.start', '', 'default') ?>
<?= $content ?>
<?= \Nomen\Src\Hooks::filter('layout.body.end', '', 'default') ?>
```

- `layout.head` outputs the core's generator / version / skin / language meta plus plugin head content. Skip it and those tags are gone.
- `body.start` / `body.end` are where plugins add scripts and overlays.
- The third argument is the layout name (`default` / `app` / `admin`); plugins use it to say "only add mine in the app layout".

`Csrf::field()` outputs a global hidden CSRF field that front-end scripts read the token from. **Do not skip it.**

### What variables exist

| Variable | Meaning |
| --- | --- |
| `$content` | The page body; must be output |
| `$title` | The page title; may not be set |
| `$extraCss` | An array of extra stylesheet URLs; may be absent |
| `$extraJs` | Extra script URLs; may be absent |

Compose `$title` the same way the core does:

```php
<?php $pageTitle = $title ?? $brand['name']; ?>
<title><?= htmlspecialchars($pageTitle === $brand['name'] ? $pageTitle : "$pageTitle - " . $brand['name']) ?></title>
```

### Navigation

Navigation items come from `Nav::items($userId)`; both the core and plugins add to it, so do not hard-code them in the layout:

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

Each item has `key` / `href` / `label` / `icon`. Use `key` for special handling (for example, adding an unread count to `notifications`).

### Footer

```php
<?php \Nomen\Src\Footer::render('default'); ?>
```

It first looks for `config/footer.php` (customized by the site owner); if there is none, it uses the current skin's `partials/footer.php`. So **a skin must ship a `partials/footer.php`**; otherwise the footer is empty when the site owner has not configured one.

Variables available in the partial: `$brand`, `$links`, `$layout`.

### Language and RTL

```php
<html lang="<?= htmlspecialchars(\Nomen\Src\I18n::code()) ?>" dir="<?= \Nomen\Src\I18n::dir() ?>">
```

RTL languages must load the mirror styles:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

The language switcher only appears when switching is allowed:

```php
<?php if (\Nomen\Src\I18n::switchingAllowed()): require \Nomen\Src\Skins::template('_lang_picker'); endif; ?>
```

### Mobile drawer

`_mobile_menu` is a core partial; skins can override it. Usage:

```php
<?= \Nomen\Src\Response::viewPartial('_mobile_menu', [
    'menuLinks' => $drawerLinks,     // ['href' => ..., 'label' => ...] 或 ['type' => 'divider']
    'menuUser'  => ['name' => ..., 'avatar' => ...],
]) ?>
```

If you do not want the drawer, simply do not output it; nothing else in the core depends on it.

### Theme switching

The core's `app.js` has `toggleTheme()`; add a button in the layout and it works:

```php
<button type="button" onclick="toggleTheme()" title="<?= t('Switch theme') ?>">…</button>
```

Avoid the first-screen flash: set `data-theme` with an inline script before the CSS (the skeleton and the official skins both include this snippet; copy it as-is).

## The app / admin-app layouts

These two only output the document skeleton and assets; the UI is rendered by the front end:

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

- `ViteAssets::entry()` finds the correct hashed filename in the build output; do not hand-write `/assets/dist/app-xxxx.js`.
- For the admin one, swap in `src/entries/admin.js` and add `admin.css` to the head.
- These two pages **must not** output a PHP header or footer — the Vue components draw their own; duplicated navigation ends up stacked twice.
- Add `<meta name="robots" content="noindex">`; pages behind sign-in should not be indexed.

## Checklist

- [ ] All three layouts are present
- [ ] All three `layout.*` hooks are called with the correct third argument
- [ ] `$content` is output
- [ ] `Csrf::field()` is placed before `</body>`
- [ ] `Footer::render()` is called and `partials/footer.php` exists
- [ ] `Plugins::styles()` / `scripts()` are both iterated and output (plugin assets load through this)
- [ ] The RTL styles are wired up
- [ ] Navigation does not cram together on a phone
