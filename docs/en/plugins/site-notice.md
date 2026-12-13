<h1>Site Notice: a notice bar on the sign-in page</h1>

Shows a notice bar below the header of the sign-in and registration pages. The official demo site uses it to say "accounts on this site belong to this site only, not CaelLabID".

**Not distributed with the release package**. The copy lives in the code and is meant for the demo site; if another site wants it, change the copy or write your own.

## Installing

```bash
git clone https://github.com/NomenID/plugin-site-notice plugins/site-notice
```

```php
'enabled' => ['open-platform', 'geoip', 'pages', 'site-notice'],
```

Requires core **≥ 1.5.0**.

## What it does

Hooks `auth.notice`: outputs a block of HTML below the header of the sign-in / registration pages. If something already wrote content it doesn't overwrite it (returns the original).

It also registers the `homepage.notice` hook, but **the core doesn't emit this event yet**, so it's dormant — the homepage notice is a different path (a "Home" setting in the backend); don't expect this plugin to show anything on the homepage.

## Changing the copy

The copy is in `src/Plugin.php`, as a `t()` key:

```php
t('This is a demo site. Accounts created here belong to this site only, not to CaelLabID.')
```

Changing it means editing all 25 entries under `i18n/` too (the key is that same English sentence). Then run:

```bash
php docs-internal/i18n/extract.php --check
```

## Styling

`assets/notice.css`, which picks colors from the site variables and follows both light and dark themes. Want a different look, edit this file; want different pages to look different, the classes passed are `site-notice` and `site-notice--plain`.

## Pitfalls

- **Don't use it as a real announcement system**. It only appears on the sign-in / registration pages, has no dismiss button and doesn't track read state. For announcements, write your own with the `auth.notice` hook, or use the homepage settings item in the backend.
- **The notice disappears immediately when the plugin is disabled**; no cache clearing needed.
- **The domain in the copy** (`id.caellab.com`) is hard-coded; change it when the site moves to a different domain.

## Using it as a template

If you want to write your own notice plugin, this one is the smallest complete example: one hook + one CSS file + 25 locale entries, no routes, no tables. Copying it and changing the copy is faster than starting from a skeleton.
