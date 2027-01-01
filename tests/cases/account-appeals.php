<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\AccountAppeal;
use Nomen\Src\AccountPolicy;
use Nomen\Src\AccountStatus;
use Nomen\Src\Database;
use Nomen\Src\Session;

test('账号停用策略默认显示原因、关闭申诉', static function (): void {
    $defaults = AccountPolicy::defaults();
    assertSame(true, $defaults['show_disable_reason']);
    assertSame(false, $defaults['appeal_enabled']);
});

test('账号申诉内容去掉首尾空白并统一换行', static function (): void {
    assertSame("第一行\n第二行", AccountAppeal::normalizeMessage("  第一行\r\n第二行  "));
    assertSame('', AccountAppeal::normalizeMessage("  \r\n "));
});

test('登录建立 user_id 时清掉停用页标记', static function (): void {
    $_SESSION = [
        'account_disabled_uid' => 7,
        'account_disabled_at'  => 123,
        'user_id'              => 0,
    ];

    try {
        Session::set('user_id', 9);
        assertTrue(!isset($_SESSION['account_disabled_uid']));
        assertTrue(!isset($_SESSION['account_disabled_at']));
    } finally {
        $_SESSION = [];
    }
});

test('停用原因、账号申诉提交/通过/拒绝与手动解禁收口', static function (): void {
    $prop = new ReflectionProperty(Database::class, 'instance');
    $prop->setAccessible(true);
    $previousDb = $prop->getValue();

    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        unid TEXT NOT NULL,
        username TEXT NOT NULL,
        email TEXT,
        email_verified INTEGER NOT NULL DEFAULT 0,
        status INTEGER NOT NULL DEFAULT 1,
        role TEXT NOT NULL DEFAULT "user",
        locale TEXT,
        disabled_reason TEXT,
        disabled_note TEXT,
        disabled_at TEXT,
        disabled_by INTEGER
    )');
    $pdo->exec('CREATE TABLE account_appeals (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        unid TEXT NOT NULL,
        user_id INTEGER NOT NULL,
        message TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT "pending",
        admin_reply TEXT,
        reviewed_by INTEGER,
        reviewed_at TEXT,
        ip_address TEXT,
        user_agent TEXT,
        created_at TEXT NOT NULL
    )');
    $pdo->exec("INSERT INTO users (unid, username, email, email_verified, status)
        VALUES ('U1', 'alice', 'a@example.test', 1, 1)");

    Database::setInstance($pdo);

    try {
        AccountStatus::disable(1, 9, 'Spam', 'internal note');
        $user = AccountStatus::find(1);
        assertSame(0, (int)$user['status']);
        assertSame('Spam', $user['disabled_reason']);
        assertSame('internal note', $user['disabled_note']);
        assertTrue(!empty($user['disabled_at']));
        assertSame(9, (int)$user['disabled_by']);

        $first = AccountAppeal::submit(1, 'Please restore my account', '127.0.0.1', 'Test UA');
        assertTrue($first['ok']);
        $appeal = AccountAppeal::latestFor(1);
        assertSame('pending', $appeal['status']);
        assertTrue(AccountAppeal::pendingFor(1) !== null);

        $pdo->prepare('UPDATE account_appeals SET created_at = :t WHERE id = :id')
            ->execute([':t' => '2026-01-01 00:00:00', ':id' => (int)$appeal['id']]);
        assertSame(null, AccountAppeal::latestFor(1, '2026-01-02 00:00:00'));
        assertTrue(AccountAppeal::latestFor(1, '2025-12-31 00:00:00') !== null);

        $duplicate = AccountAppeal::submit(1, 'A second pending appeal', '127.0.0.1', 'Test UA');
        assertSame(false, $duplicate['ok']);
        assertSame('pending', $duplicate['error']);

        $approved = AccountAppeal::approve((int)$appeal['id'], 9, 'All good');
        assertTrue(is_array($approved));
        $appeal = AccountAppeal::latestFor(1);
        assertSame('approved', $appeal['status']);
        assertSame('All good', $appeal['admin_reply']);
        assertSame(null, AccountAppeal::approve((int)$appeal['id'], 9, 'Twice'));

        $user = AccountStatus::find(1);
        assertSame(1, (int)$user['status']);
        assertSame(null, $user['disabled_reason']);
        assertSame(null, $user['disabled_note']);
        assertSame(null, $user['disabled_at']);
        assertSame(null, $user['disabled_by']);

        AccountStatus::disable(1, 9, 'Spam again');
        AccountAppeal::submit(1, 'Second appeal', '127.0.0.1', 'Test UA');
        $appeal = AccountAppeal::latestFor(1);
        $rejected = AccountAppeal::reject((int)$appeal['id'], 9, 'No');
        assertTrue(is_array($rejected));
        $appeal = AccountAppeal::latestFor(1);
        assertSame('rejected', $appeal['status']);
        assertSame('No', $appeal['admin_reply']);

        $user = AccountStatus::find(1);
        assertSame(0, (int)$user['status']);

        AccountStatus::disable(1, 9, 'Third time');
        AccountAppeal::submit(1, 'Third appeal', '127.0.0.1', 'Test UA');
        AccountStatus::enable(1);
        AccountAppeal::closePendingOnEnable(1, 9);

        $appeal = AccountAppeal::latestFor(1);
        assertSame('approved', $appeal['status']);
        assertSame(9, (int)$appeal['reviewed_by']);
        $user = AccountStatus::find(1);
        assertSame(1, (int)$user['status']);
        assertSame(null, $user['disabled_reason']);
    } finally {
        Database::setInstance($previousDb);
    }
});
