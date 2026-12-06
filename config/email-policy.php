<?php
/**
 * Email domains that are not accepted.
 *
 * Every rejected address gets the same message (EmailPolicy::REJECT_MESSAGE).
 * Do not return different errors per domain: that tells the sender they are one
 * domain away from passing.
 */
return [
    // Reserved domains (RFC 2606): never deliverable, only used for made-up or placeholder addresses.
    'reserved_domains' => [
        'example.com',
        'example.net',
        'example.org',
        'example.edu',
    ],

    // Reserved suffixes: entire TLDs / special-use suffixes (RFC 2606 / 6761 / 7686).
    'reserved_tlds' => [
        'test',
        'example',
        'invalid',
        'localhost',
        'local',
        'onion',
    ],

    // Add extra blocked domains here; the message stays the same.
    'blocked_domains' => [],
];
