<h1>The path of a single request</h1>

From the moment a visitor clicks a link until the browser gets the HTML, there are a fixed dozen or so steps. When debugging "why does this not take effect" or "why was I bounced to another page", walking through them in order beats sprinkling `var_dump` everywhere.

## The stages

| # | Where | What happens |
| --- | --- | --- |
| 1 | nginx | Static files are served directly; `try_files` hands everything else to `public/index.php` |
| 2 | `public/index.php` | Checks whether the site is installed; if not, 302 to `/nomen-install/` |
| 3 | Same as above | Loads `src/I18n.php`; the global `t()` is defined here |
| 4 | Same as above | Outputs the security response headers (nosniff / DENY / Referrer-Policy / CSP frame-ancestors) |
| 5 | `Session::start()` | Reads cookies, restores the session, decides whether to renew based on `login_ttl` / `login_max_ttl` |
| 6 | `I18n::init()` | Settles the language: `?lang` \> account preference \> cookie \> browser \> site default |
| 7 | `Plugins::boot()` | Reads `config/plugins.php`, validates `requires`, registers autoload / hooks / special pages / admin pages / mount points, then calls each plugin's `boot` |
| 8 | Core `Nav::add()` etc. | Registers core navigation and admin menus |
| 9 | The two gates | Email not verified → `/activate`; recovery mode → `/recovery/secure` |
| 10 | `new Router()` | Plugin routes are loaded first, core routes after (same-name core routes win); admin plugin-page routes come before the core ones |
| 11 | `Router::dispatch()` | Exact match → parameterized match → 404 if neither hits |
| 12 | Controller | Queries the database, verifies CSRF, prepares data |
| 13 | `Response::view()` | `Skins::template()` finds a template → renders into `$content` → `Skins::layoutFile()` finds a layout → outputs |
| 14 | `Url::filterHtml()` | Rewrites in-site links in no-pretty-URLs mode, then hands to the browser |

## The two gates (step 9)

Both run **before** routing, so plugin pages are also under their jurisdiction.

**The email verification gate**: an account that is signed in but has not verified a single delivery address gets 302'd to `/activate`, except for pages belonging to the activation flow itself. The allow-list is `/activate*`, `/logout`, `/settings/emails/verify*`.

Two exceptions are not blocked:

- `/nomen-api*`: the site API decides permissions by token itself; bounced to the activation page it could no longer be accessed programmatically.
- `/.well-known/openid-configuration` and `/oidc/*`: the OIDC discovery document and public keys must be reachable anonymously.

**The recovery mode gate**: once an account enters the secure-recovery flow, every **page-type GET** is pulled back to `/recovery/secure`; only `/recovery*`, `/2fa/*`, `/biometric/*`, `/settings/biometrics`, `/settings/emails/verify`, `/activate*`, `/logout` and `/captcha` pass. POST / AJAX are not blocked — the recovery actions themselves are POSTs; blocking them would break the endpoints.

To check these two states inside a plugin yourself:

```php
if (\Nomen\Src\RecoveryHelper::isActiveFor($userId)) {
    // 这个账号正在安全修复，插件自己的 POST 接口要不要拒？
}
```

## Route order

```php
$router = new Router();

Plugins::applyRoutes($router);   // 插件路由
Admin::applyRoutes($router);     // 插件后台页的数据接口
$router->get('/plugin-assets/{slug}/{path:.*}', ...);
// ... 核心路由
```

Plugin routes register first, but the core's later registration overrides them with **exact same-name paths**. So:

- Plugins cannot override core entries like `/login` and `/oauth/*` — that is intentional;
- Conversely, a plugin could use one very broad wildcard route to swallow a large share of addresses — do not do that.

## Rendering

`Response::view('login', $data, 'default')`:

1. `Skins::template('login')`: current skin → default skin → core `templates/`.
1. After `extract($data)`, the template is `require`d and buffered into `$content`.
1. `Skins::layoutFile('default')`: current skin → **default skin** (there is no core fallback, so a skin must ship all three layouts).
1. The buffered layout output passes as a whole through `Url::filterHtml()` — it only rewrites in-site links in no-pretty-URLs mode.

`Response::viewPartial()` goes through steps one and two, wraps no layout, and returns a string directly. Plugins use it to assemble their own partials.

## Where the hooks run

| Hook | When |
| --- | --- |
| `user.registered` / `user.login.succeeded` / `user.logout` | In the controller, around session changes |
| `nav.items` | When the layout calls `Nav::items()` |
| `layout.head` / `layout.body.start` / `layout.body.end` | While the layout renders (called by the skin) |
| `footer.links` / `footer.html` | In `Footer::render()` |
| `homepage.sections` / `homepage.links` | Home page rendering |
| `admin.*` | Before `/api/admin/*` returns data |
| `meta.tags` | After the meta in the head is assembled |

For the full list see [Hook reference](../hooks/index.nomen).

## The order to debug in

When something goes wrong, first locate the step:

| Symptom | Roughly which step |
| --- | --- |
| Keeps 302'ing to `/activate` | Step 9, the email gate |
| Keeps 302'ing to `/recovery/secure` | Step 9, recovery mode |
| 404 but the address is right | Step 11 did not match (plugin route not registered? pretty URLs not configured?) |
| 500 and the page is plain text only | `ErrorPage` fallback; look at the error log |
| Styles did not load | Step 1 (nginx blocked `/plugin-assets/`) or step 13 (assets not registered) |
| All in-site links turned into `?page=` | No-pretty-URLs mode is on; that is normal |
