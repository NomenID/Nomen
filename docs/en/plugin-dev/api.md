<h1>Site API</h1>

`/nomen-api` is a read-only interface for external programs to pull data, following MediaWiki conventions: `action=query` plus `meta` / `list` / `titles`. The core only provides site information; page-related modules are registered by the Pages plugin itself — other plugins can attach their own modules in `boot` the same way.

## Registering

```php
use Nomen\Src\Api;

public static function boot(): void
{
    Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
    Api::prop('bookmark', [Modules::class, 'fields'], 'public', 'Bookmark fields (titles)');
    Api::meta('bookmarks', [Modules::class, 'summary'], 'public', 'Bookmark count for siteinfo');
    Api::action('bookmark-count', [Modules::class, 'count'], 'public', 'Total bookmarks');
}
```

All four registration methods share the same signature: `(name, callback, access, description)`. Access has three values:

| Value | Who can read |
| --- | --- |
| `public` | Anyone, including anonymous |
| `admin` | An admin session, or `Authorization: Bearer` with an admin OAuth token |
| An ability name such as `users.manage` | The account behind the session or token holds the ability (register it first with `Permissions::register()`) |

**A wrong access name fails with 500 immediately** — it's never silently treated as public. That's deliberate: access-check mistakes must be loud.

Register the ability name in the plugin's `boot()`; the admin "Permissions" page then gains a column, and the site owner decides which group gets it:

```php
Permissions::register('bookmarks.manage', [
    'label' => 'Manage bookmarks',
    'description' => 'Delete and reorder other users\' bookmarks',
]);

Api::list('bookmarks', [Modules::class, 'bookmarks'], 'public', 'List bookmarks (limit / offset)');
Api::action('bookmark-purge', [Modules::class, 'purge'], 'bookmarks.manage', 'Purge all bookmarks');
```

## The four module types

### `action`

```php
public static function count(array $params): array
{
    return ['count' => Store::count()];
}
```

```
GET /nomen-api?action=bookmark-count&format=json
```

The returned array is used directly as the response body.

### `list`

```php
public static function bookmarks(array $params): array
{
    $limit = min(50, max(1, (int)($params['limit'] ?? 20)));
    $offset = max(0, (int)($params['offset'] ?? 0));

    return [
        'bookmarks' => Store::page($limit, $offset),
        'continue'  => Store::hasMore($offset + $limit)
            ? ['bookmarkcontinue' => (string)($offset + $limit)]
            : null,
    ];
}
```

```
GET /nomen-api?action=query&list=bookmarks&limit=10
```

The returned array is merged into `query`. A `continue` key is hoisted to the top level (as in MediaWiki) and the client uses it to paginate.

### `prop`

```php
public static function fields(array $titles, array $params): array
{
    $out = [];
    foreach ($titles as $title) {
        $out[$title] = Store::fields($title);   // slug => 字段
    }

    return $out;
}
```

```
GET /nomen-api?action=query&titles=a|b&prop=bookmark
```

The core builds `query.pages` in `titles` order and marks entries missing from your result as `missing`. **Ordering is guaranteed by the core** — you just return the array.

### `meta`

```php
public static function summary(array $params): array
{
    return ['bookmarks' => Store::count()];
}
```

```
GET /nomen-api?action=query&meta=bookmarks
```

Merged into the same level of `query`, good for small site-level statistics.

## Parameters

`$params` holds the parsed query parameters: besides `action` / `format`, `limit`, `offset` and `titles` are split and passed in for you — `titles` arrives as an array (split on `|`). **Don't assume omitted keys exist**; always supply defaults.

Clamp `limit` yourself. Don't let one request dump the whole table — the API is public and gets crawled.

## Errors

```php
Api::error(400, 'badvalue', 'limit must be between 1 and 50');
```

Errors are output uniformly:

```json
{"error":{"code":"badvalue","info":"limit must be between 1 and 50"}}
```

`error()` calls `exit` directly, so you don't need to `return` afterwards.

## Write operations

The core only handles **read** access. To offer write endpoints, secure them yourself:

- Session + CSRF: `Api::requireAdmin()` handles access; verify CSRF yourself with `Csrf::verify()`
- Bearer tokens: design your own; don't reuse other apps' tokens from `oauth_access_tokens`

Think twice before putting write endpoints on `/nomen-api`: its master switch is designed for read-only data, so when the site owner turns it off your write endpoints vanish with it. For write operations a separate ordinary route is usually clearer.

## The master switch

The admin "Settings" area has `api.nomen_api`, on by default. When it's off, the whole `/nomen-api` returns 404, including your registered modules.

`action=help` lists every module currently installed — **write the description (the fourth argument) clearly**; it's the only way people discover your module.

## Try it

```bash
curl -s 'https://example.com/nomen-api?action=help' | python -m json.tool
curl -s 'https://example.com/nomen-api?action=query&list=bookmarks&limit=5'
```

Without pretty URLs locally, the path is `/index.php?page=nomen-api&action=...` (see [no-pretty-URL mode](../config.nomen)).

## Checklist

- [ ] Every module has a description readable in `action=help`
- [ ] `limit` has an upper bound
- [ ] Passing `titles` 200 at a time doesn't blow up (query in batches)
- [ ] Public modules expose no user privacy (no email, IP or internal ids)
