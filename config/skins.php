<?php
return [
    // Site default skin (the DEFAULT_SKIN environment variable wins).
    'default' => \Nomen\Src\Env::get('DEFAULT_SKIN') ?: 'nomen-2026',

    // Enabled skins. Remove an entry to disable that skin; omit the key to allow all.
    'enabled' => ['nomen-2026', 'nomen-2027'],
];
