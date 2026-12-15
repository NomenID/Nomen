<?php
/**
 * Automatic update settings. This file is site-owned; automatic updates never
 * overwrite an existing copy.
 *
 * WARNING: if you have special needs (extra directories, custom backups, a
 * non-standard deployment):
 *   1. turn off automatic updates in the admin UI first;
 *   2. change the settings here;
 *   3. run `php bin/nomen update check` to confirm the new version is readable;
 *   4. then decide whether to re-enable updates or change the update flow.
 *
 * An empty feed means the official release feed; 'off' disables update checks
 * entirely. The feed may point at the official site or any static JSON with the
 * same shape (see docs/ops/auto-update.md).
 */
return [
    // Release feed; empty = official site. The official site serves this URL through the official plugin;
    // ordinary sites do not install it and just point feed at this URL. Use 'off' to disable checks.
    'feed' => \Nomen\Src\Env::get('NOMEN_UPDATE_FEED') ?: 'https://nomenid.org/official-api/releases/latest',

    // Release package directory; used to build nomen-<version>.zip when the feed omits download.
    'download_base' => \Nomen\Src\Env::get('NOMEN_UPDATE_DOWNLOAD_BASE') ?: 'https://dl.caellab.com/file/nomen/',

    // Minimum PHP version required by new releases; below this, automatic updates are skipped.
    'min_php' => '8.1',

    // Allowed automatic update range: patch = last component only (default); minor = second component too;
    // major = everything. The NOMEN_UPDATE_SCOPE environment variable overrides this.
    'scope' => \Nomen\Src\Env::get('NOMEN_UPDATE_SCOPE') ?: 'patch',

    // Minimum seconds between checks; when check_at is set, check once per day at that time instead.
    'interval' => 43200,

    // Fixed daily check time (HH:MM); empty = use interval.
    'check_at' => '',

    // Maintenance window (HH:MM-HH:MM); security/critical releases bypass it.
    // Midnight-crossing windows such as 23:00-02:00 are supported. Empty = any time.
    'window' => '',

    // How to use the window: allow = only install inside the window (default);
    // deny = do not install inside the window, allowed at other times.
    'window_mode' => 'allow',

    // Releases below this priority are only announced, not installed: security > critical > normal > feature
    'min_priority' => 'normal',

    // Notification mailbox; empty = admin settings, then admin_notify_email / the oldest admin account.
    'notify_email' => '',

    // Backup: if any step fails or exceeds a limit, the update aborts without touching site files.
    'backup' => [
        // Export the database with the same logic as `php bin/nomen backup` (SQLite uses VACUUM INTO).
        // Only disable this when you have external database backups; with it off, updates keep no DB snapshot.
        'database' => true,

        // Database export timeout (seconds); timing out aborts the update.
        'timeout' => 300,

        // Include avatars / proof images / developer icons in the file backup; disable for very large sites.
        'uploads' => true,

        // Maximum size of one file backup (MB); exceeding it aborts, so the disk cannot fill up.
        'max_mb' => 512,

        // How many file backups to keep.
        'keep' => 5,

        // Extra paths to back up (relative to the site root); files or directories.
        'extra' => [],

        // Path prefixes to exclude from backups (relative to the site root).
        'exclude' => [],
    ],

    // Extra paths that must never be overwritten or deleted (relative to the site root); directories end with /.
    'protect' => [],

    // Update package signatures: the .sig next to a release is verified with Ed25519; failure aborts the install.
    // For a self-hosted feed without signing tools, set this to false: only SHA-256 remains, i.e. trust the feed.
    'verify_signature' => \Nomen\Src\Env::get('NOMEN_UPDATE_VERIFY_SIGNATURE') !== '0',

    // Extra trusted signing keys: key_id => base64-encoded 32-byte Ed25519 public key.
    // Official packages use the built-in key; add your own when switching to a private feed.
    'trusted_keys' => [],

    // Update policy: a small signed file from the publisher stating from which version signatures are
    // mandatory, and allowing keys to be added / revoked without waiting for sites to upgrade.
    // Empty or 'off' = do not fetch; fall back to the local rule (a configured key requires signatures).
    'policy_url' => \Nomen\Src\Env::get('NOMEN_UPDATE_POLICY_URL') ?: 'https://nomenid.org/api/update-policy',

    // Update package size limit (MB)
    'max_package_mb' => 200,

    // Minimum free space required before updating (MB)
    'min_free_mb' => 100,

    // How long the maintenance page may stay up (seconds); it also expires if the process is killed.
    'maintenance_ttl' => 900,

    // Timeout for the update lock / interrupted-update detection (seconds)
    'lock_ttl' => 900,
];
