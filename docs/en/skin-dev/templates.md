<h1>Template overrides</h1>

A skin restyles pages by **placing a file with the same name**. When the core renders `login` it looks in the skin directory first; if it finds yours it uses it, and only falls back to the core's if it does not.

## Lookup order

`Response::view('login', $data)`:

1. The current skin's `skins/<skin>/templates/login.php`
1. The default skin's `skins/<default>/templates/login.php`
1. The core's `templates/login.php`

Plugin templates (`@<slug>/<name>`) add one more level:

1. The current skin's `skins/<skin>/templates/@example/list.php`
1. The default skin's `skins/<default>/templates/@example/list.php`
1. The plugin's own `plugins/example/templates/list.php`

So **plugin templates can also be unified under the skin's look** — this is what makes plugins and skins maintainable separately.

## What to override

| What to change | Override | Notes |
| --- | --- | --- |
| Sign-in page layout | `templates/login.php` | The form field names and `action` must not change; change them and sign-in breaks |
| Registration page | `templates/register.php` | Same as above |
| Home page | `templates/home.php` | If you only want layout, editing the title and buttons in the admin "Home" page is easier |
| Special page shell | `templates/special.php` | Used by the version page, the license page, etc. |
| The four account recovery pages | `templates/recovery*.php` | The four are one group; if you change one, change them all |

For which variables each template can use, see [Template reference](../templates/index.nomen) — it is generated from every `Response::view()` call site, more reliable than a hand-written list.

## Variables come from the caller

The variables in a template come from the array passed to `Response::view('login', [...])`; a skin cannot demand an extra one out of thin air. Wanting one more variable means changing core code — so **when overriding a template, use exactly the original variables**, do not add your own.

A concrete example (the variables of `templates/login.php`):

```php
/**
 * @var string $error
 * @var bool $success
 * @var string $redirect_to
 * @var bool $requireCaptcha
 * @var array $failedMethods
 * @var array $methods
 */
```

When restyling, keep all these variables and only touch the HTML structure and classes.

## Page shell vs body

Layouts (`layouts/`) own the shell; templates (`templates/`) own the body. Keep the two separate:

- Changing only the header / footer → touch the layout
- Changing only the inside of one page → touch the template
- Changing colors → touch the CSS variables (see [Static assets](assets.nomen))

Copying the whole page HTML into a template and leaving the layout with only `$content` also works, but then when the core updates the layout (say, adds a new meta tag) you fall behind. **If a layout change is enough, do not copy the template.**

## The home page's three modes

The home page is not a fixed template; it depends on how "Home" is configured in the admin area:

| Mode | Renders |
| --- | --- |
| Default | `templates/home.php` |
| A specific Pages page | `templates/home-page.php` (the body comes from the page content) |
| `config/home-*.php` | `templates/home-custom.php` (a shell; the content is returned by that file) |

Overriding `home.php` only affects the first mode. When the site owner switches modes, your override stops applying — that is expected behavior, not a bug.

## The skin's own partials

A skin can have its own `partials/`, `require`d directly from the layout:

```php
<?php require __DIR__ . '/../partials/header-ad.php'; ?>
```

**Partials you do not expect to be overridden are fine written this way**; if you also want this partial to be replaceable when the "current skin" is swapped for another (say you build a family of skins), put it in `templates/` and fetch it with `Skins::template()`:

```php
<?php require \Nomen\Src\Skins::template('_site_sky'); ?>
```

The core's two public partials (`_lang_picker`, `_mobile_menu`) use exactly this pattern: skins can override them, plugins can reuse them.

## Do not modify core files

`templates/` and `public/css/` belong to the core; if a skin edits them, the next upgrade overwrites the edits. Put all changes inside the skin directory:

```
skins/example/
├── layouts/
├── templates/
├── partials/
├── i18n/
└── assets/          由 /skin-assets/example/ 发出
```

## Checklist

- [ ] Not a single variable is missing from the overridden template
- [ ] The form's `method` / `action` / field names / CSRF field are untouched
- [ ] Switched through all three home page modes once
- [ ] Switching back to the default skin leaves the site working (proves the overrides did not pollute the core)
