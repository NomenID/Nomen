<?php
/**
 * Outbound reports. The installer sends one report after a site is installed
 * and the upgrader sends one after a version upgrade: the site host, the Nomen
 * version and the event (`install` / `upgrade`). Local hosts, private addresses
 * and reserved addresses are skipped.
 *
 * Reporting is on when `enabled` is absent; set it to false to opt out.
 * An empty or invalid endpoint disables reporting as well.
 */
return [
    'endpoint' => 'https://nomenid.org/official-api/install',
];
