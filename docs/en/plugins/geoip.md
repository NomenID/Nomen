<h1>GeoIP: country lookup by IP</h1>

The registration page pre-fills the country from the IP, and the activity log shows the sign-in location. It uses MaxMind's GeoLite2 database; **you have to install both the database and the PHP dependency yourself** — they aren't in the release package.

## Installing

It ships with the package and is enabled by default, but **without the dependency it idles**:

- `class_exists(\GeoIp2\Database\Reader::class)` is false → it just shows "database not installed" and doesn't error.
- The mmdb file is missing → same as above.

So "installed but nothing happens" is normal behavior, not breakage.

## Installing the dependency

```bash
cd /www/wwwroot/<站点>
composer require geoip2/geoip2:^3.4
```

- **Don't install 2.x**: with 2.x, when `names` is null it throws a `TypeError` and fatals outright.
- A domestic mirror is much faster: `composer config repos.packagist composer https://mirrors.tencent.com/composer/`.
- **Sites without composer**: download the three packages `geoip2/geoip2`, `maxmind-db/reader` and `maxmind/web-service-common` from GitHub and drop them into `vendor/` by hand, or just skip this plugin — it isn't required.

Then download the database (a MaxMind account is required; GeoLite2 is free):

```bash
mkdir -p data
curl -L "https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&license_key=<你的key>&suffix=tar.gz" \
  | tar xz -C /tmp
cp /tmp/GeoIP2-City_*/GeoLite2-City.mmdb data/
```

**Put it in `data/`** (that's the default location), not in `public/` — that's paid data and shouldn't be publicly downloadable.

## Checking the status

Admins visit `/special/geoip`: it lists whether the PHP library is present, the mmdb path, file size, database version and copyright date.

## What it actually changes

| Behavior | Description |
| --- | --- |
| Pre-fill the country on registration | Only affects sites with the `country` optional feature (`features.country`) |
| Show a location in the activity log | Adds a country / city column to sign-in records |
| Doesn't block sign-in | A failed lookup is just empty; a broken database never locks users out |

**It doesn't change the account's country field** — users can still change it by hand; the pre-fill is just convenience.

## Pitfalls

- **Keep the database up to date**. GeoLite2 updates weekly; left alone, city-level lookups drift after six months. Set up a cron job to pull it monthly.
- **Behind a CDN every IP is the CDN's**. If Cloudflare sits in front, you must set `real_ip_header CF-Connecting-IP`, or all visitors show up as Cloudflare's datacenter location.
- **IPv6**: the mmdb supports it, but the `ip_address` column in the log table is `varchar(45)` — don't change it to 15.
- **Privacy**: IP-based geolocation counts as personal data in some jurisdictions; mention it in the privacy policy.

## Checklist

- [ ] Ran `composer require geoip2/geoip2:^3.4`
- [ ] `data/GeoLite2-City.mmdb` exists and isn't 0 bytes
- [ ] `/special/geoip` shows "ready"
- [ ] The CDN passes through the real IP
- [ ] A way to update the database regularly
