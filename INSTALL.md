<h1>Installation</h1>

Nomen only needs one configuration file in the end: `config/installed.php`. It contains the database password and the pepper, **don't commit it and don't share it**.

There are two ways to install, with the same result: the web installation wizard (recommended) and the command line.

## Make sure the web root is `public/`

The entry point is `public/index.php`; the nginx / Apache root must point to `public/`.

If it points to the project root, you'll see the `index.html` at the root — it's there to remind you to change this, not a normal page.

Once the root points to `public/`, that file can no longer be opened and can be deleted. Delete the `index.html` at the project root; don't touch the files inside `public/`.

## URL rewriting (test before installing)

Step 1 of the installation page checks automatically. You can also visit `/__rewrite_probe` directly:

- Returns `ok` → URL rewriting works
- Returns 404 → not configured; every address except the home page (`/login`, `/special/version`) will 404

nginx:

```nginx
location / {
    try_files $uri $uri/ /index.php$is_args$args;
}
```

Apache: `public/.htaccess` already carries the rules; make sure `mod_rewrite` is enabled and the site allows `AllowOverride All`.

If `/login` returns 404 or errors right after installing, come back here first — don't suspect the program.

### Works without URL rewriting

When the virtual host won't let you change the configuration, you can still finish installing without URL rewriting: the site switches to query-string addresses (`index.php?page=login`, `index.php?page=admin`) — same functionality, just longer addresses.

The switch is `app.pretty_urls` in `config/installed.php`: `false` means query-string mode, `true` means short addresses. **If this key is absent, short addresses are assumed**, so an old site won't change every address on upgrade just because the key is missing. Once URL rewriting is set up, change this to `true`.

Note: the authorize URLs registered for OAuth apps must change accordingly; in query-string mode they are `https://your-domain/index.php?page=oauth/authorize` (the callback URL stays the same).

## Method one: web installation wizard

1. Put the code in the site directory (just unpack the release zip; `vendor/` and the frontend build are included)
1. Open the site in a browser; if it isn't installed, it redirects to `/nomen-install/` automatically
1. Seven steps: environment check → database → site → administrator → extensions → email (asks whether to configure it now) → confirmation In the site step you can fill in your own icon URL; leave it empty to use the Nomen icon. You can also change `app.logo` in `config/installed.php` after installing
1. Finish up as the page instructs after installing:
  - When PHP can write to `config/`, the page shows two buttons, "Enter site" and "Log in with the administrator account", and `installed.php` has already been generated
  - When it can't write, the page shows the content; download it as `installed.php` and upload it to `config/`
  - **Delete or rename `public/nomen-install/`** — leaving it means the installation page is open to everyone
1. From then on you can enter via the site home page or `/login`; the administrator account is the one you filled in during the wizard

## Method two: command line

```bash
php bin/nomen install
```

It asks for the database, site information, extensions to enable and the administrator account in turn, then creates the database, imports the schema, creates the administrator and writes `config/installed.php` and `config/plugins.php`.

It refuses when already installed; add `--force` to really reinstall. When run as root, the configuration file is chowned to the directory owner automatically, so PHP-FPM doesn't fail to read it.

## Preparing the database

MySQL 8, MariaDB 10.6+ and SQLite 3.35+ are supported; pick one when installing.

### SQLite

No database or account to create; just give a file path (default `database/nomen.sqlite`, relative paths are resolved from the project root). The directory must be writable by PHP; the installer creates the file itself. Concurrent writes rely on WAL + `busy_timeout`, which is enough for small sites; when the site is shared by several applications or written to frequently, MySQL / MariaDB is more stable.

### MySQL / MariaDB

The installer tries to create the database itself, but the database accounts created by control panels usually have no CREATE DATABASE privilege, so creating it first saves trouble. 宝塔 (BT) panel: Databases → Add database, pick `utf8mb4` as the charset.

Or do it yourself:

```sql
CREATE DATABASE `nomen` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'nomen'@'localhost' IDENTIFIED BY 'replace-with-a-random-password';
GRANT ALL PRIVILEGES ON `nomen`.* TO 'nomen'@'localhost';
FLUSH PRIVILEGES;
```

No need to import the schema by hand; the installer runs the schema for the chosen dialect (`database/schema.sql` or `database/schema.sqlite.sql`, 30 tables each).

## Frontend

The release zip already contains `public/assets/dist/`; skip this step. Only needed when deploying from source:

```bash
cd frontend
npm install
npm run build
```

## nginx

A sample is in `config/nginx.conf`. The key lines:

```nginx
root /path/to/nomen/public;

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

宝塔 (BT) panel users: Site settings → Rewrite, paste this line in. **Without the `try_files` rule only the home page opens; everything else like `/login` is 404.**

The `/plugin-assets/` block is for plugin static assets: many panels' default vhost includes a `location ~ .*\.(js|css)?$` block that intercepts by extension and looks for `/plugin-assets/**.css` on disk ahead of PHP; when it can't find it, it returns 404 and the plugin's styles and scripts all fail (the page opens but the styling breaks). The `^~` prefix match takes priority over regex, so this path always reaches PHP. If your vhost has no such static block, omitting it causes no side effects.

## Email

Verification codes, recovery links and notifications all go through SMTP. Fill in the `smtp` section of `config/installed.php` after installing, or override it with `.env` (see below).

Notification emails are sent from a queue (`notifications.email_sent_at`); a long-running process has to consume it:

```bash
php scripts/mail-drain.php
```

Bring it up with systemd or cron; only one instance may run at a time (the script locks itself with `scripts/mail-drain.lock`).

## Scheduled tasks

Plugins have periodic work (like Pages' sitemap pre-generation), driven by one cron entry:

```bash
* * * * * php /path/to/site/bin/nomen schedule run >/dev/null 2>&1
```

It works without this — tasks just have to be triggered manually in the admin area; once configured, you can see the heartbeat in the admin area under "Settings → Scheduled tasks". Details in `docs/ops/schedule.md`.

## Optional: GeoIP

The registration page pre-fills the country from the IP and the activity log shows locations, via `plugins/geoip`.

```bash
composer require geoip2/geoip2
```

Then download GeoLite2-City from MaxMind and put it at `data/GeoLite2-City.mmdb` (you must agree to its terms; the file doesn't go into the repo). Administrators can check the status at `/special/geoip`.

## Plugins and the admin area

In the "Extensions" step of the installation wizard you can tick the extensions to enable; the defaults are `open-platform` (developer portal) and `pages` (site docs). Tick `geoip` as needed. You can also edit `config/plugins.php` directly after installing.

- `php bin/nomen plugins list`: see plugin status and the commands plugins register.
- `php bin/nomen plugins migrate`: run a plugin's own `database/migrations`.
- `php bin/nomen plugins pages:sync`: add documents newly placed in the Pages plugin's `content/` to the database, without overwriting pages already edited.

The "Apps" page in the admin area can create OAuth apps without depending on the open platform; the "Endpoints" page lists protocol endpoints and plugin mount points — Pages' `/w` and the open platform's `/open` are visible there, and the paths that can be changed can be changed directly.

## Configuration overrides (`.env`)

`config/installed.php` is the main configuration; to temporarily override a single item, put a `.env` in the project root (format `KEY=value`), which takes priority over `installed.php`. Common keys: `APP_URL`, `BRAND_NAME`, `BRAND_LOGO`, `BRAND_COPYRIGHT`, `BRAND_PRIVACY_URL`, `BRAND_TERMS_URL`, `BRAND_DEVELOPER_GUIDELINES_URL`, `BRAND_SUPPORT_NAME`, `DB_*`, `SMTP_*`, `SUPPORT_EMAIL`, `ADMIN_NOTIFY_EMAIL`, `DEFAULT_SKIN`, `APP_LANGUAGE`, `FEATURE_*`. To switch databases use `DB_DRIVER=mysql|mariadb|sqlite`; SQLite additionally takes `DB_PATH`.

`APP_DEBUG=1` turns on debug mode: error pages show the exception type, message and call stack. **Only enable it while troubleshooting locally**; on a public site it exposes internal information like paths to visitors. Normally the error page only shows a generic message and an error code, which the administrator can search for in the PHP error log to find the full cause.

## Language

- In the "Site" step of the web wizard you can pick the **default language** (the one used when no browser language matches) and **whether users may switch on their own**; the CLI installer asks the same.
- Both are written to `app.language_default` / `app.language_allow_switch` in `config/installed.php`; editing these two keys by hand works the same. With `language_allow_switch` off, the whole site is locked to the default language: the language selector, `?lang=` and the language preference in accounts are all disabled.
- To change an installed site's default language, edit these two keys in `installed.php` — no reinstall needed.

## Optional features

Both of the following are **off by default**; tick them in the "Extensions" step of the installation wizard. You can also edit `app.features` in `config/installed.php` after installing:

```php
'app' => [
    // ...
    'features' => [
        'guardians' => true,   // family and minors guardianship: parental consent, parent email, family page
        'country'   => true,   // country / region at registration (including pre-fill from IP)
    ],
],
```

You can also override with environment variables: `FEATURE_GUARDIANS=1`, `FEATURE_COUNTRY=1` (`0` disables).

- With `guardians` off: registration no longer requires a parent email by age, activation is plain email verification, `/family` and family-related entries don't appear; the family branches in login, recovery and admin stats are disabled too.
- With `country` off: the country / region step disappears from registration and the field isn't shown in profiles. While `guardians` is still on, the platform default consent age (16) applies.
- Installed sites are off for both after upgrading. To keep family features working for existing users, remember to turn `guardians` on in `installed.php`.

GeoIP (looking up locations by IP) is already a plugin; if you don't need it, remove `geoip` from `config/plugins.php`.

## Upgrading

### Backup before upgrading

Upgrades only overwrite program files and don't touch runtime data, but make a backup anyway. Run this in the site root:

```bash
tar czf /tmp/nomen-backup-$(date +%F).tar.gz --ignore-failed-read \
  config data database public/assets/avatars public/assets/recovery public/assets/develops \
  skins plugins
mysqldump -u <database-user> -p <database-name> > /tmp/nomen-backup-$(date +%F).sql
```

- `config/`: `installed.php` is the site configuration and secrets; `brand.php`, `plugins.php`, `skins.php`, `plugins/*.json` are site customizations.
- `data/`: uploaded files, GeoIP data. `database/` only matters when using SQLite; the database file defaults to `database/nomen.sqlite`.
- `public/assets/{avatars,recovery,develops}/`: avatars, recovery request attachments, site and app icons. These three directories aren't in the release package; if `rsync --delete` covers them they get wiped entirely, and wiped files can't be recovered.
- If you installed plugins or skins that don't ship with the package, `plugins/` and `skins/` must be included too.

Keep backups outside the web root (`/tmp` or a dedicated backup directory). Putting them under `public/` is the same as publishing them.

### Upgrading with `bin/nomen deploy` (recommended since 1.9.1)

Since 1.9.1 you can install a local package directly with the command; it uses the same rules as the automatic updater:

```bash
php bin/nomen deploy /tmp/nomen-<version>.zip --dry-run   # first see: what gets overwritten, skipped, deleted
php bin/nomen deploy /tmp/nomen-<version>.zip             # run after confirming; backs up automatically and runs migrations
```

The "skipped" list printed by `--dry-run` is your site's own stuff: `config/installed.php`, `.env`, `data/`, the upload directories, `config/plugins.php`, `config/skins.php` and so on are never touched. Add `--sha256=<value>` to also verify the package's origin.

The manual overwrite flow below applies to older versions, or when you need to control the files yourself.

### Overwriting files

The following don't travel with the upgrade package; don't touch them when overwriting:

```
config/installed.php    site configuration and secrets; if overwritten, this file is authoritative
.env                    local overrides (ignore if you haven't changed it)
data/                   uploaded files, GeoIP data
public/assets/avatars/  avatars
public/assets/recovery/ screenshots in recovery requests
public/assets/develops/ site icon, app icons, third-party login icons
```

When overwriting with a sync method that deletes, like rsync, all of the above must be excluded; if you installed a custom skin, `skins/` and `public/assets/skins/` are excluded too.

**If you downloaded the zip**: overwrite the new package's files except the ones above. **If you use git**: `git pull`. Then run:

```bash
composer install --no-dev   # when dependencies changed
php bin/nomen upgrade
```

`upgrade` runs the core migrations and the plugin migrations together, then updates the version number in the database to the current program version.

- `migrate` only runs the SQL under `database/migrations/` that hasn't run yet, recorded in the `schema_migrations` table; a plugin's own migrations live in `plugins/<slug>/database/migrations/`, recorded in `plugin_migrations`.
- Dialect-specific migrations are distinguished by suffix: `.mysql.sql`, `.sqlite.sql`; a `.sql` without a suffix is dialect-neutral.
- If you forget to run the upgrade, the admin overview page shows a notice that the database version doesn't match the program; it disappears by itself after running.

Already-released migration files never run again; re-running `upgrade` is safe.

### Upgrading to 1.4.1

This version needs no manual database changes, but **you must run `php bin/nomen upgrade` once** (if you only overwrite files and skip it, login and logs will error):

- Four tables get an external id column `unid`: `users`, `activity_logs`, `account_recovery_requests`, `family_groups`; old rows are numbered automatically by `upgrade`. Sites with large log tables will find this step a bit slow (500 rows per batch); don't interrupt it midway.
- Admin URLs change from auto-increment ids like `/admin/users/3` to `/admin/users/01M7…`; old bookmarks land on the admin home page.
- Login behavior changed: by default a login lasts 30 days (renewed on each visit, up to 90 days); the "remember me" on the login page is replaced by "This is a public device". Sessions logged in before the upgrade expire when the browser closes; log in once more and you get a fresh 30-day session.
- `remember_me_ttl` in `config/app.php` was replaced by `login_ttl` (30 days) and `login_max_ttl` (90 days); if you edited that file yourself, merge these two lines in.
- Rollback: old program versions with a new database (the extra `unid` column is nullable) keep running; but in the schema for **newly installed sites** `unid` is `NOT NULL` — don't downgrade straight to 1.3.x, old code doesn't write this column.

## Troubleshooting

| Symptom | Cause |
| --- | --- |
| Home page only shows "Internal server error, please try again later" | Database unreachable: check `db` in `config/installed.php`, or `/www/wwwlogs/<domain>.error.log` |
| Home page opens, every other path is 404 | URL rewriting not configured: `/__rewrite_probe` returning 404 is the tell; add the `try_files` or .htaccess rules |
| Page opens but unstyled / blank | `public/assets/dist/` not built (the release zip includes it; source deploys need `cd frontend && npm run build`) |
| Keeps redirecting to the installation page | `config/installed.php` missing, or PHP can't read it (permissions) |
| No verification code arrives | SMTP not filled in, or `mail-drain.php` not running |
| SQLite reports `database is locked` | Write collision: make sure the database file's directory is writable and `database/nomen.sqlite-wal` wasn't deleted; switch to MySQL / MariaDB under heavy concurrency |
