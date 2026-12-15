<h1>Installation</h1>

Two ways to install: the web wizard (recommended) and the command line. After installing, a few things are mandatory; skipping them leaves problems behind.

## Requirements

| Item | Requirement | Check command |
| --- | --- | --- |
| PHP | 8.1.X~PHP 8.5.X | `php -v` |
| Extensions | `openssl`, `mbstring`, `pdo_mysql` or `pdo_sqlite` | `php -m` |
| Optional extensions | `gd`, `fileinfo`, `curl`, `redis` | same as above |
| Database | MySQL 5.7+ / MariaDB 10.3+ / SQLite 3.35+ | `mysql -V` |
| Web server | nginx (Apache works too; the samples are nginx) | — |

Missing optional extensions **degrade**, not error: without `gd` avatar upload becomes entering a link; without `fileinfo` the file extension decides; without `redis` sessions and cache fall back to files. `php bin/nomen doctor` lists what's currently available.

Argon2 is optional too: when PHP wasn't built with Argon2, passwords automatically switch to bcrypt, with a `[SECURITY] password hashing config downgraded` line in the log. On hosts tight on memory you can set `memory_cost` to 19456 (19 MiB) in `config/passwords.php` and keep using Argon2id.

## 1. Put the files

```bash
cd /www/wwwroot
unzip nomen-<version>.zip -d nomenid
```

**Point the web root at `public/`, not the project root.** Pointed wrong, `config/` and `data/` are all downloadable.

```nginx
root /www/wwwroot/nomenid/public;
index index.php;

location / {
    try_files $uri $uri/ /index.php$is_args$args;
}

location ^~ /plugin-assets/ {
    try_files $uri /index.php$is_args$args;
}

location ^~ /.well-known/ {
    try_files $uri /index.php$is_args$args;
}
```

Missing `try_files` and only the homepage opens; missing `/plugin-assets/` and all plugin styles vanish; missing `/.well-known/` and the OIDC discovery document 404s.

## 2. Permissions

```bash
chown -R www:www /www/wwwroot/nomenid
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;
chmod -R 775 data public/assets/avatars public/assets/recovery public/assets/develops
```

Files extracted from the release package are often 666; **they must be 644**, otherwise the panel and scripts can't change them and they may be treated as executable.

## 3. Run the install wizard

Open the site root in a browser; it 302s to `/nomen-install/`. The steps:

1. **Environment check**: extensions, directory write permissions, PHP version. Fix the red ones first.
1. **Database**: enter host, database name, account, password. **Use a dedicated account for this database, not root**.
1. **Site information**: site name, address (starting with `https://`, no trailing slash), default language, whether language switching is allowed. This step also has a "short addresses" toggle — turn it off when the server has no pretty-URL rewrite.
1. **Administrator**: account, email, password.
1. **Extensions**: tick the plugins to enable.
1. **Email**: SMTP. Can be left empty and filled in later in the admin.
1. **Confirm**: review, then click install.

After installing, delete or rename `public/nomen-install/` (optional, but recommended for public sites).

## 4. Mandatory after install

### 1. Set pepper

```env
APP_PEPPER=<64 random characters>
```

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

**Once users exist, pepper must never change**: it participates in every password hash — changing it locks everyone out with no way back. The installer generates one, but **when migrating an old site from another program, confirm it's set**. If it isn't, the error log shows `[SECURITY] APP_PEPPER not configured`.

### 2. Turn off debugging

```env
APP_DEBUG=0
```

### 3. Configure SMTP

It works without it, just doesn't send (registration activation, password recovery and notifications are all silently skipped).

### 4. Check everything

```bash
php bin/nomen doctor
php bin/nomen plugins list
curl -s https://your-site.example/api/version
```

`doctor` reports the database connection, directory permissions, pepper and optional extensions.

Plugins like GeoIP and search need extra dependencies (geoip2 / mmdb, an external search engine); they run without them, just idling on features; how to install them is in [official plugins](plugins/index.nomen).

## 5. Command-line installation

Don't want the web wizard:

```bash
php bin/nomen install
```

It asks the same questions interactively. Suited to scripted deployments; afterwards the same four things above apply.

## 6. Upgrading

Since 1.9.1, `bin/nomen deploy` is recommended: it shares the rules with auto-update — dry run first, then automatic backup, skipping site-private files, running migrations on confirmation.

```bash
php bin/nomen deploy /tmp/nomen-<version>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<version>.zip
```

Overwriting manually:

```bash
# 1. Backup
mysqldump --single-transaction -u<user> -p <db> | gzip > /tmp/nomen-db-$(date +%Y%m%d).sql.gz
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot nomenid

# 2. Replace files, excluding these
#    config/installed.php  .env  data/  public/assets/{avatars,recovery,develops}/  config/plugins/
#    config/plugins.php  config/skins.php  public/.user.ini (locked by chattr +i)
#    config/autoupdate.php (if you changed the update source / backups / schedule)
#
#    The enabled lists in plugins.php and skins.php are site configuration, not release templates —
#    being overwritten by the package resets your enabled plugins / skins to the defaults.

# 3. Migrate
php bin/nomen upgrade
php bin/nomen plugins migrate

# 4. Verify
curl -s https://your-site.example/api/version
```

The site can also run [auto-update](ops/auto-update.nomen) itself: it backs up the database and files first, then overwrites, migrates and revisits.

Upgrade details and "what counts as a breaking change" are in [compatibility and upgrades](internals/compatibility.nomen).

## 7. Running one locally

It runs without nginx; PHP's built-in server is enough:

```bash
php -S 127.0.0.1:8002 -t public router.php
```

`router.php` simulates nginx's `try_files`:

```php
<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$target = __DIR__ . '/public' . rtrim($path, '/');
if ($path !== '/' && is_file($target)) {
    return false;
}
// PHP's built-in server sets SCRIPT_NAME to the requested path itself for addresses with extensions;
// under real nginx it's /index.php. Without this fix, /plugin-assets/*.css and /sitemap.xml 404.
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
require __DIR__ . '/public/index.php';
```

## Troubleshooting

| Symptom | Cause |
| --- | --- |
| Every page 404, only the homepage opens | `try_files` missing |
| Directory addresses (`/w/`) 404 | `try_files` missing `$uri/` |
| All plugin styles gone, pages open | the vhost has `location ~ .*\.(js\|css)?$` grabbing ahead of PHP; add `^~ /plugin-assets/` |
| 500 with `[nomen] [xxxxxxxx]` in the log | grep the error log with that number |
| Keeps 302ing to `/nomen-install/` | `config/installed.php` not generated; installation didn't finish |
| Nobody can sign in | the pepper changed, or the database and `installed.php` don't match |
| Chinese becomes question marks | the database connection isn't utf8mb4 |

## Checklist

- [ ] root points at `public/`
- [ ] `try_files` carries `$uri/`; `/plugin-assets/` and `/.well-known/` pass through
- [ ] File owner `www:www`, 644; writable directories 775
- [ ] `APP_PEPPER` is a random value stored somewhere safe
- [ ] `APP_DEBUG` is off
- [ ] SMTP configured (or deliberately not sending)
- [ ] `/api/version` responds
- [ ] Backup script scheduled
