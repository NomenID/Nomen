<h1>Static assets</h1>

A skin's CSS / JS live in the skin's own `assets/` directory and are served by the core's `/skin-assets/<slug>/` route, with a content hash and a 7-day cache. Do not copy files into `public/assets/skins/` anymore.

The core CSS lives in `public/css/` and is shared by all skins. **Do not modify core files in a skin** — upgrades will overwrite them.

## Put them in files

```
skins/example/
├── skin.json
├── layouts/default.php
└── assets/
    ├── skin.css
    └── skin.js
```

In layouts, generate the URLs with `Skins::assetUrl()`:

```php
<?php $self = basename(dirname(__DIR__)); ?>
<link rel="stylesheet" href="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.css') ?>">
<script src="<?= \Nomen\Src\Skins::assetUrl($self, 'skin.js') ?>"></script>
```

`?v=` is the first 8 characters of the md5 of the file contents; it changes automatically when you edit the file, no need to write it by hand. Assets are only served when the skin is installed (the `skins/<slug>/skin.json` file exists); path traversal and extensions outside the whitelist are rejected. This feature requires Nomen 1.14.3+.

For a few dozen lines of tweaks you can also inline them directly in the layout, but they cannot be cached and every change makes the whole page bigger; a real skin uses the `assets/` approach above.

## CSS variables

To change the color scheme, override these variables instead of editing colors inside selectors. The core defines a set in `public/css/style.css` (dark is the default; the light palette is under `[data-theme="light"]`); a skin only needs to override `:root` and `[data-theme="light"]`:

```css
:root {
    --color-bg: #0d1117;              /* 页面底色 */
    --color-bg-secondary: #161b22;    /* 卡片、面板 */
    --color-bg-tertiary: #21262d;     /* 更浅一层 */
    --color-border: #30363d;
    --color-border-hover: #484f58;
    --color-text: #e6edf3;
    --color-text-muted: #8b949e;      /* 次要文字 */
    --color-text-subtle: #6e7681;     /* 更弱的说明 */
    --color-primary: #2f81f7;         /* 品牌色 / 主按钮 */
    --color-primary-hover: #1f6feb;
    --color-primary-light: rgba(47, 129, 247, 0.15);
    --color-danger: #f85149;
    --color-success: #3fb950;
    --color-warning: #d29922;
    --color-radius: 8px;
    --color-radius-lg: 12px;
    --font: -apple-system, BlinkMacSystemFont, "Segoe UI", "Noto Sans SC", Helvetica, Arial, sans-serif;
    --font-mono: 'SF Mono', 'Fira Code', 'Cascadia Code', monospace;
}
```

For the light theme write `[data-theme="light"] { --color-bg: #ffffff; ... }`; **provide both palettes**, otherwise users switching themes will see colors that only partly update.

Usage in components:

```css
.example-card {
    background: var(--color-bg-secondary);
    color: var(--color-text);
    border: 1px solid var(--color-border);
    border-radius: var(--color-radius);
}

.example-card__hint {
    color: var(--color-text-muted);
}
```

Adding a fallback value like `var(--color-bg-secondary, #161b22)` is more robust: if the skin forgets to define a variable, it does not turn transparent.

## Dark / light

- Writing only one palette means supporting only one theme. Either write both, or drive everything through variables.
- The final theme value is written by the layout onto `<html data-theme>`: it follows the system when there is no user preference, and users can also pin light / dark. Component CSS only recognizes `[data-theme="light"]`; do not listen to `prefers-color-scheme` yourself, or you will fight with the site's local preference.
- Avoid the first-screen flash: in the layout, set `data-theme` with an inline script before the CSS (the skeleton includes this snippet).

## RTL

Arabic, Hebrew and Persian need mirroring. The core ships `public/css/rtl.css`; load it for RTL languages:

```php
<?php if (\Nomen\Src\I18n::isRtl()): ?>
    <link rel="stylesheet" href="/css/rtl.css?v=31472968">
<?php endif; ?>
```

In the skin's own CSS do not write direction-dependent properties like `margin-left` / `padding-right`; use `margin-inline-start`, `padding-inline-end` and `text-align: start`. If you write direction-dependent properties you have to mirror them again in `rtl.css`, which is easy to miss.

`<html dir="...">` is output by the layout (`I18n::dir()`); do not hard-code `ltr`.

## Fonts

`--font` already includes a Chinese fallback (`Noto Sans SC`). If a skin wants different fonts:

```css
:root {
    --font: "Inter", -apple-system, "Noto Sans SC", sans-serif;
}
```

Bundle font files in `assets/fonts/` and use relative paths in CSS like `url("fonts/foo.woff2")` — the CSS is served from `/skin-assets/<slug>/skin.css`, so relative paths resolve into the skin's own `assets/`. Prefer `.woff2`, fall back to `.woff`. **Do not pull fonts from an external CDN** — in some regions they simply will not load and the page will flash.

## Images

- For icons used by the skin, prefer SVG and put them in `assets/`.
- Use relative paths in CSS like `url("images/foo.svg")`, or generate absolute URLs in PHP with `Skins::assetUrl($self, 'images/foo.svg')`.
- Give decorative images `alt=""` and write a meaningful `alt` for informative ones.

## Checklist

- [ ] Assets are generated with `Skins::assetUrl()`; no hand-written `/assets/skins/` paths
- [ ] Checked under the light theme (not just dark)
- [ ] Checked under an RTL language
- [ ] Opened on a phone, no horizontal scrollbar
- [ ] No files in `public/css/` were modified
