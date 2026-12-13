<h1>Upgrade and release checklist</h1>

Code done, package built — the step where things actually go wrong is "deployment". Work through this checklist in order and it will stop most incidents.

## 1. Before releasing

- [ ] `git status` is clean, no unfamiliar temp files (`.tmp_*`, debug scripts)
- [ ] The version number was changed in exactly one place: `version` in `config/app.php`
- [ ] `php code-scripts/docgen.php --check` passes
- [ ] `php docs-internal/i18n/extract.php --check` passes
- [ ] `find . -name '*.php' -not -path './vendor/*' -exec php -l {} \;` reports no syntax errors
- [ ] If the frontend changed, it was built (`npm run build`) and the output is in `public/assets/dist/`
- [ ] Packaged: `php code-scripts/build-dist.php --priority=normal --min-supported=<minimum supported version>` (add `--skip-frontend` when the frontend didn't change)
- [ ] `dist/release.json` has been placed as `data/releases.json` on the official site (the automatic-update feed reads it)
- [ ] The package contains `vendor/` and `public/assets/dist/` (missing them makes the package much smaller, obvious at a glance)
- [ ] The package contains `.nomen-package.json` (automatic updates use it to verify the file manifest)
- [ ] Package size is close to the previous version (a big difference means something's missing)

## 2. Uploading

### Preferred: let the program install it (recommended)

```bash
# 传包到服务器任意位置，然后：
php bin/nomen deploy /tmp/nomen-<版本>.zip --dry-run   # 先看：覆盖什么、跳过什么、删什么
php bin/nomen deploy /tmp/nomen-<版本>.zip             # 确认后执行
```

It goes through the same `UpdatePackage` as automatic updates: the same "which files may not be touched" rules, the same dry run, the same backup and rollback. The "skipped" list that `--dry-run` prints is exactly the site's own stuff (`config/`, `vendor/`, upload directories…), not a single byte touched. This path **doesn't require you to remember an exclusion list**.

Add `--sha256=<value>` to also verify the package's origin; without it, the locally computed value is used and only integrity is guaranteed.

### Alternative: rsync (only for fine-grained control)

The one trap with manual rsync is that `--delete` handles both "in the package and on the site but a different version" and "on the site but not in the package" the same way. **Don't hand-copy the exclusion list** — generate it with a command:

```bash
php bin/nomen deploy:exclude
```

The output includes one line of ready-to-use rsync arguments. The rules come from `src/PackageRules.php`, shared with automatic updates, so they can't drift. The core is one rule: exclude `config/` entirely, only letting `config/app.php` through (that's how the version number and new config keys are delivered).

Whichever path you take, before uploading:

- [ ] Back up the live site: database + files, **backup in `/tmp`, not in the web root**
- [ ] If the site has automatic updates on, first confirm `data/updates/` has no update in progress (`update.lock` / `maintenance.json`), or temporarily turn off the master switch, so a manual deploy and automatic updates don't collide
- [ ] Compare md5 of the live files to confirm nobody else is editing (parallel changes are common)

## 3. Upload order

1. **Assets first, then templates**. Upload all CSS/JS, and only at the end upload the templates that reference the new `?v=`. The reverse produces "template references the new version, assets still old", and visitors get the old bytes.
1. Files extracted from the package are 666; after uploading, set them uniformly:

```bash
find . -type f ! -perm 644 -exec chmod 644 {} \;
chown -R www:www .
```

1. After uploading, verify md5 file by file — don't trust rsync's exit code alone.

## 4. After deploying

```bash
# 迁移
php bin/nomen upgrade
php bin/nomen plugins migrate

# 版本
curl -s https://example.com/api/version

# 页面
for u in / /login /w/download /special/version; do
  printf '%-20s %s\n' "$u" "$(curl -s -o /dev/null -w '%{http_code}' https://example.com$u)"
done

# 错误日志
tail -30 /www/wwwlogs/example.com.error.log
```

- [ ] `/api/version` shows the new version
- [ ] Home / sign-in / docs / version page all return 200
- [ ] Plugin assets return 200 (`/plugin-assets/<slug>/...`)
- [ ] No new `[nomen]` / `[Plugins]` in the error log
- [ ] Sign in once (really get in), not just see the page open
- [ ] The admin area opens and the dashboard data looks right

## 5. CDN

- [ ] The static assets' `?v=` changed and `cf-cache-status` isn't an old `HIT`
- [ ] HTML pages are `DYNAMIC` (not cached)
- [ ] After overwriting a same-named file (e.g. `nomen-x.y.z.zip`), the public sha256 matches the origin; if it doesn't, have the user clear that URL in the CF panel

## 6. Rollback

Think it through before touching anything:

```bash
# 文件回滚
tar xzf /tmp/nomen-files-<日期>.tar.gz -C /www/wwwroot

# 库回滚
mysql <库> < /tmp/nomen-db-<日期>.sql.gz     # 或者 gunzip -c | mysql
```

- **Migrations may not be rollback-able** (adding a column is tolerable; dropping one isn't). So destructive migrations get their own version — ship a round of "add only, no drops" first.
- After a rollback, run `php bin/nomen upgrade` to realign the recorded version, otherwise `/api/version` reports the wrong number.

## 7. Release notes

The changelog for users is grouped by "Added / Improved / Fixed", each item one plain sentence about **a change the user can feel** — no commit titles, no internal module names.

End with the artifact facts: file name, size, SHA-256, download address.

## Common incidents and prevention

| Incident | Prevention |
| --- | --- |
| Site-private files deleted (`config/home-*.php`, manually installed dependencies in `vendor/`) | Preview with `php bin/nomen deploy --dry-run`; don't pair `rsync --delete` with a hand-copied list |
| Upload directories deleted by `--delete` | If you must use rsync: generate the arguments with `php bin/nomen deploy:exclude` and check "would delete" in `--dry-run` first |
| `config/installed.php` / `config/plugins.php` overwritten | These two are in `PackageRules::PROTECTED_FILES`; package installs never touch them |
| Styles all gone after deploying | Assets before templates; check that `/plugin-assets/` is allowed through |
| A migration fails halfway | Back up first; write migrations re-entrant |
| Only looks new in your own browser | Check the CDN and `?v=` |
| Forgot to run migrations | `bin/nomen deploy` runs them automatically; for manual uploads, always add them, then curl the version |
