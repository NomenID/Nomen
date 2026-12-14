<h1>Site pages (Pages)</h1>

Write Markdown pages right on the site, without spinning up a separate documentation site. It mounts at `/w` by default.

## Enabling

Bundled with the package and enabled by default. Mount point:

```json
// config/plugins/pages.json
{"base_path": "/w", "history": "public", "html": true, "sitemap": true, "sitemap_interval": 3600}
```

The admin "Mount points" page can change it. `history` is `public`, `editors` or `admin`; when set to `admin`, only administrators can see page history, and ordinary visitors (including people who can edit) get a 404 at history addresses. `html` is on by default and HTML in page bodies goes through the whitelist filter; setting it to `false` escapes everything as text. `sitemap` is on by default and `sitemap_interval` is the regeneration interval (seconds, 60–86400, default 3600); the cache key changes whenever a page changes, so the next request regenerates immediately.

## Writing pages

Admin → "Content" → create, or import a directory:

```bash
php bin/nomen plugins pages:sync                                        # 插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs --update    # 导入目录
```

- Pages can be written in Markdown or NomenCode, and Pages detects the format from the body: `@nomencode` alone on a line is a declaration and renders the whole page with NomenCode. Without a declaration, the first Markdown feature (`#` heading, list, link) or NomenCode feature (`::` heading, inline tag) decides; if neither appears, Markdown is used. Headings and the table of contents on the right are generated as usual.
- The body can contain HTML directly: block-level tags (`<div>`, `<table>`, `<details>`, etc.) run until a blank line, and inline tags (`<b>`, `<span>`, `<a>`, etc.) mix into the text as usual. Both tags and attributes pass the whitelist; scripts, event attributes and `javascript:` URLs are dropped.
- `@nomencode` pages and `templates/` templates can use HTML too; after template arguments are expanded, the content still passes through the filter again.
- `--prefix` decides the on-site path (`local-docs/install`).
- `--update` overwrites existing pages; without it, only missing ones are added.
- Directory traversal is**recursive**; do not keep internal notes in the imported directory.
- Relative `.md` links are rewritten to on-site addresses; cross-directory references must be absolute.

Appending `?view=nomenpagesraw` to a page address shows the unrendered body, output as `text/plain`. Drafts are only available to people who can edit.

## History

Every save keeps a version; "History" in the top-right of a page lets you compare and restore. On the history page, administrators can delete single versions or clear the whole page's history; the page body is unaffected. Deleting versions is recorded in the activity log.

## Sidebar

`page_menus` has two modes:

- `manual`: entries written by hand in the admin (the default for older sites).
- `auto`: generated from the slug tree, subdirectories form a group, and the group containing the current page is expanded. New pages appear automatically.

## Data

Two tables, created by the plugin itself (`CREATE TABLE IF NOT EXISTS`, no migration needed): `pages` and `page_menus`. After an older site upgrades, the first visit automatically adds the new columns of `page_menus`.

## Details

Route list, import details, the boundary between templates and skins, and the limits of Markdown: see [Official plugin / Pages](plugins/pages.nomen).
