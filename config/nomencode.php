<?php
/**
 * NomenCode settings. Optional: without this file the PHP parser is used.
 *
 * engine:    'php' (default), 'c', or 'auto'. 'c' uses the NomenCode binary
 *            for rendering and falls back to PHP on any failure.
 * binary:    absolute path to the nomencode executable. Empty disables C.
 * templates: expand {{Name|arg}} through the nomencode.template hook.
 * html:      allow HTML blocks and inline tags; content is filtered through a tag/attribute allowlist.
 * timeout:   seconds one C render may take before PHP takes over.
 *
 * The C parser runs with --safe: it never reads site configuration, never
 * expands file templates and never starts modules. Modules in the standalone
 * binary need --allow-modules on the command line.
 */
return [
    'engine' => 'php',
    'binary' => '',
    'templates' => true,
    'template_depth' => 16,
    'html' => true,
    'timeout' => 1.5,
];
