<?php
/**
 * User activity and the online list.
 *
 * Last-active timestamps live in the user_activity table and are written at most
 * once per session; the online list only reads that table. This file is
 * site-private and survives upgrades.
 */
return [
    // Seconds between last-active writes for signed-in users. 0 = every request; default 30.
    'active_throttle' => getenv('NOMEN_ACTIVITY_THROTTLE') === false ? 30 : (int)getenv('NOMEN_ACTIVITY_THROTTLE'),

    // Show the "Online users" card on the admin dashboard.
    'online_list' => getenv('NOMEN_ACTIVITY_ONLINE_LIST') === false || getenv('NOMEN_ACTIVITY_ONLINE_LIST') === '' ? '1' : getenv('NOMEN_ACTIVITY_ONLINE_LIST'),

    // Seconds within which a heartbeat counts as online; default 900 = 15 minutes.
    'online_window' => getenv('NOMEN_ACTIVITY_ONLINE_WINDOW') === false ? 900 : (int)getenv('NOMEN_ACTIVITY_ONLINE_WINDOW'),
];
