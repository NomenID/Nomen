<?php
/**
 * NomenCode settings. Optional: without this file the PHP parser is used.
 *
 * engine:    'php' (default), 'c', or 'auto'. 'c' uses the NomenCode binary
 *            or a running render daemon for rendering, and falls back to PHP
 *            on any failure.
 * socket:    path to a `nomencode daemon --socket` Unix socket. Preferred
 *            over binary: one render is a socket round trip, not a process
 *            launch. Empty disables the daemon.
 * endpoint:  host:port of a daemon listening on TCP, for Windows or another
 *            host. Ignored when socket is set.
 * binary:    absolute path to the nomencode executable. Used when no daemon
 *            answers. Empty disables the process fallback.
 * templates: expand {{Name|arg}} through the nomencode.template hook.
 * html:      allow HTML blocks and inline tags; content is filtered through a tag/attribute allowlist.
 * timeout:   seconds one C render may take before PHP takes over.
 * redirect_status: status used by @redirect when the directive names none.
 *            301 or 302. Pages answers 301 by default; the C command line
 *            serves 302, so set 302 here to match it.
 *
 * The daemon and the binary run with --safe: they never read site
 * configuration, never expand file templates and never start modules. Modules
 * in the standalone binary need --allow-modules on the command line.
 */
return [
    'engine' => 'php',
    'socket' => '',
    'endpoint' => '',
    'binary' => '',
    'templates' => true,
    'template_depth' => 16,
    'html' => true,
    'timeout' => 1.5,
    'redirect_status' => 301,
];
