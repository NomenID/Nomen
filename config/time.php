<?php
/**
 * Time and time zones.
 *
 * The database always stores UTC; this file only decides which zone is used for
 * display. Site-private file; upgrades and automatic updates never overwrite it.
 *
 * A zone may be an IANA name (recommended: PHP ships the full zone table and DST
 * rules) or a fixed offset such as '+08:00'. Empty / null means UTC.
 */
return [
    // Site zone: used for signed-out visitors, CLI, scheduled tasks, and maintenance windows.
    'timezone' => \Nomen\Src\Env::get('NOMEN_TIME_ZONE') === false || \Nomen\Src\Env::get('NOMEN_TIME_ZONE') === '' ? 'UTC' : \Nomen\Src\Env::get('NOMEN_TIME_ZONE'),

    // Let each user pick a zone under Settings -> Preferences; false = use the site zone everywhere.
    'user_timezone' => \Nomen\Src\Env::get('NOMEN_TIME_USER_ZONE') === false || \Nomen\Src\Env::get('NOMEN_TIME_USER_ZONE') === '' ? '1' : \Nomen\Src\Env::get('NOMEN_TIME_USER_ZONE'),

    /*
     * Zone used to convert legacy data to UTC once during an upgrade.
     *
     * Older versions stored server-local wall-clock time; new versions store UTC.
     * Before upgrading, set this to the zone the old data actually used (usually
     * the site zone). `bin/nomen upgrade` backs up the database, converts every
     * datetime column, and writes a marker in app_meta so it only runs once.
     *
     * null = use `timezone` above; if that is still the default UTC, fall back to
     * the PHP default zone from before boot. If the MySQL server zone differs
     * from PHP, set the old data's zone explicitly here.
     * Fresh installs can ignore this (the installer marks them as converted).
     */
    'legacy_timezone' => \Nomen\Src\Env::get('NOMEN_TIME_LEGACY_ZONE') ?: null,

    /*
     * Custom resolver: use it when the zone depends on the historical date,
     * unusual DST rules, or custom logic.
     *
     * Return a DateTimeZone, or a zone name / offset string. It is called every
     * time the site zone is needed, with the current UTC instant. Returning null
     * or an invalid value falls back to `timezone` above.
     *
     * Example:
     * 'resolver' => static function (DateTimeImmutable $utc): DateTimeZone {
     *     // +07:00 for one historical period, +08:00 otherwise
     *     return new DateTimeZone($utc < new DateTimeImmutable('1990-01-01') ? '+07:00' : '+08:00');
     * },
     */
    'resolver' => null,
];
