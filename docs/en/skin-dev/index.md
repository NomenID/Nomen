<h1>Writing a skin</h1>

A skin decides what the site looks like; it does not touch routing or data. A skin is a directory `skins/<slug>/` containing `skin.json`.

This article starts from the skeleton. The following articles cover layouts, template overrides, static assets and releases.

## 1. Get the skeleton

```bash
git clone https://github.com/NomenID/skin-skeleton skins/example
```

The skeleton has all three layouts; the footer partial and two i18n phrase files are there too:

```
example/
├── skin.json
├── layouts/
│   ├── default.php     普通页面（首页、登录、文档、特殊页）
│   ├── app.php         登录后的应用区（Vue 单页外壳）
│   └── admin-app.php   后台（Vue 单页外壳）
├── partials/footer.php
├── i18n/               25 份词条
└── LICENSE
```

Enable it:

```php
// config/skins.php
return [
    'default' => 'nomen-2026',
    'enabled' => ['nomen-2026', 'example'],
];
```

To make it the default look for new sites, also change `default` to `example`. A user's personal choice is stored in `users.skin`; signed-out visitors use `default`.

## 2. All three layouts are required

| Layout | Used by |
| --- | --- |
| `default` | All "server-rendered" pages: home, sign-in, registration, docs, special pages, plugin pages |
| `app` | The application area after signing in (dashboard, settings, messages); the content is the mount point for the Vue single-page app |
| `admin-app` | The admin area, also a Vue single-page app |

**Missing one does not fall back to the core** (the core has no layouts); it only falls back to the same-named layout of the **default skin**. If this skin is itself the default skin, that page returns a plain 500. So write all three, even if `app` / `admin-app` are just copied from the skeleton.

## 3. What a skin may touch

| May | May not |
| --- | --- |
| Change layouts, colors and typography | Change routing or POST handling logic |
| Override any core template | Bypass CSRF |
| Override plugin templates so plugins follow the site's look | Assume a plugin is always installed |
| Add its own CSS / JS | Write business data into templates |

Skin templates are PHP files `require`d directly, so a skin **has the same permissions as site code**. Installing a third-party skin deserves the same caution as installing a third-party plugin.

## 4. Your first change

Editing the `<header>` section in `layouts/default.php` shows the effect immediately; save and refresh — no cache clearing needed.

Start colors from the CSS variables, not one-by-one color edits:

```css
:root {
    --color-bg: #fbfaf7;
    --color-bg-secondary: #f3f0e9;
    --color-text: #23262d;
    --color-border: #e5e1d8;
    --color-primary: #2f6b5f;
}
```

Variable names follow the core's `public/css/style.css` (`--color-bg` / `--color-bg-secondary` / `--color-text` / `--color-border` / `--color-primary` and so on; see [Static assets](assets.nomen) for the full list). **Do not modify core CSS files** — they are shared by all skins.

## 5. Verification

- Open the home page, `/login`, `/register`, `/w/*` (only if Pages is installed) and `/special/version`, once each.
- After signing in, go to `/dashboard` and `/settings` — these use the `app` layout.
- Go to `/admin` — this uses the `admin-app` layout.
- Open it once on a phone; navigation and tables are the most fragile.
- Switch to Arabic once to check whether the RTL mirroring is off.

## 6. Read these three before you start

| What you want | Where to look |
| --- | --- |
| Which hooks to call in a layout and which variables are available | [Layouts](layouts.nomen) |
| The lookup order for template overrides | [Template overrides](templates.nomen) |
| Where CSS / JS go and how asset URLs are generated | [Static assets](assets.nomen) |
| The rules for releasing and enabling | [Releases](release.nomen) |
