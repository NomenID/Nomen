<h1>nomen-2026 (default skin)</h1>

A starfield background plus card-style auth pages. It is the default skin; freshly installed sites get it out of the box.

## Directory

```
nomen-2026/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：页头导航、星野背景、页脚、移动端抽屉
│   ├── app.php            应用区：只出挂载点 + Vite 入口
│   └── admin-app.php      后台：同上，换 admin 入口
├── partials/footer.php
├── templates/landing.php  落地页模板（覆盖核心同名模板）
└── i18n/
```

## Features

- **Starfield background**: `require Skins::template('_site_sky')` pulls in the core partial and lays it under the page. If you do not want it, override `_site_sky` with an empty file — this is also the example of "a skin can override public partials".
- **Light / dark**: `data-theme` sits on `<html>` with two variable sets in `style.css`. An inline script prevents the first-screen flash.
- **Card-style auth pages**: sign-in, registration and two-factor verification are all centered cards; the styles come from the core CSS and the skin only handles the layout.
- **Mobile drawer**: the `_mobile_menu` partial, with a notification badge after signing in.

## What users see

- Home page: a title + subtitle + two buttons + body sections (the sections come from the `homepage.sections` hook).
- Header: logo, navigation (`Nav::items()`), the language switcher (when switching is allowed), theme switching and a notification icon.
- Footer: a copyright line (the `[text](link)` form is supported), policy links and `Powered by Nomen`.

## Customization tips

| What to change | Where to change it |
| --- | --- |
| Colors | Override the CSS variables in both `:root` and `[data-theme="light"]` |
| Home page copy / buttons | The admin "Home" page; no need to touch the skin |
| Remove the starfield | Override the `_site_sky` template |
| Footer | Copy `config/footer.example.php` to `config/footer.php` |
| Header navigation items | The `nav.items` hook; do not edit the layout |

## Pitfalls

- **Do not mix up `landing.php` and `home.php`**: the former is this skin's own landing page template, the latter is the core's default home page. When the admin area switches the home page to "default mode", it uses `home.php`.
- **Do not add a PHP header to `app.php` / `admin-app.php`**: the Vue components draw the navigation themselves; adding one stacks it twice.
- **Remember to bump `?v=` after changing CSS**: the version number of `style.css` is hard-coded in the layout; if you change the file but not the version, browsers and CDNs still serve the old one.

## Source

[https://github.com/NomenID/skin-nomen-2026](https://github.com/NomenID/skin-nomen-2026) (Apache-2.0)
