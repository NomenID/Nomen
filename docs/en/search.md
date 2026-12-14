<h1>Search</h1>

Search is a bundled plugin (`plugins/search/`) that is**not enabled by default**. It searches the published pages of the Pages plugin; drafts never appear.

## Enabling

```php
// config/plugins.php
'enabled' => ['open-platform', 'geoip', 'pages', 'search', 'totp-qr'],
```

```json
// config/plugins/search.json（不写也能用，全走默认值）
{
    "base_path": "/search",
    "engine": "db",
    "per_page": 10,
    "cache_ttl": 300
}
```

`base_path` is the mount point; the admin "Mount points" page can change it too.

## Engines

| `engine` | Description |
| --- | --- |
| `db` (default) | Runs `LIKE` against the `pages` table; title hits rank first. Nothing to install |
| `meilisearch` | `meilisearch.host` / `api_key` / `index` |
| `opensearch` | `opensearch.host` / `username` / `password` / `index` |
| `elasticsearch` | Same as OpenSearch; configuration goes in the `elasticsearch` section |

When an external engine cannot be reached, it**automatically falls back to `db`**, writing only one log line; the search box never 500s.

## Building the index

```bash
php bin/nomen plugins search:reindex            # 补新增
php bin/nomen plugins search:reindex --fresh    # 清空后全量
```

`db` does not need an index. `--fresh` has a window (clear first, then fill); how large sites achieve zero downtime is covered in [Search backends](integrate/search-backends.nomen).

## API

```
GET /nomen-api?action=query&list=search&q=安装&page=1&limit=10
```

Returns `total`, `engine` and `results` in `query.search` (`slug` / `title` / `summary` / `excerpt` / `url`).

## Details

Configuration options, caching, Chinese tokenization and the rebuild window: see [Official plugin / Search](plugins/search.nomen) and [Search backends](integrate/search-backends.nomen).
