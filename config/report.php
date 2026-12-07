<?php
/**
 * Outbound reports. The installer currently sends one report: the site host
 * and the Nomen version, after the site is installed. Local hosts, private
 * addresses and reserved addresses are skipped.
 *
 * Reporting is on when `enabled` is absent; set it to false to opt out.
 * An empty or invalid endpoint disables reporting as well.
 */
return [
    'endpoint' => 'https://nomenid.org/official-api/install',
];
