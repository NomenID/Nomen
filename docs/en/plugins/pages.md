<h1>Pages: on-site documentation</h1>

Write Markdown pages inside your site, without spinning up a separate documentation site. It's mounted at `/w` by default.

## Installing

Ships with the package and is enabled by default:

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'totp-qr'],
```

## Configuration

`config/plugins/pages.json`:

```json
{
    "base_path": "/w",
    "sitemap": true,
    "sitemap_interval": 3600
}
```

`base_path` is the mount point. The Mount points page in the backend can change it too (it edits the same file). The plugin falls back to `/w` for both `/` and an empty value, so don't try to mount the docs at the site root with it — that would collide with the homepage.

## Routes it opens

| Route | Who | What it does |
| --- | --- | --- |
| `GET /w` | Public | Directory index, listing pages grouped by directory |
| `GET /w/{slug}` | Public | A single page; slugs support nesting (`local-docs/install`) |
| `GET /w/{slug}/edit` | Admin | Markdown editor (an old server-rendered form; the backend is now a SPA) |
| `POST /w/{slug}/edit` | Admin | Save |
| `POST /w/{slug}/delete` | Admin | Delete |
| `POST /w/-/nav` | Admin | Save the sidebar |
| `GET /w/sitemap` | Public | The docs sitemap (auto-generated; `/w/sitemap.xml` is an alias) |
| `GET /w/assets/pages` | Public | The docs stylesheet |

In the backend it lives under "Content": three tabs "All / Published / Draft", plus a "Directories" page that manages the sidebar and directory entries.

## Sitemap

`/w/sitemap` (alias `/w/sitemap.xml`) is generated from the published pages in the database, so there's no manual updating after creating, editing or deleting pages. Drafts never appear; a directory's `index` page is output at the directory's address (`/w/local-docs`), and `/w/local-docs/index` is kept only when the directory itself also has a page of that name. Page entries carry `lastmod`; the response has `ETag` and `Cache-Control: public, max-age=...` (capped at 3600 seconds).

`sitemap` is on by default; `sitemap_interval` is the regeneration interval (seconds, 60–86400, default 3600). After pages are created, edited, deleted or imported the cache key changes with it, so the next request regenerates the sitemap — the old one is never served stale.

If the site has [scheduled tasks](../ops/schedule.nomen) configured, `pages.sitemap` pre-generates it on the `sitemap_interval`; sites without cron compute it on demand and cache it for the same duration. Setting `sitemap` to `false` makes `/w/sitemap` return 404, and the core's `/sitemap.xml` also outputs an empty `urlset`.

The `/sitemap.xml` at the site root is provided by the core and is an index pointing to this docs sitemap; `/robots.txt` already points to it as well.

## Caching

The page list is cached for 10 minutes; the body HTML and on-page contents are cached by body hash for 7 days; the sitemap is cached for `sitemap_interval` (default 1 hour, refreshed by the scheduled task, computed on demand with the same caching when a request finds none). Creating, editing, deleting, importing or changing the directory menu bumps the generation number, so old keys stop hitting immediately; changing a single character in the body is a new hash. "Settings → Cache → Clear cache" in the backend clears it all.

## Data

Two tables, created by the plugin itself (`CREATE TABLE IF NOT EXISTS`; no migration needed):

| Table | What it stores |
| --- | --- |
| `pages` | Pages: slug, title, body (Markdown), status, sort order, summary, updated time |
| `page_menus` | Directory entries: path, title, summary, sort order, `mode` (`auto` / `manual`) |

The `page_menus` columns are **backfilled automatically**: on the first visit after an old site upgrades to 1.2.0, the plugin runs its own `ALTER TABLE` to add `title` / `summary` / `sort_order` / `mode` — no manual migration.

## Two sidebar modes

- `manual`: a list of entries written by hand in the backend; old sites default to this and behavior is unchanged.
- `auto`: generated on the fly from the slug tree. Subdirectories form a group, **only the chain containing the current page is expanded**, the rest are collapsed; leaves are ordered by `sort_order` then title. The group heading links to the first document in the group (the `index` is preferred) — without JS it navigates directly, with JS a click only expands or collapses, and Ctrl / middle-click still opens a new tab.

After switching to auto, newly added pages show up in the sidebar automatically; no more adding each one by hand.

## Reading navigation

- **On-page contents**: the body's h2 / h3 headings generate a table of contents, shown in the right column on wide screens and folded into a collapsible "On this page" block above the body on narrow ones; pages without h2 / h3 show nothing. Every heading has an anchor (`## 安装` → `#安装`), so you can link straight to a section.
- **Breadcrumb**: a line above the body, `文档 / 目录 / 子目录 / 当前页`. The directory name comes from the title in its directory entry; if there is none, the title of the directory's `index` page is used, and if there is still none, the hyphens in the slug become spaces.
- **Previous / Next**: ordered by the current sidebar (same for auto and handwritten menus); pages without a sidebar entry are ordered by `sort_order` within their directory.
- **Collapse the sidebar**: on wide screens the left sidebar and the right contents column each get a "Hide"; once collapsed, a small button above the body expands them again. The collapsed state lives in a cookie (`nomen_docs_panes`) and survives paging and refreshes. Below 1080px the two buttons aren't shown.

## Importing Markdown

```bash
php bin/nomen plugins pages:sync                                # 导入插件自带 content/
php bin/nomen plugins pages:import docs --prefix=local-docs     # 导入某个目录
php bin/nomen plugins pages:import docs-internal/x --prefix=oauth --update
```

- `--prefix` is the path prefix for the import inside the site and determines the slug (`local-docs/install`).
- For the title, `title` in the frontmatter wins; otherwise the first H1 of the body (that line is removed from the body); if neither exists, the file name is used.
- `--update` overwrites existing pages; without it only missing pages are added and pages edited on the site are never overwritten. When a file has no `sort:`, the order set on the site is kept.
- Directories are **recursive**: don't put directories you don't want imported inside an imported one (for example, don't place internal notes under `docs/`).
- Relative `.md` links are rewritten automatically to `/w/<前缀>/xxx`; references that cross out of the directory need absolute addresses, otherwise they're dead links.

## Templates and skins

The body templates (`templates/page.php` and `templates/index.php`) live in the plugin's own directory and are **loaded with a direct `require`, so skins can't override them**. The outer shell uses the core's `templates/special.php`, which skins can override, so headers and footers match the rest of the site.

To change the layout of documentation pages:

- Change the stylesheet: the CSS served at `GET /w/assets/pages` (shipped with the plugin), or add override rules in your own skin.
- Change the shell: override the core's `special` template; note it carries three variables, `hideTitle` / `pageClass` / `extraCss`.

## Pitfalls

- **`README` in a slug**: Pages' `/w/*` has an nginx whitelist (`pages-mount.conf`), so sensitive words used as slugs don't 404; but don't try path traversal with things like `..`.
- **Old addresses don't redirect after changing `base_path`**: old links just 404, in-site links get rewritten, and external ones are your problem.
- **Page bodies live only in the database**: pages like `/w/readme` and `/w/download` are edited in the backend, not in the repository; the `docs/` in the repository is only an import source.
- **Markdown doesn't support raw HTML**: it runs `htmlspecialchars` before rendering, so writing `<div>` shows up literally as text.

## Checklist

- [ ] `base_path` doesn't conflict with other routes
- [ ] The import used the right `--prefix`
- [ ] The sidebar mode is right (auto is recommended for new sites)
- [ ] In-site links were clicked through; nothing like `/w/../`
