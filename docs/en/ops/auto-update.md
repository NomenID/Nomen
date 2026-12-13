<h1>Automatic updates</h1>

Automatic updates are enabled by default: the feed points at the official release source, the master switch in the admin is on, and once the scheduler is running, the site checks once every 12 hours. By default only the last component (patch) is installed automatically; the second / first component only gets a notice. `config/autoupdate.php` belongs to the site itself — neither automatic updates nor upgrade packages overwrite an existing copy.

> ⚠️ **Turn automatic updates off first if you have special requirements.** For example, a site with custom directories, a non-standard database, extra upload directories, or special backup requirements: first turn off the master switch in the admin, edit `config/autoupdate.php`, run `php bin/nomen update check` to confirm the feed is reachable, then decide whether to turn it back on or change the update flow. Don't edit configuration while automatic updates are running.

## Update feed

Leave `feed` empty to use the official release source; set it to `'off'` only if you want to stop checking for updates entirely:

```php
// config/autoupdate.php
return [
    'feed' => 'off', // 关掉更新检查；删掉这一项或留空则用官方源
    // ...
];
```

Older sites that upgraded with `'feed' => ''` in the file will check against the official source after the upgrade too — no manual change needed.

Environment variables can also override it:

```env
NOMEN_UPDATE_FEED=https://nomenid.org/official-api/releases/latest
NOMEN_UPDATE_SCOPE=patch
```

`/api/version` reports only the version this site is actually running. The official release information is served by the `official` plugin on the official site at `/official-api/releases/latest`, which reads the official site's `data/releases.json`. A normal site does not have this endpoint by default — just point `feed` at the official address (or at any static JSON in the same format). The official site needs the `official` plugin installed and enabled; normal sites don't. This plugin is **not distributed with the core release package**; the endpoint and the file it returns are written by hand in the official site's own `config/plugins/official.json`:

```json
{
    "base_path": "/official-api",
    "routes": {
        "releases/latest": "data/releases.json"
    }
}
```

At release time you only edit `data/releases.json`; the plugin itself stays untouched.

## What automatic updates are allowed to do

`scope` defaults to `patch`: **only the last component may change** (`1.7.0 → 1.7.1`).

| Value | Allowed to install automatically |
| --- | --- |
| `patch` (default) | Only `x.y.z → x.y.z+1` |
| `minor` | Second component also allowed (`1.7 → 1.8`) |
| `major` | First component also allowed (`1.x → 2.0`) |

Second / first component changes are only announced, not installed automatically; to allow them, explicitly change `scope` in the configuration, or set the `NOMEN_UPDATE_SCOPE` environment variable. This is the same idea as WordPress — security / minor versions automatic by default, majors opt-in — just more conservative by default.

## Priority

The feed carries a `priority` for every release:

| Priority | Meaning | Behavior |
| --- | --- | --- |
| `security` | Security fix | Bypasses the maintenance window, installed immediately |
| `critical` | Critical issue | Bypasses the maintenance window, installed immediately |
| `normal` (default) | Regular fix | Installed within the maintenance window |
| `feature` | Feature update | Notice only by default; installed automatically only when `min_priority` is set to `feature` |

`min_priority` defaults to `normal`, so `feature` releases are never installed automatically.

## Per-site schedule

All of it lives in `config/autoupdate.php`:

```php
'interval' => 43200,      // 每 12 小时检查一次（秒）
'check_at' => '03:30',    // 也可以改成每天固定时间；设置后优先于 interval
'window'   => '03:00-05:00', // 维护窗口；支持 23:00-02:00 跨午夜
'window_mode' => 'allow', // allow = 只在窗口内装（白名单）；deny = 窗口内不装（黑名单）
```

When `window` is empty, neither mode restricts the install time (by default it can install any time). `window_mode` defaults to `allow`; to invert it, write `deny` — for example `window => '09:00-18:00', window_mode => 'deny'` means no installs during office hours.

Times are computed in the PHP timezone (`date_default_timezone_get()`). `security` / `critical` releases are not limited by the window.

The scheduler itself calls `update.check` once an hour, and that task decides whether a real check should happen this time; without cron nothing runs automatically, and the admin shows a notice.

## Backup: no update if the backup fails

Two backups are made before an update; if either fails the update stops outright and site files stay untouched:

- **Database**: uses the same logic as `php bin/nomen backup` (`VACUUM INTO` for SQLite, `mysqldump` for MySQL); the file lands in `data/backups/` with permissions `0600`. A timeout (default 300 seconds) also aborts.
- **Files**: `data/updates/backup-<old-version>-<timestamp>.zip`, containing at least:
  - program files that would be overwritten / deleted;
  - the whole `config/` directory (including `installed.php`, `plugins.php`, `skins.php`, `autoupdate.php`);
  - `.env`, `public/.user.ini`, `public/assets/brand/`;
  - `plugins/`, `skins/`, `templates/`;
  - avatars / proof materials / developer icons (can be disabled with `backup.uploads`);
  - `data/oidc-key.json`, `data/build.json`, etc.
- The backup archive is reopened for an integrity check — both the entry count and the file list must match; if the size exceeds `backup.max_mb` (default 512 MB) the update aborts to avoid filling the disk.
- Use `backup.extra` to add extra site-owned files, and `backup.exclude` to leave them out.

### Protecting the site's own files: `protect`

Updates only know two kinds of files: **program files** follow the version, and **site-private files** are never touched. The latter are defined in `src/PackageRules.php` and include `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `data/`, `config/plugins/`, `public/nomen-install/`, the upload directories, and `public/.user.ini`. Automatic updates and `bin/nomen deploy` use the same rules.

Beyond that, if you put things on the site that the program doesn't know about — a custom home template `config/home-<slug>.php`, manually installed PHP dependencies, your own static pages — **list them in `protect` in `config/autoupdate.php`**:

```php
'protect' => [
    'config/home-acme.php',
    'public/assets/enterprise',
],
```

Listing a directory protects the whole subtree. Paths in `protect` are neither overwritten nor deleted during an update.

`vendor/`, `composer.json`, `composer.lock`, the other files under `config/`, and `public/assets/brand/` are "keep if present" — missing ones are only filled in — so manually installed dependencies won't vanish in an update. The only file that follows the new version is `config/app.php` (that's how the version number and new config keys are delivered).

**These rules are for the package-install logic.** If you bypass `bin/nomen deploy` and use `rsync --delete` instead, it doesn't know about `protect`, and site-private files will still be deleted. Either use `bin/nomen deploy`, or generate rsync arguments with `php bin/nomen deploy:exclude`.

**Rollback only restores program files.** Database migrations are incremental and are not automatically rolled back; if a migration fails, restore the pre-update database backup from `data/backups/`. Backups may contain password hashes and keys — keep them out of the web root and don't share them. Database backups are not cleaned up automatically; clear `data/backups/` manually from time to time.

## What one update does

1. Read `config/autoupdate.php` and the feed; compare version, scope, and priority.
1. Fetch the update policy once (`policy_url`, the official site by default) to determine whether this version must be signed and which public keys are trusted.
1. Download the release package to `data/updates/` and verify its SHA-256; refuse if no usable hash is available. If a signature is required, fetch the `.sig` from the same directory and verify it; stop at this step if it fails.
1. Extract safely (reject `..`, absolute paths, backslashes, symbolic links, and oversized packages); check the version inside the package.
1. Take the file backup and export the database; stop here if either fails.
1. Enter maintenance mode — visitors see 503; overwrite files, run core and plugin migrations, clear caches.
1. Leave maintenance mode and revisit `/api/version` to confirm the new version is live.
1. On success: write the update manifest, log to the activity log, send a success email. On failure: roll back files automatically, send a failure email.

Overwrites skip the site's own things. The full list lives in `src/PackageRules.php`; here's just an outline — duplicating it in the docs would only add a place that drifts:

- **Never overwritten or deleted**: `.env`, `config/installed.php`, `config/plugins.php`, `config/skins.php`, `public/.user.ini`, `data/`, `config/plugins/`, `public/nomen-install/`, avatar / proof material / developer icon directories
- **Keep if present**: `vendor/`, `composer.json`, `composer.lock`, files under `config/` other than `app.php`, `public/assets/brand/`
- **Follow the new version**: `config/app.php` plus the remaining program files not covered above

## Release package signatures

A `<package-name>.sig` file can sit next to the release package, holding an Ed25519 signature:

```json
{"key_id": "nomen-2026", "alg": "ed25519", "sig": "<base64，64 字节>"}
```

The signature covers the package's SHA-256 digest, not the whole zip. Public keys come from two places: the official key built into the core, and `trusted_keys` in `config/autoupdate.php` (32-byte public keys as `key_id => base64`).

Two keys are built in: `nomen-2026` (primary, fingerprint `9e806c401ddbb82a`) and `nomen-2027` (backup, fingerprint `a03b4a1b6818728c`); the fingerprint is the first 16 hex chars of the public key's SHA-256. The backup key is unused in normal operation; if the primary leaks, follow "Key rotation / revocation" in the next section.

- With no public key configured at all, signature verification is skipped and a log line is written — self-hosted feeds aren't blocked.
- With keys configured but no `.sig` from the feed, or a failed verification, this update aborts without touching site files.
- To turn it off entirely: set `verify_signature` to `false` (or the environment variable `NOMEN_UPDATE_VERIFY_SIGNATURE=0`). With it off, only SHA-256 is checked — trust goes entirely to the feed.
- Which versions must be signed and which keys count can also be adjusted by the "update policy" in the next section (the policy is signed too — if it can't be changed, it can't be changed).

The publisher signs in two ways:

```bash
# 打包时顺手签（NOMEN_SIGNING_KEY_ID 不给就是 nomen-2026）
NOMEN_SIGNING_KEY=/path/to/secret.txt NOMEN_SIGNING_KEY_ID=nomen-2026 \
  php code-scripts/build-dist.php

# 或者给已经打好的包补签
php bin/nomen release:sign nomen-1.11.3.zip --key-id=nomen-2026
```

If `build-dist.php` doesn't get `NOMEN_SIGNING_KEY` it prints "unsigned" and keeps packaging; a package like that, once published, will be refused by sites that have public keys configured.

The private key comes from the file `NOMEN_SIGNING_KEY` points to (a base64 64-byte private key); keep it out of the repository and CI. To generate a new pair:

```bash
php -r '$k = sodium_crypto_sign_keypair();
echo "public: ", base64_encode(sodium_crypto_sign_publickey($k)), "\n";
echo "secret: ", base64_encode(sodium_crypto_sign_secretkey($k)), "\n";'
```

Put the public key into `trusted_keys` (or have it built into the core), and store the private key in the file `NOMEN_SIGNING_KEY` points to.

## Update policy: whether to sign, which keys to trust

Some things shouldn't have to wait for a user to upgrade: a version you want to relax to "signature not required", or a leaked private key that must be disabled immediately. So before each update, a small — **also signed** — policy is fetched:

```
GET https://nomenid.org/api/update-policy
```

What comes back is the signed file itself, with `Cache-Control: public, max-age=1800` and an ETag; sites that have never signed a policy get a 404 and fall back to the local default. To change the address, edit `policy_url` in `config/autoupdate.php` (empty or `off` = don't fetch).

### What's in the policy

`php bin/nomen policy:sign` reads `data/update-policy.source.json` and writes `data/update-policy.json`:

```json
{
  "signed_from": "1.11.3",
  "unsigned": [],
  "revoked_keys": [],
  "add_keys": {},
  "expires_at": "2027-12-02T00:00:00Z"
}
```

| Field | Purpose |
| --- | --- |
| `signed_from` | This version and later must carry a `.sig`; older versions below it aren't chased |
| `unsigned` | Exceptions: versions explicitly allowed without a signature (e.g. snapshot builds that didn't get signed in time) |
| `revoked_keys` | Revoked `key_id`s — packages and policies signed by them are no longer accepted |
| `add_keys` | Additional public keys `key_id => base64`, usable without shipping a new version |
| `expires_at` | Expiry time; defaults to one year when omitted; after expiry the local default applies |

The signature covers `payload` (a canonical JSON blob in base64), wrapped in `{"payload": "...", "sig": {...}}`. Verification only uses **the built-in keys plus `trusted_keys`**, never keys the policy adds itself — trust can't be issued to itself.

### How the site uses it

- Fetched, verified, not expired: decide whether this version must be signed from `signed_from` / `unsigned`, and adjust the key set with `add_keys` / `revoked_keys`.
- Unreachable, unverifiable, or expired: fall back to the local default (with keys configured, a signature is required), leaving a line in the log. **Verification is never disabled just because the endpoint is down.**
- Cached locally for 6 hours (`data/updates/policy.json`); not every check hits the official site.

### Key rotation / revocation

1. Generate a new key (see the previous section), add the new public key to `add_keys`, and sign a new policy with **the old key that isn't revoked yet**.
1. Once sites fetch it, the new key joins the trust list; the next package can be signed with the new key.
1. When the old key leaks, sign another policy with the new key and put the old `key_id` into `revoked_keys`. Packages and policies signed with the old key are rejected from then on.

The order can't be reversed: add the new key first, then publish packages signed with it, and revoke the old key last. Doing it the other way leaves sites still holding the old policy unable to verify the new packages.

### Self-hosted feeds

A self-hosted mirror using official packages verifies with the built-in keys — nothing to change. If you package and publish everything yourself, two options:

- Sign your own policy: point `policy_url` at your own site, put your public key in `trusted_keys`, and sign with `php bin/nomen policy:sign`;
- Or skip it entirely: set `policy_url` to `off` and fall back to the local rule "a signature is required when keys are configured".

## Logs and status

All under `data/updates/`:

| File | Contents |
| --- | --- |
| `state.json` | Last check, pending version, failure records, end-of-support notice, last 10 results |
| `update.log` | One JSON line per step; rotated to `.1` past 2 MB |
| `manifest.json` | Which files the last automatic update installed (used to clean up old files next time) |
| `backup-*.zip` | File backups; the last 5 are kept by default |
| `update.lock` | Only one update process at a time |

The admin's "Settings → Update log" is a separate card: filter by ERROR / WARNING / INFO (the labels show counts), keyword search (over both step names and contents), 100 rows per page, newest first; "Download" returns the raw `update.log` (including the rotated `.1`), handy for grep when the page filters aren't enough. The panel auto-refreshes while an update is running and stops once the log hasn't been written for two minutes — no idle spinning.

From the CLI, `php bin/nomen update status` shows the last 10 entries.

## End-of-support notices

The feed can carry `min_supported` (the global floor), `support` (per branch), and `active_until` / `security_until` (feature-support and security-support end dates). When the current version is below `min_supported`, or its branch has reached `eol`, both the admin settings card and Site Health show a notice. A branch in its security-support period shows yellow in Site Health's "Nomen support" item, with the end date; feature support is green; "cannot determine" (not red) is shown when the feed is unreachable, the version is self-built, or the admin turned the feed off.

End-of-support branches aren't pushed straight to the newest version:

- The current branch still has a higher version (usually the last patch) → install that one first; only the check after that suggests crossing branches.
- Cross-branch upgrades are **never installed automatically**; the admin shows a suggested path, e.g. `1.7.3 → 1.8.5`, and the administrator clicks "Update now" or runs `php bin/nomen update run`.

## Failures and retries

- **Download failed, hash mismatch, extraction failed, disk full**: transient failures — no email the first time, retried automatically after an hour; a failure email goes out only after two consecutive failures.
- **Backup failed / backup too large / database export failed**: abort outright, files untouched.
- **Overwrite failed, migration failed, or the revisit shows the site didn't come back**: automatically extract the backup and roll back, send a failure email.
- **Rollback also failed**: send an urgent email; the admin keeps the failure record and pauses automatic retries of the same version.
- Afterwards you can click "Clear failure records" in the admin, or run `php bin/nomen update reset`.

## Manual operations

After the admin's "Settings → Automatic updates" finds a new version it shows "Update to x.y.z now". Clicking it only **queues** the job — the scheduler executes it in the next minute (core task `update.manual`) and the page polls progress. A manual install bypasses the master switch, `scope`, `min_priority` and the maintenance window, but still goes through preflight, file / database backups, and the failure memory; a version that failed last time needs "Clear failure records" first. A queued request that the scheduler doesn't pick up within 10 minutes is discarded.

```bash
php bin/nomen update status   # 看状态、上次结果、最近日志
php bin/nomen update check    # 只查版本，不安装
php bin/nomen update run      # 立即查并安装（仍受自动开关、scope、优先级、窗口限制）
php bin/nomen update reset    # 清除失败记录
```

## PHP without CA / the server can't reach the feed

Some PHP environments don't ship CA certificates, so the server's own requests to the feed fail (`update.log` shows `feed unreachable`). "Check in the browser" on the admin's "Settings → Automatic updates" lets the browser read the feed directly: it sends a single GET and displays the version number on the page. **The result only lives in the page's memory — nothing is written back to this site and "Update now" is not enabled** — installing still requires the server to reach the feed. To fix it properly, repair PHP's CA setup: update the system's `ca-certificates`, or set `openssl.cafile` / `curl.cainfo` in `php.ini`.

The feed (the official site's `official` plugin) responds to this GET with `Access-Control-Allow-Origin: *`; third-party feeds must allow cross-origin requests too, otherwise the browser can't read them.

## Feed format

Both shapes are accepted; the client decides which rules to use by whether `support` is present.

**Single entry** (old format, just one "latest version"):

```json
{
  "version": "1.7.1",
  "priority": "normal",
  "released_at": "2026-11-20T00:00:00Z",
  "download": "https://dl.caellab.com/file/nomen/nomen-1.7.1.zip",
  "sha256": "<64 位>",
  "min_php": "8.1",
  "min_supported": "1.7.0",
  "notes": "https://nomenid.org/w/changelog"
}
```

**Per-branch listing** (when maintaining several branches at once):

```json
{
  "version": "1.9.0",
  "min_supported": "1.8.0",
  "support": {
    "1.9": { "active_until": "2027-01-08", "security_until": "2027-06-08" },
    "1.8": { "active_until": "2026-12-20", "security_until": "2027-05-20", "last": "1.8.5" },
    "1.7": { "status": "eol", "last": "1.7.3" }
  },
  "releases": [
    { "version": "1.9.0", "branch": "1.9", "download": "https://dl.caellab.com/file/nomen/nomen-1.9.0.zip", "sha256": "<64 位>", "priority": "feature" },
    { "version": "1.8.5", "branch": "1.8", "download": "https://dl.caellab.com/file/nomen/nomen-1.8.5.zip", "sha256": "<64 位>", "priority": "security" }
  ]
}
```

`status` has only three values: `active` (releases continue normally), `maintenance` (security fixes only), and `eol` (no longer supported; may carry `last` pointing at the final version). Since 1.18, a branch can be described with just `active_until` / `security_until` (`YYYY-MM-DD`); the client computes the phase from the dates: past the security date means `eol`, past the feature date means `maintenance`, and the expiry day itself still counts as supported. An explicit `status: eol` ends support early; `status` is only used when there are no dates. `until` is equivalent to `security_until`, kept for older clients. Branches not listed are treated as `eol`.

How the client picks:

| Current state | What gets installed | Automatic? |
| --- | --- | --- |
| The current branch has a higher version | The highest in the current branch | Decided by `scope` (only the last component by default) |
| Branch `active` / `maintenance` with no higher version | Nothing | — |
| Branch `eol` or not in `support` | The nearest supported branch at the next level up, with an upgrade path | **No** — notice only |
| No `support` table (old format) | The global highest version | Decided by `scope` |

At release time, use `build-dist.php --feed=<existing releases.json>`: it merges this entry into `releases`, keeps `support`, and stamps every release with `min_supported`. Once dates pass you don't edit the file — the client downgrades by date; to end a branch early, write `status: eol` by hand.

Older clients (1.9.0 and earlier) read the list and take only the highest-versioned entry, behaving exactly as with the single-entry format — the new format won't break them.

## Two environment gotchas

- **Running cron as root is fine**: files written by the overwrite are automatically changed back to the owner of `public/index.php` — they don't end up owned by root.
- **When opcache has timestamp validation off** (`opcache.validate_timestamps=0`), FPM keeps running the old code after files update, and the revisit sees the old version and triggers a rollback. Either turn timestamp validation on (recommended), or reload PHP-FPM manually after an update.

## Troubleshooting

- **The admin says update checks are off**: `feed` in `config/autoupdate.php` is set to `'off'`, or the address isn't an http(s) address. Change it back to the official address (or remove the `feed` entry).
- **Always "already up to date" though the official site has released**: check whether the feed is reachable, or run `update check` to see the exact error.
- **The server reports "feed unreachable" but the browser opens it fine**: PHP is missing CA certificates — fix the CA setup first; temporarily, "Check in the browser" in the admin can show the version, but it can only notify, not install.
- **No email arrives**: the mail status in the admin "Settings" shows whether it's configured; `update.log` also has an `email` step.
- **The site is 503 after an update**: first check whether `data/maintenance.json` still exists (a normal update deletes it; it self-expires after at most 15 minutes); then look at the PHP error log and `data/updates/update.log`.
- **Want to turn it off entirely**: switch off the master switch in the admin, or set `feed` to `'off'`; already-installed versions are not rolled back.
