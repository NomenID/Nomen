<h1>Pages and routes</h1>

A plugin can expose addresses to the outside in three ways, each for a different purpose:

| Approach | Address | Best for |
| --- | --- | --- |
| Special page | `/special/<slug>` | Status pages, explanation pages, check pages for admins |
| Mount point + routes | Your own, default `/example` | The plugin's main entry, which the site owner may rename |
| Routes only | A fixed path | Internal endpoints, asset outputs, callback URLs |

## Special pages

Registering in the manifest is enough; no routes needed:

```json
"specialPages": {
    "example": {
        "title": "Example status",
        "access": "public",
        "handler": ["Nomen\\Plugin\\Example\\Status", "render"],
        "styles": ["/plugin-assets/example/status.css"]
    }
}
```

Slugs may contain slashes; `"pages/allpages"` means `/special/pages/allpages`, and the plugin's own prefix isn't required.

```php
namespace Nomen\Plugin\Example;

use Nomen\Src\Response;

final class Status
{
    public static function render(): string
    {
        return Response::viewPartial('@example/status', [
            'rows' => 42,
        ]);
    }
}
```

- The handler returns an **HTML string**; the core puts it inside the `templates/special.php` shell (the shell owns the title and breadcrumbs).
- `access` is `public`, `auth`, `admin`, or `can:bookmarks.manage` (for several abilities, `can:a|b`). `auth` 302s signed-out visitors to the sign-in page with a return link; `admin` additionally blocks non-admins; `can:` requires a signed-in user holding the ability.
- `styles` is a list of extra stylesheet URLs that appear in the page head; serve the stylesheet files yourself via routes or mount points.
- `title` is written as an English source sentence, passed through `t()` when rendered.

The beauty of special pages is there's nothing to manage: the address is fixed, nothing occupies navigation, and the shell matches the site skin. **Use a special page whenever you can instead of building routes yourself.**

## Mount points + routes

A mount point declares "which public address this plugin occupies"; the site owner sees and edits it on the admin "Mount points" page:

```json
"mounts": {
    "portal": {
        "path": "/example",
        "title": "Example portal",
        "description": "Bookmarks and notes",
        "access": "public",
        "config": "base_path"
    }
}
```

`config` refers to a key in `config/plugins/<slug>.json`. When the site owner changes the path it's written to that file and the plugin rereads it:

```php
public static function basePath(): string
{
    $path = \Nomen\Src\Plugins::mountUrl('example');

    return $path ?? '/example';
}
```

`mountUrl()` returns `null` when the plugin isn't installed; for use in your own site, just fall back to the default value.

Routes get registered in `boot`, taking the path from `basePath()`:

```php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Controller::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth']);
    Plugins::route('GET', $base . '/assets/{path:.*}', [Controller::class, 'asset']);
}
```

### Path parameters

`{name}` matches one segment (no `/`), `{path:.*}` matches several. Arguments are passed into the handler by **name**:

```php
final class Controller
{
    public function show(string $slug): void      // 对应 {slug}
    {
        // ...
    }

    public function asset(string $path): void     // 对应 {path:.*}
    {
        // ...
    }
}
```

The name must match what's inside `{}` exactly. Writing `$name` while the route says `{slug}` raises an argument error.

Two forms:

```php
Plugins::route('GET', $base . '/{slug}', [Controller::class, 'show']);   // 类会被实例化
Plugins::route('GET', $base . '/health', [Health::class, 'render']);     // 静态方法也行
```

### Middleware

The third argument is a middleware array:

| Name | Effect |
| --- | --- |
| `auth` | Signed-out visitors get a 302 to `/login` with a return link |
| `admin` | On top of `auth`, also requires an admin, otherwise 403 |
| `can:<ability>` | Requires the current user to hold the ability, otherwise 403; write `can:a\|b` to pass when any of several passes |

```php
Plugins::route('POST', $base . '/{slug}/delete', [Controller::class, 'destroy'], ['auth', 'can:bookmarks.manage']);
```

POST handlers must verify CSRF themselves (`Csrf::verify()`); the route layer doesn't do it.

## The two global gates

The unverified-email and "recovery mode" gates run before routing:

- Accounts with an unverified email get a 302 to `/activate`. Plugin pages aren't on the whitelist, **so don't plan to serve pages to unverified users**.
- When recovery mode is active, ordinary pages are blocked but your plugin's POST endpoints stay reachable. Decide for yourself where blocking is truly needed:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    Response::error(403);
}
```

## Route ordering

Plugin routes are registered **before** core routes, so a same-named exact path is overridden by the core. Therefore:

- A plugin can't override an address (that's deliberate);
- A very broad wildcard route (like `/{path:.*}`) would intercept every core address — don't do it.

## Static assets

Two kinds:

1. The `assets/` directory + `/plugin-assets/<slug>/<path>`; the core already registered it, you only declare styles:

```php
Plugins::style('example', 'example.css');
Plugins::script('example', 'example.js');
```

1. Register a route yourself to serve files (when permission checks are needed, or the files aren't under `assets/`). The core's `/plugin-assets/` only serves whitelisted types (css, js, images, fonts, json) and paths can't escape `assets/`.

Details in [Templates and assets](templates-and-assets.nomen).

## A complete example

```php
// plugin.json
"mounts": {
    "board": {"path": "/board", "title": "Board", "config": "base_path"}
}
```

```php
// src/Plugin.php
public static function boot(): void
{
    $base = self::basePath();

    Plugins::route('GET', $base, [Board::class, 'index']);
    Plugins::route('GET', $base . '/{slug}', [Board::class, 'show']);
    Plugins::route('POST', $base . '/{slug}/reply', [Board::class, 'reply'], ['auth']);
}
```

```php
// src/Board.php
final class Board
{
    public function index(): void
    {
        Response::view('@board/list', ['threads' => Threads::recent(20)], 'default');
    }

    public function show(string $slug): void
    {
        $thread = Threads::find($slug) ?? Response::error(404);

        Response::view('@board/thread', ['thread' => $thread], 'default');
    }

    public function reply(string $slug): void
    {
        Csrf::verify();
        // ... 写库
        Response::redirect(self::basePath() . '/' . rawurlencode($slug));
    }
}
```

`Response::view('@<slug>/<template>', $data, 'default')` uses the site's default layout; to ship a layout with the plugin, write `'@<slug>/<layout name>'` — skins can still override it.
