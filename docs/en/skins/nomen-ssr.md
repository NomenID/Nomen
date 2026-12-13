<h1>nomen-ssr (lightweight skin)</h1>

No starfield, no stacked cards — text first, narrow-column reading. The home page and docs are all output directly by PHP.

> **Since 2026-11-25 it is no longer shipped with the release package.** Install it manually when needed: `git clone https://github.com/NomenID/skin-nomen-ssr.git skins/nomen-ssr`, then add `nomen-ssr` to `enabled` in `config/skins.php`. If the site was upgraded from an older package, the upgrade deletes the old copy that came with the package; if you still want to use it, install it first and add `skins/nomen-ssr` to `protect` in `config/autoupdate.php`.

## Directory

```
nomen-ssr/
├── skin.json
├── layouts/
│   ├── default.php        普通页面：极简页头、窄栏正文、朴素页脚
│   ├── app.php            应用区（仍然要 Vue 外壳）
│   └── admin-app.php      后台
├── partials/footer.php
├── templates/home.php     覆盖核心首页，改成文字优先的版式
└── i18n/
```

## Features

- **`templates/home.php`** overrides the core's default home page: a title, a paragraph of description and a few links — no capability cards or button groups.
- **No starfield**: it does not `require` `_site_sky`, so the page background is simply `--color-bg`.
- **Narrow column**: `max-width` is narrowed and line height relaxed, suited to long text.
- **Still uses the core CSS**: it does not write a separate stylesheet; switching to it only changes the layout and the home page's look.

## When to pick it

- The site is mainly for writing documentation (together with the Pages plugin) and visitors come to read.
- The server is weak and you want less to load (its layout has no extra decoration).
- You do not like the look of the dark starfield.

## Differences from the default skin

|  | nomen-2026 | nomen-ssr |
| --- | --- | --- |
| Starfield background | Yes | No |
| Home page | Core default home page (title + buttons + sections) | Overridden with a text-first layout |
| Auth pages | Centered cards | Same core styles, narrow column |
| Footer | Copyright + links + Powered by | The same three, plainer |
| Front-end build | Required | **Required** (the application area and admin are Vue; that part cannot be skipped) |

**It is not a "no-JS" skin**: `/dashboard`, `/settings` and `/admin` are still Vue single-page apps. What it saves is first-screen decoration, not the front-end framework.

## Pitfalls

- **It overrides `home.php`**: when the site owner switches the home page to a "Pages page" or "custom template" in the admin area, this override stops applying.
- **Narrow column + wide tables**: big tables in docs overflow horizontally; Pages' styles already handle this, but keep `overflow-x: auto` in mind when writing your own templates.
- **Do not delete `app.php`**: someone assumed "an SSR skin does not need Vue" and deleted it, and `/dashboard` then returned a plain 500.

## Source

[https://github.com/NomenID/skin-nomen-ssr](https://github.com/NomenID/skin-nomen-ssr) (Apache-2.0)
