<?php
/**
 * Upload asset URLs. Site-private file; existing copies survive upgrades.
 *
 * Files stay under public/assets/ on this server; this only changes the URLs
 * Nomen prints. Serve or mirror those directories from the configured domain
 * yourself — Nomen does not upload or sync files to another host.
 */
return [
    // Base URL for every upload type, keeping the /assets/<type>/ path.
    // Example: https://static.example.com -> https://static.example.com/assets/avatars/a.png
    // Empty = relative URLs on this site.
    'base_url' => '',

    // Per-type URL prefixes; replaces /assets/<type>/ for that type.
    // Example: 'avatars' => 'https://avatars.example.com/u'
    'types' => [],

    // Upload types stored in two-character hash subdirectories (currently avatars).
    // Example: ['avatars'] -> /assets/avatars/ab/<unid>-<hash>.png
    // Empty = flat /assets/<type>/ directories; existing files are not moved.
    'buckets' => ['avatars'],

    // Replaced avatars stay on disk for this many days before the daily cleanup may
    // remove ones no account points at. 0 = keep them forever (no automatic cleanup).
    'avatar_retention_days' => 0,
];
