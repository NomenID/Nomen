<?php
// Password hashing algorithm and options. Changes only affect new hashes; existing hashes are
// rehashed on the next successful sign-in according to `upgrade`.
// Changing the algorithm never locks users out: verification follows the hash stored in the database.
return [
    // auto (default; use Argon2id when available and memory allows) / argon2id / bcrypt
    'algorithm' => 'auto',

    // Options passed to password_hash. Empty = PHP defaults (argon2id 64 MiB / 4 passes / 1 thread, bcrypt cost 12).
    'options'   => [],

    // on_login (default; rehash old algorithms/options on successful sign-in) / off (wait for a password change)
    'upgrade'   => 'on_login',
];
