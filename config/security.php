<?php
return [
    // baseline keeps two-step verification off; standard asks on new devices; strict asks on every sign-in.
    'preset' => 'baseline',
    // When true, the admin settings page cannot change two-step verification or its methods.
    'locked' => false,
    // off / new_device / every_login. null keeps the preset value.
    'login_2fa' => null,
    // Days a trusted device skips the new-device prompt (1-365). null keeps the preset value.
    'trust_device_days' => null,
    // Second-step methods: true allows, false disallows, null keeps the preset value.
    'methods' => [
        // Account password.
        'password' => null,
        // Email verification code.
        'email_code' => null,
        // Authenticator app (TOTP).
        'totp' => null,
        // Any linked third-party account; oauth:<slug> overrides one provider.
        'oauth' => null,
    ],
];
