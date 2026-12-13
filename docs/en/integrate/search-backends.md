<h1>Search backends</h1>

The search plugin (`search`) queries the database directly by default and works right after installation. Once there are many pages you can switch to Meilisearch, OpenSearch or Elasticsearch.

**Confirm you really need it before switching engines**: the database engine still works at the scale of tens of thousands of pages (`LIKE` queries + indexes), while switching to an external engine means one more service to maintain, to back up and that can go down.

## Configuration

`config/plugins/search.json`:

```json
{
    "engine": "meilisearch",
    "per_page": 10,
    "cache_ttl": 300,
    "meilisearch": {
        "host": "http://127.0.0.1:7700",
        "api_key": "<search-key>",
        "index": "nomen_pages"
    }
}
```

| Key | Description |
| --- | --- |
| `engine` | `db` / `meilisearch` / `opensearch` / `elasticsearch` |
| `per_page` | Results per page, 1–50, default 10 |
| `cache_ttl` | Result cache in seconds, default 300; `0` disables the cache |
| `<engine>` | Connection parameters for the matching engine |

Parameters per engine:

| Engine | Keys |
| --- | --- |
| `meilisearch` | `host` / `api_key` / `index` |
| `opensearch` | `host` / `username` / `password` / `index` |
| `elasticsearch` | `host` / `username` / `password` / `index` |

`host` without a trailing slash is fine; the code handles it. `index` defaults to `nomen_pages`.

**If the engine is misconfigured or unreachable, it automatically falls back to the database**; the search page does not error, it is just slower. So when "Meili is configured but seems to have no effect", check the error log first.

## Building the index

```bash
php bin/nomen plugins search:reindex
php bin/nomen plugins search:reindex --fresh
```

- Without `--fresh`: only new documents are added (written over by slug).
- With `--fresh`: **first clears every document in the same-named index**, then pushes the full set.

When `engine` is `db`, this command does nothing and simply tells you no index needs to be built.

## The window of a full rebuild

`--fresh` is "clear in place, then refill": between clearing and finishing, search returns nothing. With only a few hundred pages it takes seconds; with tens of thousands it can take tens of seconds.

**If the site is large and you do not want an interruption**, do not use `--fresh`; do it in two steps:

1. Create a new index name by hand in Meilisearch (e.g. `nomen_pages_new`), point the `index` in `config/plugins/search.json` at it, and run a `search:reindex` without `--fresh` (the new index starts empty anyway).
1. After it finishes, change `index` back to the real name, swap atomically with Meilisearch's `POST /swap-indexes`, then delete the old index.

**Sites whose disk cannot hold both "old + new" copies have to decide for themselves**: `--fresh` leaves a gap, while swap needs extra space.

## Where Meilisearch lives

On a machine with HDDs, **the index must go on a fast disk**. Measured: putting Meilisearch's LMDB index on a slow disk took search latency from 60 ms to 9.6 seconds. Logs and backups with sequential access are fine on a slow disk; random-read-heavy data is not.

```bash
# confirm the data directory
grep -n "db_path\|--db-path" /etc/systemd/system/meilisearch.service
```

In production, give Meilisearch at least its own process and a `master_key`; use a read-only search key for `api_key` and never put the admin key in the plugin config — the plugin only needs to write documents and search.

## What goes into the index

The plugin pushes **published Pages pages**: title, summary, plain-text body, slug and updated time. If nothing at all can be found on the search page after `--fresh`, check in this order:

1. Whether the page is `published` (drafts never enter the index).
1. Whether the row count in `search:reindex` output matches the page count in the admin area.
1. Whether the `index` name in the engine matches the config (case, and whether an extra space slipped in).

## The search page

The mount point defaults to `/search` and can be changed in the admin "Endpoints". The query string is `?q=` and the page number is `?page=`.

You can also use the site API:

```
GET /nomen-api?action=query&list=search&srsearch=<keyword>
```

The results carry an `engine` field that shows which engine answered this time — useful when troubleshooting.

## Caching

`cache_ttl` defaults to 300 seconds. Search results are cached by "engine + keyword + page + per-page count", so:

- After editing page content, search only reflects it within at most 5 minutes; clear the cache to see it immediately.
- The cache backend is the site-wide one (Redis / files / database); without Redis it lands in files.

## Checklist

- [ ] `engine` is spelled correctly
- [ ] `host` is reachable from this site (`curl http://127.0.0.1:7700/health`)
- [ ] `api_key` is a search key, not the master key
- [ ] `search:reindex` was run and the counts match
- [ ] For a large site, the disk headroom and the empty window were confirmed acceptable before rebuilding
- [ ] The cache time was tuned to the content update frequency
