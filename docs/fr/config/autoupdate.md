# config/autoupdate.php

> Cette page est générée par `code-scripts/docgen.php` ; régénérez-la après une modification du code — les modifications manuelles sont écrasées.
>
> Source : `config/autoupdate.php`

25 éléments au total.

## Éléments de configuration

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `feed` | `NOMEN_UPDATE_FEED` | https://nomenid.org/official-api/releases/latest | Release feed; empty = official site. The official site serves this URL through the official plugin; ordinary sites do not install it and just point feed at this URL. Use 'off' to disable checks. |
| `download_base` | `NOMEN_UPDATE_DOWNLOAD_BASE` | https://dl.caellab.com/file/nomen/ | Release package directory; used to build nomen-<version>.zip when the feed omits download. |
| `min_php` | — | 8.1 | Minimum PHP version required by new releases; below this, automatic updates are skipped. |
| `scope` | `NOMEN_UPDATE_SCOPE` | patch | Allowed automatic update range: patch = last component only (default); minor = second component too; major = everything. The NOMEN_UPDATE_SCOPE environment variable overrides this. |
| `interval` | — | 43200 | Minimum seconds between checks; when check_at is set, check once per day at that time instead. |
| `check_at` | — | '' | Fixed daily check time (HH:MM); empty = use interval. |
| `window` | — | '' | Maintenance window (HH:MM-HH:MM); security/critical releases bypass it. Midnight-crossing windows such as 23:00-02:00 are supported. Empty = any time. |
| `window_mode` | — | allow | How to use the window: allow = only install inside the window (default); deny = do not install inside the window, allowed at other times. |
| `min_priority` | — | normal | Releases below this priority are only announced, not installed: security > critical > normal > feature |
| `notify_email` | — | '' | Notification mailbox; empty = admin settings, then admin_notify_email / the oldest admin account. |

## Backup

if any step fails or exceeds a limit, the update aborts without touching site files.

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `backup.database` | — | true | Export the database with the same logic as `php bin/nomen backup` (SQLite uses VACUUM INTO). Only disable this when you have external database backups; with it off, updates keep no DB snapshot. |
| `backup.timeout` | — | 300 | Database export timeout (seconds); timing out aborts the update. |
| `backup.uploads` | — | true | Include avatars / proof images / developer icons in the file backup; disable for very large sites. |
| `backup.max_mb` | — | 512 | Maximum size of one file backup (MB); exceeding it aborts, so the disk cannot fill up. |
| `backup.keep` | — | 5 | How many file backups to keep. |
| `backup.extra` | — | tableau vide | Extra paths to back up (relative to the site root); files or directories. |
| `backup.exclude` | — | tableau vide | Path prefixes to exclude from backups (relative to the site root). |

## Autres

| Clé | Variable d'environnement | Valeur par défaut | Description |
|---|---|---|---|
| `protect` | — | tableau vide | Extra paths that must never be overwritten or deleted (relative to the site root); directories end with /. |
| `verify_signature` | `NOMEN_UPDATE_VERIFY_SIGNATURE` | 0 | Update package signatures: the .sig next to a release is verified with Ed25519; failure aborts the install. For a self-hosted feed without signing tools, set this to false: only SHA-256 remains, i.e. trust the feed. |
| `trusted_keys` | — | tableau vide | Extra trusted signing keys: key_id => base64-encoded 32-byte Ed25519 public key. Official packages use the built-in key; add your own when switching to a private feed. |
| `policy_url` | `NOMEN_UPDATE_POLICY_URL` | https://nomenid.org/api/update-policy | Update policy: a small signed file from the publisher stating from which version signatures are mandatory, and allowing keys to be added / revoked without waiting for sites to upgrade. Empty or 'off' = do not fetch; fall back to the local rule (a configured key requires signatures). |
| `max_package_mb` | — | 200 | Update package size limit (MB) |
| `min_free_mb` | — | 100 | Minimum free space required before updating (MB) |
| `maintenance_ttl` | — | 900 | How long the maintenance page may stay up (seconds); it also expires if the process is killed. |
| `lock_ttl` | — | 900 | Timeout for the update lock / interrupted-update detection (seconds) |
