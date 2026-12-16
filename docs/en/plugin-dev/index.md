<h1>Writing a plugin</h1>

A plugin is a directory `plugins/<slug>/` containing a `plugin.json`. Installing one doesn't touch core code: drop it into `plugins/` and enable it with `php bin/nomen plugins enable <slug>` (which writes the directory name into `config/plugins.php`'s `enabled`).

This page starts from the skeleton repo and turns it into a working plugin step by step. The following pages cover the manifest, hooks, pages, admin pages, templates, front-end slots, migrations, the API and multilingual support.

## 1. Get the skeleton

```bash
git clone https://github.com/NomenID/plugin-skeleton plugins/example
```

Or just copy the directory. The skeleton already ships one special page, one hook and one stylesheet:

```
example/
├── plugin.json            清单
├── src/Plugin.php         boot + 钩子处理函数
├── templates/status.php   /special/example 的正文
├── assets/example.css
├── i18n/en.json
├── i18n/zh-hans.json
└── LICENSE
```

Enable it:

```bash
php bin/nomen plugins enable example
```

This step runs the plugin's own migrations, calls the manifest's `install` / `enable` callbacks, then writes `config/plugins.php`. You can also edit the `enabled` array in that file directly — same effect, only the callbacks are skipped.

Visit `/special/example` to see the little table the skeleton ships with; the sign-in page gains a notice line at the top.

```bash
php bin/nomen plugins list
```

lists all plugins and their three states: `enabled` / `not enabled` / `enabled but failed to load`. A failed row usually has a reason line above it, like `requires Nomen >=1.5.0, current 1.3.10`.

## 2. What happens when a request comes in

1. `public/index.php` calls `Plugins::boot()`.
1. Reads `enabled` from `config/plugins.php`, sorts the order by `requires.plugins`, then reads each `plugins/<slug>/plugin.json`.
1. Validates `requires` (the Nomen version, PHP extensions, depended-on plugins). Anything unmet and the plugin is skipped, a line goes to `error_log` and nothing shows on the page.
1. Registers the `autoload` PSR-4 prefix, attaches `hooks`, `provides`, `permissions`, `settings`, pages, mount points, `assets` and `schedule`, and calls `boot` last.
1. Core routes are registered after plugin routes, so plugins can't override entries like `/login` or `/oauth/*`.

`boot` runs once per process and suits registering routes, admin pages and CLI commands. **Don't** query the database, send mail or write logs in `boot` — it runs on every request.

## 3. First change: rename the slug

The skeleton's slug is `example`; renaming it to your own (say `bookmarks`) touches four places:

| Place | What to change |
| --- | --- |
| The directory name | `plugins/bookmarks/` |
| `plugin.json` | `name`, `description`, the `autoload` prefix, and the class names in `boot` and hooks |
| `src/Plugin.php` | The `namespace Nomen\Plugin\Bookmarks;` line |
| The `Assets` registration | `Plugins::style('bookmarks', 'bookmarks.css')`, plus the asset file name |

The conventional namespace prefix is `Nomen\Plugin\<capitalized slug>`, with the directory `src/`. Class names and file names must match, otherwise PSR-4 can't find them.

## 4. Change this page

`src/Plugin.php`'s `renderStatus()` returns an HTML string and the core drops it into the special-page shell:

```php
public static function renderStatus(): string
{
    return Response::viewPartial('@example/status', [
        'version' => self::version(),
    ]);
}
```

`Response::viewPartial('@<slug>/<template>', $data)` renders `templates/status.php` and returns the result as a string. Data is passed as an associative array and used as variables directly in the template (it's `extract()`ed).

Every output in templates must be escaped — that's a hard requirement:

```php
<h2><?= htmlspecialchars(t('Bookmarks')) ?></h2>
```

## 5. Changing copy means changing the dictionary

`t()` keys are **English source sentences**, not short identifiers. `t('Bookmarks')` outputs as-is on an English site; on a Chinese site it looks up the translation for `"Bookmarks"` in `i18n/zh-hans.json`, falling back to the English sentence when there is none.

So adding a new string means two things: write `t('English sentence.')` in code, then add the sentence to `i18n/en.json` (key = value) and `i18n/zh-hans.json` (key = Chinese translation). Missing languages just fall back to English, no error.

## 6. Debugging

- **White screen / 500**: check the PHP error log (`/www/wwwlogs/<domain>.error.log`; locally, watch `php -S`'s output). A plugin failing to load isn't necessarily a fatal error; `plugins list` flags it.
- **Changes don't take effect**: with opcache on and timestamp checks off, reload PHP-FPM; plain PHP files usually work after a save and refresh.
- **Route 404s**: `Plugins::route()` only works inside `boot`; even with a mount point declared in `plugin.json` you still register the routes yourself.
- **Hooks don't run**: first confirm the plugin is `enabled` with `php bin/nomen plugins list`, then check the class and method names in the manifest's `hooks`.

## 7. Don'ts

- **Don't ALTER core tables.** Core table structures aren't a plugin API and change between upgrades. To store data, use your own tables (see [Migrations and commands](migrations.nomen)).
- **Don't stuff `vendor/` into the plugin directory.** Install dependencies at the project root; the plugin just uses the autoloader.
- **Don't write secrets, tokens or passwords into `ActivityLog` or notification bodies.** The admin area and CSV exports will both carry them out.
- **Plugins run full-privilege PHP**, equivalent to site code. Only install plugins you trust.

## What's next

| I want to see | Go to |
| --- | --- |
| Every field of `plugin.json` | [Manifest fields](manifest.nomen) |
| Write descriptions, register syntax | [NomenCode](../nomencode.nomen) |
| Hook in and change behavior | [Hooks](hooks.nomen) |
| Add pages, routes and public entry points | [Pages and routes](pages-and-routes.nomen) |
| Add admin pages | [Admin pages](admin-pages.nomen) |
| Attach UI to front-end pages | [Front-end slots](ui-slots.nomen) |
| Templates and static assets | [Templates and assets](templates-and-assets.nomen) |
| Create tables, run migrations, register commands | [Migrations and commands](migrations.nomen) |
| Enable, disable, uninstall, upgrade | [Lifecycle](lifecycle.nomen) |
| Add modules to `/nomen-api` | [Site API](api.nomen) |
| Multilingual support | [Multilingual support](i18n.nomen) |
| Mobile status polling | [Mobile status and phone confirmation](mobile-status.nomen) |
| Releasing | [Release](release.nomen) |
