<h1>GeoIP</h1>

Looks up the country and location by IP, used in two places: pre-filling the country on the registration page (needs the `country` feature) and showing the sign-in location in the activity log.

**The dependency and the database are not in the release package** — install them yourself. Without them the feature silently degrades; pages work as usual.

## Three steps

```bash
# 1. Install the library (don't install 2.x; it fatals when names is null)
composer require geoip2/geoip2:^3.4

# 2. Download the mmdb (needs a MaxMind account; GeoLite2 is free)
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/

# 3. Check the status
# An admin opens /special/geoip
```

The plugin is in `enabled` by default. Put the mmdb in `data/`, **not `public/`**.

## Degradation behavior

| Situation | Behavior |
| --- | --- |
| Plugin not enabled | no prefill; the log shows "unknown location" |
| `geoip2` not installed | same; `/special/geoip` shows the missing library |
| mmdb missing / corrupt | same; `[GeoIP]` in the log |
| Intranet / local IP | "local" or "unknown location" |

**Registration and sign-in are unaffected**; it's just one convenience feature less.

## Details

Dependency versions, mmdb updates, real IPs behind a CDN, privacy notes: see [official plugin / GeoIP](plugins/geoip.nomen).
