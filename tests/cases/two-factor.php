<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Controllers\TwoFactorController;
use Nomen\Src\Database;
use Nomen\Src\Hooks;

test('二验因素：没密码的账号不显示密码，插件可以通过 auth.2fa.factors 追加方式', static function (): void {
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, password_hash TEXT, email_verified INTEGER DEFAULT 0)');
    $pdo->exec('CREATE TABLE user_totp_secrets (id INTEGER PRIMARY KEY, user_id INTEGER, secret TEXT, verified INTEGER)');
    $pdo->exec('CREATE TABLE identity_providers (id INTEGER, enabled INTEGER, sort_order INTEGER, slug TEXT, name TEXT, logo TEXT)');
    $pdo->exec('CREATE TABLE user_identities (user_id INTEGER, provider_id INTEGER, subject TEXT)');
    $pdo->exec('CREATE TABLE user_recovery_codes (user_id INTEGER, used_at TEXT)');
    $pdo->exec('CREATE TABLE user_emails (id INTEGER PRIMARY KEY, user_id INTEGER, email TEXT, is_primary INTEGER, verified INTEGER, verify_token_expires_at TEXT, created_at TEXT, verified_at TEXT)');
    $pdo->exec("INSERT INTO users (id, password_hash) VALUES (1, ''), (2, 'not-empty')");

    Database::setInstance($pdo);
    Hooks::add('auth.2fa.factors', static function (array $factors, int $userId, ?string $firstFactor): array {
        $factors['device_approval'] = [
            'type' => 'device_approval',
            'label' => 'Confirm sign-in',
            'icon' => 'phone',
            'redirect' => '/device-login/start?mode=2fa',
        ];

        return $factors;
    }, 1, 'test');

    try {
        $controller = new TwoFactorController();

        $passwordless = $controller->getUserFactors(1, 'password');
        assertTrue(!isset($passwordless['password']), '没有密码的账号不该显示密码因素');
        assertTrue(isset($passwordless['device_approval']), '插件追加的方式应该出现');

        $withPassword = $controller->getUserFactors(2, 'password');
        assertTrue(isset($withPassword['password']), '有密码的账号应该显示密码因素');
    } finally {
        Hooks::removeAll('auth.2fa.factors');
        Database::setInstance(null);
    }
});
