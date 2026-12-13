<h1>Reverse proxy and CDN</h1>

Sitting behind nginx + Cloudflare is the most common deployment. This page covers "the spots that must be paired up" and "where to look when something odd happens".

## Point root at public

```nginx
root /www/wwwroot/nomenid/public;
index index.php;
```

**root must be `public/`**, not the project root. The project root holds `config/`, `docs/` and `data/`; point it wrong and the whole site's passwords and configuration can be downloaded.

## Pretty URLs

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

- Without `try_files`: only the home page works, and every `/login` is a 404.
- Without `$uri/`: directory-style URLs (`/w/`) return 404.
- BT panel: Site settings → Pretty URLs, paste this block in.

Sites not using pretty URLs set `app.pretty_urls` in `config/installed.php` to `false` and use `index.php?page=` instead.

## Two paths that must be allowed through

```nginx
location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

**`/plugin-assets/`**: many panels' vhosts come with `location ~ .*\.(js|css)?$`, which grabs the request before PHP and looks for `/plugin-assets/xxx/portal.css` on disk, returning 404 when it is not there. The symptom is "the page opens, but all the plugin styles and scripts are missing".

The `^~` prefix match wins over regex, guaranteeing it reaches PHP.

**`/.well-known/`**: the OIDC discovery document. When it is not allowed through, "the discovery document 404s while every other OAuth endpoint works" — the integrator gets stuck at the first step, and it looks as if OIDC is not implemented.

## Real IP

Sessions, rate limits and sign-in protection all go by IP. With a CDN in front, PHP only sees the CDN's IP, which means the whole site shares one rate-limit bucket.

```nginx
set_real_ip_from 173.245.48.0/20;   # Cloudflare ranges; complete per the official list
real_ip_header CF-Connecting-IP;
```

After configuring, spot-check one entry in the logs to confirm the visitor IP is recorded. **Do not trust the first segment of `X-Forwarded-For`** — the client can write whatever it wants there; Cloudflare puts the real IP in `CF-Connecting-IP`.

A rate-limit pitfall: `login_ip_hard_limit` is 20 per minute. When the CDN does not pass through the real IP, everyone in one office signing in at the same time can trip it.

## Caching

| Content | Cache or not |
| --- | --- |
| HTML pages | Do not cache (dynamic, carries session state) |
| `/css/*` `/js/*` `/assets/*` | Cache; versioned through `?v=` |
| `/plugin-assets/*` | Cache; the version is the file's modification time |
| `/.well-known/*` | A short cache (5 minutes) is enough |
| `/oauth/*` `/api/*` | Never cache |

By default Cloudflare caches responses whose extension looks like a static asset. **To tell whether a URL is served from cache or fetched from origin**:

```bash
curl -skI -A 'Mozilla/5.0' https://example.com/css/style.css
# check cf-cache-status: HIT / MISS / BYPASS / DYNAMIC
```

`BYPASS` is not an error; it means this request skipped the cache and went to origin. `DYNAMIC` means dynamic content that is not cached.

**404s get cached too** (when the origin's 404 carries `Cache-Control`). If an old URL still 404s after it is fixed, first look at `cf-cache-status`. The way around it is to change the `?v=` so the URL changes.

When a static asset carries `Set-Cookie` (some WAFs add it), CF does not cache it. That is the panel WAF's behavior, not a Nomen problem.

## HTTPS

- HTTPS everywhere, with HTTP 301-redirected over. Set `base_url` to `https://`.
- `webauthn_origin` must match the browser's address bar, otherwise biometric registration fails with `SecurityError`.
- The OAuth `redirect_uri` must also be https (except for `localhost`).

## Sub-path deployment

**Not recommended**, but it works:

```nginx
location /nomen/ {
    alias /www/wwwroot/nomen/public/;
    try_files $uri $uri/ /nomen/index.php$is_args$args;
}
```

You also have to change `base_url` in `config/brand.php` to include `/nomen`, otherwise the generated links, canonicals and OAuth callbacks all point at the root path. Many places build absolute paths, and under a sub-path it is easy to miss one; use a subdomain whenever you can.

## File permissions

```bash
chown -R www:www /www/wwwroot/<site>
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
```

Directories that need write access: `data/`, `public/assets/{avatars,recovery,develops}/` and `public/assets/skins/`.

Files extracted from the release package are often 666; change them all to 644 before going live.

## Common panel interceptions

- **`.user.ini` is locked with `chattr +i`**: `rsync --delete` then reports error 23; exclude it when deploying.
- **Sensitive-file rules block by suffix**: URLs like `/license` or `/w/changelog` can be caught by such rules — the page has content but the status code is 404. Put the allow in the site's extension conf.
- **The panel rewrites the vhost**: after changing site settings in the panel, `grep` again to check whether the blocks above are still there.

## Checklist

- [ ] root points at `public/`
- [ ] `try_files` includes `$uri/`
- [ ] `/plugin-assets/` and `/.well-known/` are allowed through
- [ ] The CDN passes through the real IP
- [ ] HTML is not cached; static assets carry `?v=`
- [ ] `base_url` / `webauthn_origin` match the real URLs
- [ ] Files are owned by `www:www`; files 644, directories 755
