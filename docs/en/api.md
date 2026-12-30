<h1>Site API</h1>

`/nomen-api` is a read-only endpoint that lets programs read data, following MediaWiki conventions: `action=query` plus `meta` / `list` / `titles`. It always returns JSON in a fixed shape `{...}` and does not negotiate with the request headers. Descriptions in the help output, module descriptions, and error messages are always in English, regardless of the site language.

## Basic usage

```bash
# List all modules and parameters
curl -s 'https://your-site.example/nomen-api?action=help'

# Site information
curl -s 'https://your-site.example/nomen-api?action=query&meta=siteinfo'

# List pages
curl -s 'https://your-site.example/nomen-api?action=query&list=allpages&limit=20'

# Fetch page content
curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=content'

# Fetch page history
curl -s 'https://your-site.example/nomen-api?action=query&titles=start&prop=revisions&limit=10'
```

| Parameter | Description |
| --- | --- |
| `action` | `query` / `help` / plugin-registered actions; omitting it equals `help` |
| `format` | only `json` is supported (anything else returns 400) |
| `meta` | site-level information modules |
| `list` | list modules, supporting `limit` / `offset` |
| `titles` / `prop` | fetch fields by title; multiple values separated by `\|` |

`action=help` lists each module's access level, description, and parameters; see each module's entry for how its parameters work.

**Array parameters are dropped** (things like `?x[]=1`); every value is treated as a string.

## Modules

| Module | Shape | Content |
| --- | --- | --- |
| `meta=siteinfo` | query | site name, address, language, version, logo |
| `meta=version` | query | program version (`product` / `version` / `url`) |
| `list=allpages` | query | published Pages pages (requires the Pages plugin) |
| `list=search` | query | search published pages (requires the Search plugin) |
| `prop=info` | titles | page metadata |
| `prop=content` | titles | page body with `contentmodel` (`markdown` or `nomencode`) |
| `prop=revisions` | titles | page history (requires the Pages plugin) |

`allpages` / `info` / `content` / `revisions` are registered by the Pages plugin; `search` is registered by the Search plugin. Without a plugin, its modules don't exist. `siprop` on `meta=siteinfo` accepts `general` / `extensions` / `skins` / `rights`; `rights` also returns `groups`.

## Page fields

Each page entry from `allpages` and `info` contains `slug`, `title`, `summary`, `url`, `status`, `sort_order`, `created_at`, and `updated_at`. `prop=content` returns `content` and `contentmodel`; `prop=revisions` returns revisions newest first, and `content=1` adds each revision's body and content model. Whether page history is public follows the Pages `history` setting: when it is not public, non-admins get 403, and non-editors only see approved revisions.

## Rate limit and permissions

- **Site-wide 120 requests / minute / IP**; over the limit returns 429 + `Retry-After`.
- Access can be `public` (anonymous), `admin` (an administrator session, or an admin's OAuth Bearer token), or an ability name such as `users.manage` (the account behind the session or OAuth token must hold that ability).
- A plugin module with a wrong permission name **returns 500 outright**; it never defaults to allow.

## Master toggle

`api.nomen_api` in the admin "Settings"; on by default. When switched off the whole `/nomen-api` returns 404 — including plugin-registered modules.

If the site has external programs talking to this endpoint, confirm with them before switching it off.

## Errors

```json
{"error": {"code": "nosuchaction", "info": "Unknown action: foo"}}
```

`info` is always in English.

| code | Meaning |
| --- | --- |
| `badvalue` | invalid parameter (for example `format=xml`) |
| `missingparam` | a required parameter is missing |
| `nosuchaction` | no such action |
| `unknownmodule` | no such meta / list / prop module |
| `toomanyvalues` | too many titles in one request |
| `ratelimited` | rate limit triggered |
| `api-disabled` | master toggle off |
| `permissiondenied` | not enough permission |
| `internalerror` | a plugin wrote a wrong permission name or access level |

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
  "releases": [
    {
      "version": "1.20.3",
      "branch": "1.20",
      "priority": "security",
      "released_at": "2026-12-19T23:35:32Z",
      "download": "https://dl.caellab.com/file/nomen/nomen-1.20.3.zip",
      "sha256": "<64 hex>",
      "min_php": "8.1",
      "notes": "https://nomenid.org/w/version/1.20.3",
      "min_supported": "1.11.0"
    }
  ],
  "support": {
    "1.20": {
      "status": "active",
      "active_until": "2027-01-14",
      "security_until": "2027-06-14"
    }
  }
}
```

`releases` is ordered newest first; `support` is keyed by minor version line. `priority` is one of `security` / `critical` / `normal` / `feature`. The auto-update rules are in [auto-update](ops/auto-update.nomen).

## Pitfalls

- **`formatversion`**: the returned shape is always the `formatversion=2` style (object arrays); the `formatversion` parameter is not honored.
- **`continue`**: when a list doesn't fit, a `continue` is included; clients page with it, don't compute offsets yourself.
- **Too many titles at once**: dozens are fine, thousands time out — split them into batches.
- **Admin modules with OAuth tokens**: the token must have been issued to an admin account; a regular user's token gets 403 just the same.

## Checklist

- [ ] `action=help` lists the modules and their parameters
- [ ] External programs use `/nomen-api` instead of reading the database directly
- [ ] The rate limit is enough (120/minute/IP)
- [ ] Communicated before turning off the master toggle
- [ ] Modules with private data are all marked `admin`
