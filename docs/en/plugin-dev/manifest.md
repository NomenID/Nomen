<h1>Manifest fields</h1>

`plugin.json` is strict JSON (no `//` comments — one stray line and the whole plugin won't load). At minimum you need `name`, `version` and at least one of `autoload` / `boot`; add the rest as needed.

The skeleton's manifest:

```json
{
    "name": "Skeleton",
    "version": "0.1.0",
    "description": "A starting point for a Nomen plugin: one special page, one hook, one stylesheet.",
    "license": "Apache-2.0",
    "author": ["Your Name"],
    "requires": {
        "Nomen": ">=1.2.0"
    },
    "autoload": {
        "Nomen\\Plugin\\Skeleton\\": "src/"
    },
    "boot": ["Nomen\\Plugin\\Skeleton\\Plugin", "boot"],
    "hooks": {
        "auth.notice": ["Nomen\\Plugin\\Skeleton\\Plugin", "authNotice"]
    },
    "specialPages": {
        "skeleton": {
            "title": "Skeleton",
            "access": "public",
            "handler": ["Nomen\\Plugin\\Skeleton\\Plugin", "renderStatus"]
        }
    }
}
```

## Field overview

| Field | Type | Description |
| --- | --- | --- |
| `name` | String | Display name, listed on `/special/version` |
| `version` | String | The plugin's own version, unrelated to the core version |
| `description` | String | **Write it as an English source sentence**; it passes `t()` when rendered, with translations in `i18n/<language>.json` |
| `license` | String | An SPDX identifier like `Apache-2.0` or `GPL-3.0-only` |
| `author` | Array | Author name(s), one or more |
| `homepage` | String | The plugin's introduction page URL, linked from `/special/version` |
| `requires.Nomen` | String | A version constraint like `>=1.2.0` or `>=1.5`; unmet means the whole plugin is skipped |
| `requires.php` | Array | Required PHP extensions; missing one skips the plugin, e.g. `["curl", "fileinfo"]` |
| `autoload` | Object | PSR-4: namespace prefix → directory, relative to the plugin root |
| `boot` | Array | `[class, method]`, called once after all registrations |
| `hooks` | Object | Event name → callback, see [Hooks](hooks.nomen) |
| `nomenCode` | Object | Register NomenCode tags / functions / directives in the manifest |
| `provides` | Object | Hooks you will fire → description; must start with the plugin slug plus a dot; see [Your own hooks](hooks.md#hooks-of-your-own) |
| `specialPages` | Object | `/special/<slug>` pages |
| `adminPages` | Object | `/admin/<slug>` pages |
| `mounts` | Object | Public mount point declarations; the admin "Mount points" page shows and edits the paths |
| `requires.plugins` | Object | Other plugins you depend on, deciding load order; missing ones block loading |
| `requires.message` | String | Explain prerequisites in NomenCode; without it the admin lists status automatically from dependencies |
| `permissions` | Object | Declare abilities and default grants |
| `settings` | Object | Declare setting fields; the core validates and stores them |
| `assets` | Object | Declare styles / scripts with dependencies and page conditions |
| `schedule` | Object | Declare scheduled tasks |
| `lifecycle` | Object | Enable / disable / upgrade / uninstall callbacks |

## The two kinds of requires

```json
"requires": {
    "Nomen": ">=1.5.0",
    "php": ["curl", "fileinfo", "gd"]
}
```

Version comparison uses PHP's `version_compare`; forms like `>=`, `<` and `^` all work. Quick-build version numbers (`1.5.0+qb.20261112`) have the part after `+` stripped before comparison, so developing against a qb version needs no constraint changes.

**An unmet requirement doesn't produce an error page** — only a line in `error_log`, and `php bin/nomen plugins list` shows `not enabled` or `enabled but failed to load`. Start here when wondering why a plugin isn't working.

## autoload

```json
"autoload": {
    "Nomen\\Plugin\\Example\\": "src/"
}
```

The prefix must end with `\\` (an escaped backslash in JSON). The class `Nomen\Plugin\Example\Hooks` maps to `src/Hooks.php`. File names and class names must match exactly, case included — Linux is case-sensitive, and lowercase tests on Windows will fool you.

A plugin can register several prefixes, or write one that doesn't need a `src/` directory at all (pure hook functions written inside `boot`).

## boot

```json
"boot": ["Nomen\\Plugin\\Example\\Plugin", "boot"]
```

Registration order: `autoload` → `hooks` → `provides` (registered only) → `specialPages` → `adminPages` → `mounts` → **`boot`**. So `boot` can use everything already registered, but code inside hooks can't assume `boot` has run (it runs last).

`boot` is right for: registering routes (`Plugins::route()`), admin pages (`Admin::page()`), commands (`Plugins::command()`) and cache drivers (`Cache::registerDriver()`).

Not right for: database queries, sending mail, writing logs. `boot` runs on every request.

## specialPages

```json
"specialPages": {
    "health": {
        "title": "Plugin health",
        "access": "admin",
        "handler": ["Nomen\\Plugin\\Example\\Health", "render"]
    }
}
```

- The address is `/special/<slug>`, with the slug being the key here.
- `title` is written as an English source sentence and passes `t()` when rendered.
- `access` is `public`, `auth`, `admin`, or `can:bookmarks.manage` (for several, `can:a|b`). `admin` requires a signed-in administrator; `can:` requires a signed-in user holding the ability; otherwise it's a 302 to the sign-in page or a 403.
- `handler` returns an HTML string; the core puts it inside the special-page shell (`templates/special.php`).

Details in [Pages and routes](pages-and-routes.nomen).

## adminPages

```json
"adminPages": {
    "example": {
        "title": "Example",
        "description": "What this page is for",
        "handler": ["Nomen\\Plugin\\Example\\AdminPage", "render"],
        "menu": "Example",
        "group": "Site",
        "order": 35
    }
}
```

- `menu` as a string is the menu label; as `false` the page stays out of the menu (only reachable directly at `/admin/<slug>`).
- `ability` is the ability needed to view the page and call its data endpoint; when omitted only `admin.access` is required. The menu, page endpoint and controller all enforce it.
- `group` is the sidebar group name; omit it to keep the page flat alongside core pages.
- A smaller `order` appears earlier.

Details in [Admin pages](admin-pages.nomen).

## mounts

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Public entry point",
        "access": "public",
        "config": "base_path"
    }
}
```

A mount point is a **declaration of a public entry point**, not a route. Its job: the admin "Mount points" page lists which address the plugin occupies and the site owner can change the path; the change is written back to `config/plugins/<slug>.json` and the plugin rereads it with `Plugins::config()`.

```php
$base = \Nomen\Src\Plugins::mountUrl('example');   // '/example'，没装返回 null
```

The actual routes still get registered in `boot` with `Plugins::route()`, taking the path from `mountUrl()` — don't hardcode it.

## requires.plugins

```json
"requires": {
    "Nomen": ">=1.12.0",
    "php": ["curl"],
    "plugins": {
        "pages": ">=1.4",
        "geoip": ""
    }
}
```

- At startup the order is sorted by this table; depended-on plugins load first.
- A dependency not installed, not enabled or version-unmet means **this plugin doesn't load at all**; the reason shows up in `error_log` and `plugins list`.
- Constraints read like `requires.Nomen`: `>=1.4`, `^1.4`, `~1.4.2`; an empty string means any version.
- Integrations that "work with it when present, run fine without" don't belong here; decide with `class_exists` / hooks.

## requires.message

Optional, a piece of NomenCode explaining why these plugins are needed. The admin `/special/plugins` page renders it as descriptive text; without it: dependencies get status labels (enabled / not installed / version too old / failed to load), and no dependencies shows "no prerequisite plugins".

```json
"requires": {
    "Nomen": ">=1.16.0",
    "plugins": {
        "pages": ">=2.0"
    },
    "message": "需要 {link:plugin:pages|Pages} 2.0 或更新的版本才能记录页面历史。"
}
```

`message` is written as an English source sentence and passes `t()` before rendering; to translate it, copy the whole sentence (including the `{}` syntax) into the plugin's own `i18n/<language>.json`. See [NomenCode](../nomencode.nomen) for the syntax.

## nomenCode

A plugin can register its own NomenCode syntax without touching the core. Once installed, enabled and autoloaded, the core registers it from this table:

```json
"nomenCode": {
    "tags": {
        "ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]
    },
    "functions": {
        "references": ["Nomen\\Plugin\\Cite\\Refs", "list"]
    },
    "directives": {
        "cite": {"bare": false, "strip": true}
    }
}
```

- `tags`: `{ref}...{/ref}`, callback `($inner, $context)`.
- `functions`: `{references}` / `{references:arg|arg}`, callback `($args, $context)`.
- `directives`: `@cite|...`, values same as `NomenCode::registerDirective()` options; write `"bare": true` to allow bare use.
- A callback returning a string has it escaped as plain text; returning `['html' => ...]` outputs it verbatim.
- You can also call `NomenCode::registerTag()` / `registerFunction()` / `registerDirective()` directly in `boot`; same effect. See [NomenCode](../nomencode.nomen) for the syntax.

## permissions

```json
"permissions": {
    "bookmarks.manage": {
        "label": "Manage bookmarks",
        "description": "Delete anyone's bookmarks",
        "defaults": {"user": true, "moderator": false}
    }
}
```

- Ability names use lowercase letters, digits and dots; a plugin prefix (`bookmarks.`) is recommended so they don't collide with the core or other plugins.
- `label` / `description` are dictionary keys, passed through `t()` when rendered.
- `defaults` only fills gaps where nobody has ruled: rules written in the admin and `config/permissions.php` both override it. A plugin upgrade changing its defaults won't silently revert the site owner's choices.
- Checks still only look at abilities: route middleware takes `['can:bookmarks.manage']`, or `Gate::can('bookmarks.manage')` in code. For "any of these" use `Gate::canAny()` / `Gate::userCanAny()` or middleware `can:a|b`.
- Register ownership checks in `boot` with `Permissions::register('bookmarks.edit', [...], $checker)`, or use `Permissions::owns()`.
- The `gate.groups` filter hook can add or remove a user's groups from an external source; `permissions.changed` fires after rule, role, custom group and membership changes so plugins can clear caches or sync external systems. Both are server-side only.

## settings

```json
"settings": {
    "endpoint": {
        "type": "url",
        "default": "https://example.com/hook",
        "label": "Webhook endpoint",
        "required": true
    },
    "retries": {"type": "int", "default": 3, "min": 0, "max": 20},
    "mode":    {"type": "enum", "options": ["fast", "safe"], "default": "safe"},
    "token":   {"type": "string", "default": "", "secret": true}
}
```

| Key | Description |
| --- | --- |
| `type` | `string` / `text` / `bool` / `int` / `float` / `enum` / `list` / `url` / `email` |
| `default` | Used when no value was stored; an invalid value falls back to the type's default and is logged |
| `label` / `description` | Dictionary keys |
| `required` | Rejects saving when submitted empty |
| `secret` | Not echoed back in admin exports; only a mask shows |
| `min` / `max` | Range for numeric fields |
| `max_length` | Truncation length for strings |
| `pattern` | Regex the string must match, e.g. `/^[a-z0-9-]+$/` |
| `options` | Candidate values for `enum` |

Values live in `config/plugins/<slug>.settings.json`, not in the plugin directory, so upgrading the plugin doesn't overwrite them. Reading and writing:

```php
use Nomen\Src\PluginSettings;

$endpoint = PluginSettings::get('bookmarks', 'endpoint');

// 后台表单：schema + 当前值一起拿，自己渲染
$data = PluginSettings::export('bookmarks');

// 提交：只收声明过的键，类型不对整批不写
$result = PluginSettings::save('bookmarks', $_POST);
// ['ok' => true, 'saved' => ['endpoint'], 'errors' => []]
```

The CLI can change them too:

```bash
php bin/nomen plugins settings bookmarks retries=5 mode=fast
```

## assets

```json
"assets": {
    "styles": {
        "base.css": {},
        "admin.css": {"when": ["/admin*"]}
    },
    "scripts": {
        "vendor.js": {"priority": 5},
        "portal.js": {"deps": ["vendor.js"], "when": ["/admin*", "/w/*"]}
    }
}
```

- Paths are relative to the plugin's `assets/` directory; `styles` only takes `.css` and `scripts` only takes `.js`.
- `deps` guarantees order by pointing at another file of the same kind; a typo is only logged, the asset isn't dropped.
- `when` is a path wildcard, `*` matches any characters; empty means site-wide. `/admin*` matches both `/admin` and `/admin/users`.
- A smaller `priority` outputs earlier; it's only compared between assets that have no dependency relationship.
- You can still register dynamically in `boot` with `Plugins::style()` / `Plugins::script()`; both merge and dedupe.

## schedule

```json
"schedule": {
    "sync": {
        "every": 600,
        "label": "Sync bookmarks",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "sync"]
    },
    "digest": {
        "daily_at": "03:10",
        "label": "Daily digest",
        "handler": ["Nomen\\Plugin\\Bookmarks\\Cron", "digest"]
    }
}
```

- Task ids without a dot get a `<slug>.` prefix automatically; `every` is in seconds, minimum 30.
- `daily_at` uses the site time zone's `HH:MM`; choose either it or `every`.
- Tasks show up in the task list on the admin settings page and run via `php bin/nomen schedule run`.
- For more control (dynamic registration, conditional tasks), the `schedule.tasks` hook is still available.

## lifecycle

```json
"lifecycle": {
    "install":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "install"],
    "enable":   ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "enable"],
    "disable":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "disable"],
    "upgrade":  ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "upgrade"],
    "uninstall": ["Nomen\\Plugin\\Bookmarks\\Lifecycle", "uninstall"]
}
```

- Only run from `php bin/nomen plugins enable/disable/upgrade/uninstall`; normal requests never touch them.
- Order: migrations → `install` (first time only) → `enable`. `enable` receives an argument telling whether it's the first install.
- `upgrade($from, $to)` is only called when the manifest version changed; `uninstall($purge)`'s `$purge` means the site owner asked to clear the site config.
- An exception in a callback aborts the enable / disable; the `enabled` list isn't written.
- Details and rollback in [Lifecycle](lifecycle.nomen).

## Common mistakes

| Symptom | Cause |
| --- | --- |
| The plugin list shows `enabled but failed to load` and the log says "not callable" | A class or method name in `hooks` is misspelled, or the `autoload` prefix doesn't match the `namespace` |
| Changes don't take effect | The files exist but weren't added to `enabled`; or opcache hasn't refreshed |
| `plugin.json` declares `specialPages` yet the page 404s | If the key casing is fine, check whether `handler` is callable; special-page slugs match lowercase |
| The description is still English on the Chinese site | `i18n/zh-hans.json` lacks that entry; the `description` key is the English source sentence itself |

When reading config / environment variables, **don't fall back with `?:`** on keys where 0 is a legitimate value (like an upper bound for a switch) — in PHP `"0"` is falsy, so a user-set 0 silently jumps back to the default with no error anywhere. Use `??` for arrays and an explicit emptiness check for environment variables:

```php
// 错：设 0 会被吞掉，永远拿到 64
$max = (int)(\Nomen\Src\Env::get('EXAMPLE_MAX') ?: ($config['max'] ?? 64));

// 对：0 就是 0
$env = \Nomen\Src\Env::get('EXAMPLE_MAX');
$max = ($env !== false && $env !== '') ? (int)$env : (int)($config['max'] ?? 64);
```
