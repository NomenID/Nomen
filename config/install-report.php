<?php
/**
 * One-time install report. The installer sends the site host and the Nomen
 * version once, after the site is installed. Local hosts, private addresses
 * and reserved addresses are skipped.
 *
 * Set enabled to false to opt out, or point endpoint at your own collector.
 * An empty or invalid endpoint disables the report as well.
 */
return [
    'enabled'  => true,
    'endpoint' => 'https://nomenid.org/official-api/install',
];
