<?php
/**
 * sudo settings. Optional: without this file the defaults below apply.
 *
 * ttl:          seconds a sudo session survives without a command. Every
 *               sudo command slides the window; the UI shows no countdown.
 * max_attempts: failed password / code checks allowed inside `window` seconds.
 * window:       rate-limit window in seconds.
 * lecture:      when to print the classic sudo lecture:
 *               'until_success'  every sudo attempt until the first successful
 *                                verification (default)
 *               'once'           the first time each account runs sudo
 *               'always'         every time
 *               'off'            never
 */
return [
    'ttl' => 900,
    'max_attempts' => 5,
    'window' => 600,
    'lecture' => 'until_success',
];
