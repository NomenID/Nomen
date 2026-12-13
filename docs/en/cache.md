<h1>Cache</h1>

The cache is an acceleration layer, not data storage. **When the cache is down, pages should not error — they just get slower.**

## The four backends

Admin "Settings" → "Cache":

| Value | Description |
| --- | --- |
| `auto` (default) | Redis when available, otherwise files |
| `redis` | force Redis; falls back to files when unavailable |
| `file` | files, in `data/cache/` |
| `db` | the `cache_items` database table |

The Redis database number comes from `redis.db` in `config/app.php`; `REDIS_DB` in `.env` overrides it. When several programs share one Redis, **give each site its own database**: with the same database number, even prefixing the keys only prevents accidental deletes — it can't stop `SCAN` / `DBSIZE` from seeing each other's keys.

Plugins can register their own drivers:

```php
\Nomen\Src\Cache::registerDriver('memcached', static fn() => new MyDriver());
```

A driver implements `Nomen\Src\Cache\Driver` (`get` / `put` / `forget`; a miss returns `null`). To support one-click flush from the admin, also implement `flush()` from `Nomen\Src\Cache\Flushable` — **deleting only your own keys**.

## Fallback chain

```
selected backend → file → none
```

Every fallback writes a `[cache] ... unavailable` line to the error log. `none` is not an error state: everything works, it just does a real lookup every time.

**Why fall back to files instead of giving up**: file cache has no external dependencies and almost never dies. When Redis goes down, the site shouldn't go down with it.

## What is cached right now

| Content | Key | TTL |
| --- | --- | --- |
| Version page `/special/version` | `special:version:<locale>` | 60 seconds |
| "Latest stable" check | `update_check.latest` | 30 minutes |
| Pages page list | `pages:v<generation>:all:<public\\|drafts>` | 10 minutes |
| Pages content HTML + table of contents | `pages:md:v<version>:<content hash>` | 7 days |
| Search results (with the search plugin) | `search:<sha1>` | `cache_ttl`, 300 seconds by default |

The version page has to read plugin / skin manifests and license files; caching for 60 seconds is enough to block repeated scans. **The key carries the locale**: it was missing before, and switching language turned the whole page English (fixed in 1.3.5).

Pages content cache is keyed by the **content hash**: changing one character makes a new key, and the old entry expires on its own.

## Invalidating when content changes

Every Pages create, edit, delete, import and directory-menu change calls `Cache::bump('pages')`: the generation number goes up by one, and every old key matching `pages:v<generation>:*` stops hitting immediately — no need to find them one by one. TTL is only a safety net.

Plugins that cache "a set of data that all dies on one change" should do the same:

```php
$key = 'bookmarks:v' . Cache::generation('bookmarks') . ':' . $id;
$items = Cache::remember($key, 600, static fn(): array => Store::items($id));

// After the data changes
Cache::bump('bookmarks');
```

## Flushing the cache

Admin "Settings" → "Cache" → "Flush cache". Only keys under **this site's prefix** are cleared:

- Files: delete `data/cache/*.cache`
- Database: empty `cache_items`
- Redis: `SCAN` out `nomen:cache:<site hash>:*` and delete those — **not `FLUSHDB`**, other programs may share the same database

If a plugin driver's backend doesn't implement `Flushable`, the admin says it's unsupported instead of pretending it flushed.

Equivalent command-line operations:

```bash
# File cache
rm -rf data/cache/*

# Redis: only this site's prefix (the database number is in REDIS_DB in .env)
redis-cli -n <REDIS_DB> --scan --pattern 'nomen:cache:<site hash>:*' | xargs -r redis-cli -n <REDIS_DB> unlink
```

When do you need to flush:

- After an upgrade the version page still shows the old number (waiting 60 seconds also works).
- Plugin / skin manifests changed but the version page didn't.
- Switched the cache backend; the old file cache is no longer read (you can manually delete `data/cache/`).

## Size and reclamation

The cache should never drag the site down because it "filled up". Each layer has its own cap:

| Backend | Reclamation |
| --- | --- |
| `file` | every write has a 1/50 chance to tidy up: expired files go first; if over `file_max_mb`, delete oldest-first down to 80% |
| `db` | expired rows are cleared on write; single entries over 8 MB are simply not cached |
| `redis` | every entry has a TTL and Redis expires it; single entries over 8 MB are simply not cached |

**Redis's `maxmemory-policy` is an instance-level setting: it doesn't look at prefixes or databases.** If the instance is set to `noeviction`, every write fails once memory is full (a cache write missing is a miss; a session write failing is being signed out). The prefix guarantees "when we flush, we only delete our own", but not "when it's full, it only evicts ours". On a shared instance set the policy to `volatile-lru` (only evict keys with TTLs), or give this site its own Redis instance.

## Configuration

| Item | Where |
| --- | --- |
| Backend choice | `site_settings.cache.backend`, admin "Settings" |
| File cache cap | `cache.file_max_mb` in `config/app.php` (default 64), or the `CACHE_FILE_MAX_MB` environment variable |
| Redis connection | the `redis` section of `config/app.php`, `REDIS_*` in `.env` |
| File cache directory | `data/cache/` |

When the Redis connection fails, sessions also fall back (`[Session] Redis unavailable, falling back to file storage`); those two are judged independently.

## Using it in plugins

```php
use Nomen\Src\Cache;

$value = Cache::remember('bookmarks:top', 300, static fn() => Store::top(10));
```

Four rules:

- **Give keys enough prefix and dimension** (`bookmarks:top`, not `top`). Several plugins share one cache space.
- **Set the TTL by "how old can the data be"**, not "the longer the better".
- **Don't cache things that must be live**: balances, permission checks and rate-limit counters must not go through the cache.
- **When a set dies together, use `generation` / `bump`**; don't `forget` one by one on save — missing one means long-lived dirty data.

## Pitfalls

- **Locale missing in the key**: multilingual sites get "whole page in English" bugs of this class, and they're hard to reproduce (you have to switch language to see it).
- **Mixing Redis and files**: after switching backends old keys aren't read; don't expect "switching back still hits".
- **Treating the cache as storage**: if a flush wipes it, don't use it as a data source.
- **Two caches each writing a copy**: don't cache the same data once in the core and once in a plugin — the invalidation logic will drift apart.

## Checklist

- [ ] Production uses Redis or `auto`
- [ ] Each program on one Redis uses a different database
- [ ] A shared Redis instance's policy is not `noeviction`
- [ ] Flushing only clears this site's prefix
- [ ] Plugin-written keys all have prefixes and TTLs
- [ ] The cache directory is monitored (the file cache has a cap, but the disk itself needs watching too)
