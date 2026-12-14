<h1>Site API</h1>

`/nomen-api` is a read-only endpoint that lets programs read data, following MediaWiki conventions: `action=query` plus `meta` / `list` / `titles`. It always returns JSON in a fixed shape `{...}` and does not negotiate with the request headers.

## Basic usage

```bash
# List all modules
curl -s 'https://your-site.example/nomen-api?action=help'

# Site information
curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

# List pages
curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

# Fetch page content
curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'
```

| Parameter | Description |
| --- | --- |
| `action` | `query` / `help` / plugin-registered actions; omitting it equals `help` |
| `format` | only `json` is supported (anything else returns 400) |
| `meta` | site-level information modules |
| `list` | list modules, supporting `limit` / `offset` |
| `titles` / `prop` | fetch fields by title; multiple values separated by `\|` |

**Array parameters are dropped** (things like `?x[]=1`); every value is treated as a string.

## Core modules

| Module | Shape | Content |
| --- | --- | --- |
| `meta=siteinfo` | query | site name, address, language, version, skin, plugin list |
| `meta=version` | query | program version, PHP version, database type |
| `list=allpages` | query | published Pages pages (requires the Pages plugin) |
| `prop=info` | titles | page metadata |
| `prop=content` | titles | page content (Markdown) |

`allpages` / `info` / `content` are registered by the Pages plugin; without Pages those three don't exist.

## Rate limit and permissions

- **Site-wide 120 requests / minute / IP**; over the limit returns 429 + `Retry-After`.
- Modules have two permission levels: `public` (anonymous) and `admin` (an admin session, or an admin's OAuth Bearer token).
- A plugin module with a wrong permission name **returns 500 outright**; it never defaults to allow.

## Master toggle

`api.nomen_api` in the admin "Settings"; on by default. When switched off the whole `/nomen-api` returns 404 — including plugin-registered modules.

If the site has external programs talking to this endpoint, confirm with them before switching it off.

## Errors

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

| code | Meaning |
| --- | --- |
| `badvalue` | invalid parameter (for example `format=xml`) |
| `nosuchaction` | no such action |
| `ratelimited` | rate limit triggered |
| `api-disabled` | master toggle off |
| `permissiondenied` | admin required |

## Adding your own modules

See [plugin development / site API](plugin-dev/api.nomen).

## On sites without pretty URLs

The address becomes:

```
/index.php?page=nomen-api&action=query&list=allpages
```

The `page=nomen-api` segment is the route; the parameters after it behave like in normal mode.

## Version and release source

These are two small endpoints independent of `/nomen-api`:

| Endpoint | Description |
| --- | --- |
| `GET /api/version` | the version actually running on this site (`product` / `version` / `url`) |
| `GET /official-api/releases/latest` | the official release source, served by the official site's `official` plugin; normal sites don't have it by default |

The release source returns:

```json
{
  "product": "Nomen",
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 hex>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

`priority` is one of `security` / `critical` / `normal` / `feature`. The auto-update rules are in [auto-update](ops/auto-update.nomen).

## Pitfalls

- **`formatversion`**: the returned shape is always the `formatversion=2` style (object arrays); the `formatversion` parameter is not honored.
- **`continue`**: when a list doesn't fit, a `continue` is included; clients page with it, don't compute offsets yourself.
- **Too many titles at once**: dozens are fine, thousands time out — split them into batches.
- **Admin modules with OAuth tokens**: the token must have been issued to an admin account; a regular user's token gets 403 just the same.

## Checklist

- [ ] `action=help` lists the modules
- [ ] External programs use `/nomen-api` instead of reading the database directly
- [ ] The rate limit is enough (120/minute/IP)
- [ ] Communicated before turning off the master toggle
- [ ] Modules with private data are all marked `admin`
