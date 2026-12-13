<h1>Releasing a skin</h1>

A skin is an independent project: its own repository, its own version number, its own license, unrelated to the core's release cadence.

## Version numbers

`major.minor.patch`, written into `version` in `skin.json`:

| Digit | When to bump |
| --- | --- |
| `patch` | Color tweaks, layout fixes, copy changes |
| `minor` | Adding things: new template overrides, new config options, new partials |
| `major` | The layout structure changed, or a layout supported by an older core is no longer supported |

## The manifest

```json
{
    "name": "Example",
    "version": "1.0.0",
    "description": "A calm paper-like skin with a narrow column",
    "license": "Apache-2.0",
    "author": ["Your Name"]
}
```

- `description` holds the **original English sentence**; it passes through `t()` when rendered, and translations live in `i18n/<language>.json`.
- `license` is an SPDX identifier and must match the full text of the `LICENSE` in the directory.
- `slug` is just the directory name; it does not go into the manifest.

## Enabling rules

`config/skins.php`:

```php
return [
    'default' => 'example',
    'enabled' => ['nomen-2026', 'example'],
];
```

- `default` is the site's default skin; the `DEFAULT_SKIN` environment variable takes precedence.
- `enabled` is the list of skins allowed for use; the user settings page only lists these. Omitting the whole key means no restriction.
- When **`default` points to a skin that does not exist, it automatically falls back to the first usable one in the list**, so the site does not go blank.
- A user's own choice takes precedence: account settings → cookie → site default. So when the site owner changes the default skin, existing users still see the one they picked.

## Installing

Download the zip from the Release, extract it into the site's `skins/`, make sure `skins/example/skin.json` exists, then add `example` to `enabled`.

CSS / JS live in the skin's own `assets/`; the core serves them from `/skin-assets/example/`, no copying into `public/` needed. Generate the URLs in the layout with `Skins::assetUrl($self, 'file.css')`.

## Before releasing

```bash
# 1. 清单能读
php bin/nomen doctor

# 2. 25 份词条齐全
php docs-internal/i18n/extract.php --check

# 3. 语法
find skins/example -name '*.php' -exec php -l {} \;
```

Then click through this checklist by hand:

- [ ] Home page (once for each of the three modes)
- [ ] `/login` `/register` (forms can submit)
- [ ] `/special/version` `/special/lang`
- [ ] `/dashboard` `/settings` after signing in (`app` layout)
- [ ] `/admin` (`admin-app` layout)
- [ ] Look at both light and dark
- [ ] Check RTL once in Arabic
- [ ] Check once at phone width

## Committing and releasing

```bash
git tag v1.0.0
git push origin main --tags
```

Write the Release notes in terms of the **visible changes** ("the sign-in page became two columns that stack on narrow screens"), not commit titles. Skins do not need a separate download site; `git clone` is the installation method.

## Bundling with the core package

Among the official skins, only `nomen-2026` currently ships with the release package (`nomen-ssr` switched to manual installation on 2026-11-25). For a third-party skin to enter the package you would have to edit `$bundledSkins` in the core's `code-scripts/build-dist.php` and accept that "every new site will carry it". Generally not recommended — a skin is a look-and-feel choice; letting site owners clone it themselves fits better.

## Re-check after a core upgrade

When the core adds new layout variables, hooks or templates, skins may need to follow. After an upgrade, run the manual checklist above, focusing on:

- Whether the meta tags in the page head are still there (was the `layout.head` hook changed)
- Whether plugin pages still render properly (did the plugin template lookup chain change)
- Whether the admin area still opens (asset paths in the `admin-app` layout)

**A broken skin usually looks scary** (a site-wide 500 or all styles gone), so the official skins must be tested together with a core upgrade.
