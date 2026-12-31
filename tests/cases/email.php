<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Database;
use Nomen\Src\Email;
use Nomen\Src\EmailSet;

test('永不发件：空地址直接放行，不查库', static function (): void {
    assertSame(false, Email::isSuppressed(''));
    assertSame(false, Email::isSuppressed('   '));
});

test('邮箱要求：区分自己拥有的已验证邮箱和监护人联系邮箱', static function (): void {
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT, email_verified INTEGER NOT NULL DEFAULT 0)');
    $pdo->exec('CREATE TABLE user_emails (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        email TEXT NOT NULL,
        is_primary INTEGER NOT NULL DEFAULT 0,
        verified INTEGER NOT NULL DEFAULT 0,
        verify_token_expires_at TEXT,
        created_at TEXT,
        verified_at TEXT
    )');
    $pdo->exec("INSERT INTO users (id, email, email_verified) VALUES
        (1, 'a@example.test', 1),
        (2, 'b@example.test', 0),
        (3, NULL, 1),
        (4, NULL, 0)");
    $pdo->exec("INSERT INTO user_emails (user_id, email, is_primary, verified) VALUES (4, 'd@example.test', 0, 1)");

    Database::setInstance($pdo);
    try {
        assertSame(true, EmailSet::hasVerifiedOwn(1), '主邮箱已验证的账号有自己的验证邮箱');
        assertSame(false, EmailSet::hasVerifiedOwn(2), '主邮箱未验证不算');
        assertSame(false, EmailSet::hasVerifiedOwn(3), '只有家长确认、没有自己的邮箱不算');
        assertSame(true, EmailSet::hasVerifiedOwn(4), '备选邮箱已验证也算自己的验证邮箱');
        assertSame(true, EmailSet::contactVerified(3), '家长确认的账号有已验证的联系邮箱');
        assertSame(false, EmailSet::contactVerified(2), '未验证邮箱的账号没有已验证联系邮箱');
    } finally {
        Database::setInstance(null);
    }
});
