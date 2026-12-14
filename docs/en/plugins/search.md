<h1>Search: site search</h1>

Searches published documentation pages by keyword. By default it queries the database and works right after install; when pages grow, you can hook up Meilisearch / OpenSearch / Elasticsearch.

**Ships with the package but is disabled by default** — not every site needs a search box on its homepage.

## Installing

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

Without the Pages plugin it finds nothing (what it searches is the `pages` table).

## Configuration

`config/plugins/search.json` (without this file the database engine is used):

```json
{
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

The full configuration for switching to an external engine is in [search backend](../integrate/search-backends.nomen).

## Routes it opens

| Route | What it does |
| --- | --- |
| `GET /search?q=<词>&page=<页>` | The search page |
| `GET /nomen-api?action=query&list=search&srsearch=<词>` | API form |

The mount point defaults to `/search`; the Mount points page in the backend can change it.

## Commands

```bash
php bin/nomen plugins search:reindex            # 补新增的页面
php bin/nomen plugins search:reindex --fresh    # 清空后全量重建
```

With the `db` engine this command does nothing (the database needs no index).

## How it searches

| Engine | Behavior |
| --- | --- |
| `db` | `LIKE '%词%'` over the `pages` titles and bodies, with indexes and pagination |
| `meilisearch` | Pushes documents in and ranks by Meilisearch's relevance |
| `opensearch` / `elasticsearch` | Same, through their own HTTP APIs |

**When an external engine is unreachable it falls back to the database automatically**; the search page doesn't error, results and speed are just database-grade. So if you "configured Meili but it doesn't seem to take effect", check the error log first.

## Caching

Results are cached for `cache_ttl` seconds keyed by "engine + keyword + page number + per-page count" (default 300). After editing page content, search reflects it within at most 5 minutes. Setting `0` disables the cache.

## Pitfalls

- **Drafts aren't indexed**. Only `published` pages are pushed, so freshly written content not showing up is normal.
- **Chinese tokenization**: the database engine is `LIKE`, matching Chinese literally with no tokenization needed; Meilisearch needs the right tokenizer for Chinese, otherwise results get worse.
- **`--fresh` has a gap**: it wipes first, then fills, and search is empty during that window. If a large site needs zero downtime, don't use `--fresh`; see the index-swapping approach in [search backend](../integrate/search-backends.nomen).
- **You need to add the search page to the navigation yourself**. The plugin doesn't put an entry in the main navigation; add one with the `nav.items` hook, or simply leave it out of the backend menu.

## Checklist

- [ ] Added to `enabled`
- [ ] The Pages plugin is enabled too
- [ ] `/search?q=测试` returns results
- [ ] The external engine ran `search:reindex` and the counts match
- [ ] The navigation has an entry (if you want one)
