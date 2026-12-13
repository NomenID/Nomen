<h1>Compatibility and upgrades</h1>

## Where the version number lives

There is exactly one: `version` in `config/app.php`. `build-dist.php` takes the package name from it, `/special/version` displays it and `/api/version` reports it.

`/api/version` **only reports the version actually running on this site** (the `+qb` suffix of a quickbuild is returned verbatim too); it no longer splits into "latest stable / this site's version" tiers.

To tell whether a newer version exists, look at the release feed: on the official site the `official` plugin serves `/official-api/releases/latest` (reading `data/releases.json`); normal sites have no such endpoint by default — you only point `feed` in `config/autoupdate.php` at the official address. The release feed carries the download URL, SHA-256, priority and minimum supported version.

## Upgrade procedure

The safest way is to let the program install itself — it knows the site's private files, backs itself up and runs migrations itself:

```bash
# 1. 备份（库 + 文件），备份别放 web root
mysqldump --single-transaction -u<用户> -p <库> > /tmp/nomen-$(date +%Y%m%d).sql
tar czf /tmp/nomen-files-$(date +%Y%m%d).tar.gz -C /www/wwwroot <站点目录>

# 2. 装包：先预演，再执行
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run
php bin/nomen deploy /tmp/nomen-<版本>.zip

# 3. 验版本
curl -s https://<域名>/api/version
```

`deploy` and the auto-updater share the same `UpdatePackage`: the same rules, the same dry run, the same file backup. The "skipped" list printed by `--dry-run` is exactly the site's own stuff; not one byte of it is touched.

`upgrade` does four things: run the core migrations, backfill UNIDs (in batches of 500 rows), update the version record and clear temporary caches. It **will not** change anything under `config/` and will not touch plugins.

Plugins run separately:

```bash
php bin/nomen plugins migrate
```

### When replacing files by hand

Do not copy the exclusion list by hand; generate it with a command:

```bash
php bin/nomen deploy:exclude
```

It outputs a ready-made one-line rsync argument; the rules share their source with the package-install logic.

## Files fall into three classes

When installing a package, every file is handled according to three classes; the rules are written once, in `src/PackageRules.php`:

| Class | Examples | On package install |
| --- | --- | --- |
| Site-private | `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, upload directories, `public/.user.ini` | Never overwritten, never deleted |
| Keep if present | `vendor/`, `composer.json`, `composer.lock`, other files under `config/` except `app.php`, `public/assets/brand/` | Missing ones are added, existing ones are left alone |
| Program files | `src/`, `controllers/`, `templates/`, `locales/`, `public/`, `plugins/`, `skins/`... | Overwritten; ones the new version no longer wants are deleted per the manifest |

`config/app.php` is the one exception: it follows the new version — the version number and new config keys are delivered through it.

If the site has files the program does not know about (a custom home template, hand-installed dependencies), add them to `protect` in `config/autoupdate.php` and package installs will not touch them either.

**Why this lives in code rather than in documentation**: previously the packaging script, the deploy command and the ops docs each had their own exclusion list, so adding a site-private file meant editing three places. Miss one and the file gets deleted at the next deploy — it was not undocumented; it was documented three times, and then the copies drifted.

## What counts as a breaking change

| Change | Breaking | Why |
| --- | --- | --- |
| Adding a table / column (nullable) | No | Old data does not need touching |
| Adding a hook / argument (appended at the end) | No | Old callbacks ignore the extra arguments |
| Reordering hook arguments / removing a hook | Yes | Plugin callbacks receive misaligned data |
| Changing core table structure (dropping a column, changing a type) | Yes | Plugins may read that column |
| Changing required `plugin.json` fields | Yes | Old plugins can no longer load |
| Renaming a template variable | Yes | Templates overridden by skins get undefined |
| Adding a template variable | No (but skins do not use it) | Old templates ignore the new variable |
| Renaming `config/` keys | Yes | Old site config stops working and silently falls back to defaults |

Breaking changes belong in the `major` position and the upgrade docs must spell out how to migrate.

## Silent differences when upgrading old sites

More troublesome than a crash is "no error, but behavior changed":

- New keys missing from `config/installed.php` take default values. Usually fine, but watch out for keys like `pretty_urls` where **omitting it means true**.
- When a plugin's `requires.Nomen` is not satisfied it is **silently skipped**, with only a line in `error_log`. After an upgrade always run `php bin/nomen plugins list` and check for any that are `未启用`.
- When a skin lacks a layout, it falls back to the default skin, looking "styles are off" rather than erroring.
- `data/build.json` is the marker of a quick build; official packages do not carry it. When switching from a quick build to an official package, delete it, otherwise the version page keeps showing build info.

## No-pretty-URLs mode

`app.pretty_urls` in `config/installed.php`:

| Value | Behavior |
| --- | --- |
| `true` / omitted | Normal paths (`/login`) |
| `false` | Query-string mode (`index.php?page=login`) |

On sites without pretty URLs, `Router` takes the path from `$_GET['page']`, and `Response::redirect()` plus in-template site links are rewritten by `Url::filterHtml()`. **Plugins and skins do not need to change code for this**, but hand-written absolute addresses should go through `Url::to()`:

```php
$url = \Nomen\Src\Url::to('/example/list', ['page' => 2]);
```

A hand-written `<a href="/example">` is rewritten by `filterHtml()` in query-string mode (only addresses that do not correspond to a real file under `public/`), so usually there is nothing to worry about; but addresses assembled in JS cannot be rewritten — call `window.Nomen.url()` yourself.

## Runtime environment

| Item | Requirement |
| --- | --- |
| PHP | 8.1 / 8.2 / 8.3 (CI runs all three) |
| Extensions | `openssl`, `pdo_mysql` or `pdo_sqlite`; optional `gd`, `fileinfo`, `curl`, `redis` |
| MySQL | 5.7+ / 8.0 / MariaDB 10.3+ |
| SQLite | 3.35+ |

Without `openssl`, OIDC only issues plain OAuth (no id\_token); without `gd`, avatar uploads degrade to entering a link; without `fileinfo`, uploads fall back to extension-based detection; without `redis`, sessions and cache fall back to files / the database.

**All these degradations are silent**; `php bin/nomen doctor` lists what the current environment supports.

## Compatibility patterns for migrations

When writing a migration, assume "this site's version may be very old":

```sql
-- 好：可空列，老数据不用回填
ALTER TABLE `bookmarks` ADD COLUMN `note` text NULL;

-- 坏：非空列没有默认值，老数据直接违反约束
ALTER TABLE `bookmarks` ADD COLUMN `note` text NOT NULL;
```

Irreversible changes (dropping a column, changing a type) need their own version: first make every piece of code that reads it stop reading it, then delete it.

## Checklist

- [ ] Database and files were backed up before the upgrade, and the backup is not in the web root
- [ ] Both `upgrade` and `plugins migrate` were run
- [ ] `plugins list` shows no silently skipped plugins
- [ ] `/api/version` reports the new version
- [ ] No leftover `data/build.json` on the version page
- [ ] Spot-checked in-site links on the no-pretty-URLs site
