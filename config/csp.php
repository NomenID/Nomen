<?php
/**
 * CSP. Site-private file; existing copies survive upgrades.
 *
 * mode:
 *   off     send no CSP header
 *   report  send Content-Security-Policy-Report-Only: report only, do not block (default)
 *   enforce block for real
 *
 * Inline scripts or onclick handlers in a skin or plugin are blocked under enforce.
 * Run report for a while, read the violations in the log, then switch to enforce.
 */
return [
    'mode' => \Nomen\Src\Env::get('NOMEN_CSP_MODE') ?: 'report',

    // Violation report URL. Empty = no report-uri.
    'report_uri' => '/csp-report',

    // Extra sources appended to script-src, e.g. ['https://verify.example.com'].
    // Empty = only this site and inline scripts carrying the request nonce.
    'script_src' => [],

    // Extra sources appended to connect-src, e.g. ['https://api.example.com'].
    // Empty = same-origin requests only.
    'connect_src' => [],
];
