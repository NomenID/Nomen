<h1>Hooks</h1>

Hooks are seams the core opens deliberately, in two kinds: `run` means "something happened — notify listeners", and `filter` means "you can still change this value".

**Whether someone passes — password checks, two-factor, recovery review — is still decided by the core**; a plugin can't wave a user through verification. When you want to decide "should this sign-in be screened first" by IP, device or risk score, use `auth.login.pre` / `auth.register.pre`: they can only allow, reject, or require an extra human check — they never see the password and can't bypass the second factor.

## The two semantics

|  | Callback receives | Callback returns | Who it affects |
| --- | --- | --- | --- |
| `run` | Event arguments | `null` / `true` continues, `false` aborts | Only the callbacks after it |
| `filter` | The current value + context arguments | `null` leaves it, anything else replaces | The result the core receives |

`run` callbacks **may only return `null`, `true` or `false`**. Any other value — an array, a string — throws `UnexpectedValueException` and 500s the whole request. This is the easiest trap to fall into; something like `return $this->log(...)` is simply wrong.

`run` events are abortable by default (the first callback returning `false` stops all the rest). Returning `false` in an event declared `abortable: false` throws `RuntimeException` instead.

## Registering in the manifest

Three forms; priority defaults to 10, smaller numbers run first:

```json
"hooks": {
    "auth.notice": ["Nomen\\Plugin\\Example\\Hooks", "notice"],

    "user.registered": [
        ["Nomen\\Plugin\\Example\\Hooks", "sendWelcome"],
        ["Nomen\\Plugin\\Example\\Hooks", "syncProfile"]
    ],

    "userinfo.claims": [
        {"handler": ["Nomen\\Plugin\\Example\\Hooks", "addClaims"], "priority": 5}
    ]
}
```

You can also register in code (inside `boot`):

```php
use Nomen\Src\Hooks;

Hooks::add('user.login.succeeded', [Hooks::class, 'onLogin'], 10);
```

If the manifest can express it, don't write code: registrations in code are harder to find, and debugging means checking two places.

## Removing and replacing other callbacks

Plugins don't need to change each other's code; whichever loads later can remove what the other attached:

```php
use Nomen\Src\Hooks;

// 按回调摘，不管当时用的什么优先级
Hooks::remove('auth.notice', [SiteNotice::class, 'notice']);

// 只摘某个优先级上的
Hooks::remove('nav.items', [Plugin::class, 'items'], Hooks::LATE);

// 整个事件清空
Hooks::removeAll('homepage.sections');
```

`remove()` reports whether it actually removed anything. Old names registered via aliases (`Hooks::alias()`) count as well — you don't need to remove in two places.

To replace core behavior, attach your own implementation at `Hooks::EARLY` and then `remove()` the core callback. Core callbacks are marked with source `core`; `php bin/nomen hooks` shows who's on each event.

Priority constants: `Hooks::EARLY` (5), `Hooks::DEFAULT_PRIORITY` (10), `Hooks::LATE` (20). Plain numbers still work.

## Inspecting context inside a callback

```php
Hooks::add('pages.rendered', static function (string $html): string {
    if (Hooks::doing('pages.rendered')) {
        // 自己触发的，别再嵌套一遍
    }

    // 这个事件在这次请求里第几次跑；做「只处理第一次」很方便
    if (Hooks::did('pages.rendered') > 1) {
        return $html;
    }

    return $html . '<footer>...</footer>';
});
```

- `Hooks::did($event)`: how many times the event fired in the current request, including aborted runs.
- `Hooks::doing($event)`: whether you're inside this event's callback stack right now (useful with nested triggering).
- `Hooks::current()`: the name of the event currently running; returns `null` outside a callback.

## all: one hook for every event

For debugging, tracing or metrics you don't need to attach to events one by one:

```php
Hooks::add('all', static function (string $event, array $args): void {
    error_log('[hook] ' . $event);
}, 1);
```

It runs before every event and receives the event name and the argument array. **Return values are always ignored** and it can't abort anything — to change values, attach to the specific event. `all` itself never triggers `all` again, so there's no recursion.

## Writing a filter

The first argument is the current value, the rest is context:

```php
final class Hooks
{
    /** @param array<string,mixed> $claims */
    public static function addClaims(array $claims, array $user, array $scopes): array
    {
        if (in_array('profile', $scopes, true)) {
            $claims['team'] = 'docs';
        }

        return $claims;
    }
}
```

Returning `null` means "don't change it". To let others run first and tidy up last, set a larger `priority`.

**A `filter`'s return value is used as-is**, so when you inject strings into hooks like `meta.tags` or `layout.head`, escape any user input inside them yourself: `htmlspecialchars()`.

## A few common ones

### `auth.notice` / `homepage.sections`: injecting content into pages

```php
public static function notice(string $html): string
{
    if ($html !== '') {
        return $html;                       // 别人已经写了，不覆盖
    }

    return '<p class="notice">' . htmlspecialchars(t('Scheduled maintenance on Sunday.')) . '</p>';
}
```

`auth.notice` sits below the header on the sign-in and registration pages and works in both the PHP and Vue render paths — the easiest place to post an announcement. `homepage.sections` is an array; return an array of HTML fragments that get appended to the default home page body.

### `nav.items`: adding links to the navigation

```php
/** @param array<int,array<string,string>> $items */
public static function nav(array $items, ?int $userId): array
{
    if ($userId === null) {
        return $items;
    }

    $items[] = [
        'key'   => 'bookmarks',
        'href'  => '/bookmarks',
        'label' => t('Bookmarks'),
        'icon'  => 'file',
    ];

    return $items;
}
```

The PHP layout and the Vue shell share this result, so adding once covers both. `href` must be an in-site path or a full absolute URL.

### `user.registered` / `user.login.succeeded`: keeping your own record

```php
public static function registered(int $userId, string $username, ?string $email): void
{
    error_log("[example] 新用户 {$userId}");
}
```

A `run` callback with **no return value** returns `null`; don't write expressions other than `return true;`.

### `meta.tags`: adding meta tags

```php
/** @param array<string,string> $tags */
public static function tags(array $tags, string $layout): array
{
    $tags['og:image'] = 'https://example.com/card.png';
    $tags['robots'] = 'index,follow';

    return $tags;
}
```

Keys starting with `og:` are output as `property`, the rest as `name`. Values are escaped once.

### `oauth.authorize.quick`: skipping the consent page

This is a product-policy hook; its first argument is `null`:

```php
public static function quick(?string $decision, int $userId, array $client, array $scopes): ?string
{
    if ((int)$client['developer_id'] !== 1) {
        return null;                       // 不是第一方应用，走普通确认流程
    }

    return 'example-quick-login';          // 非空 = 免确认，回调地址会带 spicallogin=<这个值>
}
```

The returned string is sent to the integrating party as the `spicallogin` parameter, so don't put user information in it. Write your decision logic clearly; returning `null` by default is the safest.

Apps already authorized redirect straight away (the user agreed before); apps not yet authorized show an intermediate page first (a checkmark animation) then submit automatically. The intermediate page doesn't carry `spicallogin`, so the integrating party won't pop another prompt.

### `oauth.authorize.quick.settings`: the settings entry on the intermediate page

The intermediate page says quick sign-in "can be turned off anytime in settings"; this hook decides where that link points:

```php
public static function quickSettings(mixed $url, int $userId, array $client): string
{
    return '/special/quick-login';         // 只接受站内路径；空串 = 不显示链接
}
```

It only fires when `oauth.authorize.quick` granted quick sign-in and the intermediate page is being rendered. The core hardcodes no plugin's settings-page address.

### `oauth.scopes`: adding your own scopes

Return the complete "scope =\> consent-page description" map. The core ships `openid` / `profile` / `email` / `gender` / `birthdate` / `bot.keys`; add your own entries and they're picked up by the consent page, app registration and the OIDC discovery document alike:

```php
/** @param array<string,string> $scopes */
public static function scopes(array $scopes): array
{
    $scopes['bookmarks'] = 'Read and write your bookmarks';

    return $scopes;
}
```

A scope only controls "can it be obtained"; add the actual data yourself in `userinfo.claims` (`/api/userinfo`) or `oidc.claims` (id\_token). The app must also check the scope when registering, otherwise it's dropped from authorization requests.

## Sign-in / registration risk control: `auth.login.pre` / `auth.register.pre`

These two are "screen it" hooks that return an array:

| Key | Description |
| --- | --- |
| `decision` | `allow` (let through), `block` (reject), `challenge` (require a human check), `degraded` (a dependency is unavailable) |
| `message` | The finished message shown to the user; when empty, the core uses its built-in fallback |
| `payload` | Only merged into AJAX failure responses for the front end to handle (e.g. trigger a proof-of-work) |

```php
public static function screenLogin(array $screen, array $context): array
{
    if ($context['method'] !== 'password') {
        return $screen;                    // 只管密码登录，其它入口放行
    }

    if (risk_ok($context['ip'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '登录尝试被拒绝，请稍后再试',
        'payload'  => ['reason' => 'risk'],
    ];
}
```

`auth.login.pre` covers password, email-code and third-party sign-in; `auth.register.pre` covers the core registration page and third-party first-time account creation. `context` provides `identifier`, `accounts` (only `id` / `username` / `email`), `ip` and `user_agent` — **no password**. Returning `challenge` makes that client require an image captcha on its next attempt.

When your risk service itself is unavailable, pick a policy explicitly: return `allow` (let through) or `degraded` (reject and say the service is unavailable). Don't let exceptions escape the hook — that would 500 everyone's sign-in.

To record failure counts or report risk results, use `auth.login.failed` (`message, userId, context`). Use `user.login.succeeded` for successful sign-ins and `user.registered` for successful registrations.

`auth.page` (`page, context`) fires before the sign-in / registration / temporary-key pages render — good for setting device cookies or pre-seeding challenge state. It only runs when those pages actually render, not on every request.

## Intercepting password / recovery flows: `user.password.change.pre` / `recovery.submit.pre` / `recovery.review.pre`

These three hooks share the same decision shape as sign-in risk control, but there's **no `challenge`** — password and recovery flows have no human-check entry. `decision` can only be `allow` (let through), `block` (stop this operation) or `degraded` (a dependency is unavailable); `message` is the finished message and `payload` only merges into AJAX failure responses.

`user.password.change.pre` fires before a new password hash is written and covers four entry points, distinguished by `context.source`: `settings` (change password in settings), `recovery` (change password through recovery), `email_code` (email-code reset) and `admin` (admin reset, which additionally provides `admin_id` / `admin_username`). `context.new_password` is the **new password in plaintext** — good for weak-password or breach-database checks; be careful not to log it. The core's length, confirmation and old-password checks all run before this; what the plugin screens is "passed validation but the policy forbids it".

`recovery.submit.pre` fires before a recovery request is written to the database or notifications are sent; `context` holds `user_id`, `username`, `account_email`, `contact_email`, `description`, `birth_match` / `gender_match`, `attachments`, `ip` and `user_agent`. When blocked, the user returns to the request page with their entries kept and no ticket is created.

`recovery.review.pre` fires before an admin approves, rejects or resends a recovery link; `context.action` is `approve` / `reject` / `resend`, with `request` (the ticket row), `user` (the account row), `admin_id`, `admin_username` and `note` also provided. Good for site policies like "high-risk tickets must be double-checked by two admins".

```php
public static function screenPasswordChange(array $screen, array $context): array
{
    if ($context['source'] === 'admin') {
        return $screen;                    // 管理员重置不走普通用户的密码策略
    }

    if (!password_is_leaked($context['new_password'])) {
        return $screen;                    // decision 仍是 allow
    }

    return [
        'decision' => 'block',
        'message'  => '这个密码出现在泄露库里，换一个',
    ];
}
```

## Human check: `auth.human_check`

If your site wants to replace the core's arithmetic captcha with something like proof-of-work or a third-party challenge, use this filter:

```php
public static function humanCheck(array $check, array $context): array
{
    if ($context['page'] === 'register' && $context['stage'] === 'render' && pow_available()) {
        return ['required' => false, 'verified' => false]; // 不显示验证码
    }

    if ($context['stage'] === 'verify' && pow_passed()) {
        return ['required' => true, 'verified' => true];   // 已经通过，跳过验证码
    }

    return $check;
}
```

- `required`: whether a captcha is needed this time; `false` hides the input field on the page.
- `verified`: the plugin has already completed the human check; `true` makes the core skip verifying the captcha.
- `context.page` is `login` / `register`; `context.stage` is `render` (rendering the page) / `verify` (on submit).
- The defaults are the core's original behavior: sign-in decides by IP frequency, registration always requires it. Non-array returns or exceptions fall back to the defaults.

## SEO and response headers

### `meta.robots`: controlling noindex

Return an array of directives. The admin layout is already `noindex, nofollow` by default; other pages can decide per path:

```php
/** @param string[] $directives */
public static function robots(array $directives, string $layout, string $path): array
{
    if (str_starts_with($path, '/preview/')) {
        return ['noindex', 'nofollow'];
    }

    return $directives;
}
```

The directives are joined into `<meta name="robots" content="noindex, nofollow">`; an empty array means don't output this tag. `meta.tags` can also change `robots`, but `meta.robots` is more explicit — prefer it for per-path decisions.

### `http.headers`: response headers like CSP, HSTS

```php
public static function headers(array $headers, string $kind): array
{
    if ($kind === 'view') {
        $headers['Content-Security-Policy'] = "default-src 'self'";
    }

    return $headers;
}
```

`kind` is `view` / `json` / `redirect`. An array of values sends multiple headers with the same name; newlines in header names and values are stripped.

### `response.html` / `robots.txt` / `sitemap.xml`

- `response.html` (`html, layout`): before the full-page HTML is output; good for injecting analytics scripts or rewriting links site-wide.
- `robots.txt` (`body`): return the complete body; you can append `Disallow`.
- `sitemap.xml` (`xml`): return the complete XML.

## Request lifecycle

These hooks don't serve a specific feature; they're seams into **the request itself**:

| Hook | Type | Arguments | Use |
| --- | --- | --- | --- |
| `request.before` | run | `method, path` | Before route matching; return `false` to say you've already output a response and no further matching happens |
| `route.not_found` | run | `method, path` | Before the catch-all 404 when no route matched; return `false` to say you handled it |
| `api.request` | filter | `params` | After `/nomen-api` parameters are merged, before validation; can change parameters |
| `api.response` | filter | `data` | Before a normal `/nomen-api` response is encoded |

`request.before` suits maintenance pages, IP blocks and whole-site redirects; `route.not_found` suits custom permalinks and old-URL redirects. When either returns `false`, **you must send the response yourself** (`Response::redirect()` / `Response::view()` / `echo` all work) — otherwise visitors get a blank 200.

## Account change notifications

`user.password.changed` (`userId, source`), `user.email.changed` (`userId, oldEmail, newEmail`), `user.profile.changed` (`userId, profile, before`), `user.avatar.changed` (`userId, oldAvatar, newAvatar`) and `user.deleted` (`userId, username, email`) fire after the corresponding action succeeds. `source` is `settings` / `recovery` / `email_code`; use it when you need to distinguish where a password change came from. The avatar hook passes a file name without the `/assets/avatars/` prefix. These hooks run after the database write; the deletion hook runs before deletion.

## Hooks of your own

A plugin can also open its own hooks for other plugins to plug into. Declare them in `plugin.json` first:

```json
{
    "provides": {
        "bookmarks.saved": "书签保存之后",
        "bookmarks.page.rendered": {
            "description": "书签页正文渲染完之后",
            "type": "filter",
            "args": "html, userId"
        }
    }
}
```

A string value is just a description; an object can carry `type` (`run` / `filter`), `args` and `since`.

Rules:

- Hook names must start with the plugin slug plus a dot (`bookmarks.`); the core logs non-conforming names and skips them.
- Declaration is only registration; actually firing still means calling `Hooks::run()` / `Hooks::filter()`:

```php
Hooks::run('bookmarks.saved', [$userId, $bookmarkId]);
$html = Hooks::filter('bookmarks.page.rendered', $html, $userId);
```

- You can also register in code inside `boot`; same effect:

```php
Hooks::define('bookmarks.saved', [
    'owner'       => 'bookmarks',
    'type'        => 'run',
    'args'        => 'userId, bookmarkId',
    'description' => '书签保存之后',
]);
```

- Other plugins subscribe like any normal hook, either in the manifest's `hooks` or in `boot`.
- `php bin/nomen hooks` lists the core hook catalog (types and arguments), **runtime** listeners, which hooks plugins declared and which are deprecated; `php bin/nomen hooks bookmarks.saved` shows a single hook's type, arguments and listeners. The core catalog comes from `src/HookCatalog.php`; docgen generates it from `hooks.json` and CI checks it for staleness.

### Renaming and deprecating: `Hooks::alias()`

When renaming a hook, don't just delete the old name — older plugins would silently stop working. Add an alias:

```php
Hooks::alias('bookmarks.saved', 'bookmarks.saved.v2', '2.0.0');
```

Both directions work: firing the new name still runs old listeners, and firing the old name runs new ones; the first use of the old name writes a deprecation notice to `error_log`. **Arguments must stay compatible** — an alias only changes the name, not the order or meaning of the arguments.

## All hooks

The complete list grouped by domain (types, arguments, timing, triggering files) is in [Hooks reference](../hooks/index.nomen). It's generated; when a hook is removed from the code and the docs lag behind, CI reports an error.

## Debugging

First confirm the plugin is loaded:

```bash
php bin/nomen plugins list
```

Then check whether the hook is registered. The fastest way is to temporarily put this at the first line of your callback:

```php
error_log('[example] hook fired: ' . __FUNCTION__);
```

`error_log` writes to the server error log, not to the page. Remove it after debugging.

If a hook doesn't seem to work on Vue-rendered pages, first sort out which render path it is: `auth.notice` runs on both paths, while the `admin.*` batch only affects the data returned by `/api/admin/*` — page caches or front-end state can make it look dead.
