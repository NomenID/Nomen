<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\AccountAppeal;
use Nomen\Src\AccountBlocked;
use Nomen\Src\AccountPolicy;
use Nomen\Src\AccountStatus;
use Nomen\Src\Database;
use Nomen\Src\Hooks;
use Nomen\Src\Session;

/** 申诉测试用的内存库：账号、工单和消息表 */
function account_appeals_test_db(): PDO
{
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("CREATE TABLE users (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        unid TEXT NOT NULL,
        username TEXT NOT NULL,
        email TEXT,
        email_verified INTEGER NOT NULL DEFAULT 0,
        status INTEGER NOT NULL DEFAULT 1,
        role TEXT NOT NULL DEFAULT 'user',
        locale TEXT,
        disabled_reason TEXT,
        disabled_note TEXT,
        disabled_at TEXT,
        disabled_by INTEGER,
        appeal_blocked_at TEXT,
        appeal_blocked_by INTEGER,
        appeal_block_reason TEXT
    )");
    $pdo->exec("CREATE TABLE account_appeals (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        unid TEXT NOT NULL,
        user_id INTEGER NOT NULL,
        message TEXT NOT NULL,
        status TEXT NOT NULL DEFAULT 'pending',
        admin_reply TEXT,
        reviewed_by INTEGER,
        reviewed_at TEXT,
        ip_address TEXT,
        user_agent TEXT,
        created_at TEXT NOT NULL,
        last_message_at TEXT
    )");
    $pdo->exec("CREATE TABLE account_appeal_messages (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        unid TEXT NOT NULL,
        appeal_id INTEGER NOT NULL,
        user_id INTEGER NOT NULL,
        author_type TEXT NOT NULL DEFAULT 'user',
        author_id INTEGER,
        author_name TEXT,
        body TEXT NOT NULL,
        ip_address TEXT,
        user_agent TEXT,
        created_at TEXT NOT NULL
    )");
    $pdo->exec("INSERT INTO users (unid, username, email, email_verified, status)
        VALUES ('U1', 'alice', 'a@example.test', 1, 1)");

    return $pdo;
}

test('账号停用策略默认显示原因、关闭申诉、允许回复并限制每轮 10 条', static function (): void {
    $defaults = AccountPolicy::defaults();
    assertSame(true, $defaults['show_disable_reason']);
    assertSame(false, $defaults['appeal_enabled']);
    assertSame(true, $defaults['appeal_user_replies']);
    assertSame(10, $defaults['appeal_message_limit']);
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

    $pdo = account_appeals_test_db();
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

test('申诉工单对话、用户轮次额度、内部备注、关闭与停止接受申诉', static function (): void {
    $prop = new ReflectionProperty(Database::class, 'instance');
    $prop->setAccessible(true);
    $previousDb = $prop->getValue();

    $pdo = account_appeals_test_db();
    Database::setInstance($pdo);

    try {
        AccountStatus::disable(1, 9, 'Spam');
        $first = AccountAppeal::submit(1, 'Initial appeal', '127.0.0.1', 'Test UA');
        assertTrue($first['ok']);
        $appeal = AccountAppeal::latestFor(1);
        $appealId = (int)$appeal['id'];
        $appealUnid = (string)$appeal['unid'];

        Hooks::add('account.appeal.limit', static fn(int $limit, int $userId, int $appealId): int => 2, 1);
        try {
            $reply = AccountAppeal::reply($appealUnid, 1, 'Second message', '127.0.0.1', 'Test UA');
            assertTrue($reply['ok']);
            assertSame(2, AccountAppeal::roundUsed($appealId));
            assertSame(2, AccountAppeal::messageLimit(1, $appealId));

            $limit = AccountAppeal::reply($appealUnid, 1, 'Over limit', '127.0.0.1', 'Test UA');
            assertSame(false, $limit['ok']);
            assertSame('limit', $limit['error']);

            $adminReply = AccountAppeal::adminReply($appealId, 9, 'We are checking', 'admin');
            assertTrue($adminReply['ok']);
            assertSame(0, AccountAppeal::roundUsed($appealId));

            $afterAdmin = AccountAppeal::reply($appealUnid, 1, 'After admin reply', '127.0.0.1', 'Test UA');
            assertTrue($afterAdmin['ok']);
            assertSame(1, AccountAppeal::roundUsed($appealId));

            $note = AccountAppeal::addNote($appealId, 9, 'Internal discussion', 'admin');
            assertTrue($note['ok']);
            assertSame(1, AccountAppeal::roundUsed($appealId), '内部备注不重置用户轮次');

            $secondAfterAdmin = AccountAppeal::reply($appealUnid, 1, 'Second after admin', '127.0.0.1', 'Test UA');
            assertTrue($secondAfterAdmin['ok']);
            assertSame(2, AccountAppeal::roundUsed($appealId));

            $overAgain = AccountAppeal::reply($appealUnid, 1, 'Too many again', '127.0.0.1', 'Test UA');
            assertSame('limit', $overAgain['error']);

            $row = AccountAppeal::latestFor(1);
            assertTrue(is_array($row));
            $row['username'] = 'alice';
            $thread = AccountAppeal::threadFor($row, true);
            assertTrue(count($thread) >= 6, '工单应展示首条、用户回复、管理员回复和内部备注');
            $noteRows = array_values(array_filter(
                $thread,
                static fn(array $message): bool => ($message['author_type'] ?? '') === 'note'
            ));
            assertSame(1, count($noteRows));
            $adminRows = array_values(array_filter(
                $thread,
                static fn(array $message): bool => ($message['author_type'] ?? '') === 'admin'
            ));
            assertTrue(count($adminRows) >= 1);

            $closed = AccountAppeal::close($appealId, 9, 'Closing this ticket', 'admin');
            assertTrue(is_array($closed));
            assertSame('closed', AccountAppeal::latestFor(1)['status']);
            $afterClose = AccountAppeal::reply($appealUnid, 1, 'Too late', '127.0.0.1', 'Test UA');
            assertSame(false, $afterClose['ok']);
            assertSame('status', $afterClose['error']);
        } finally {
            Hooks::removeAll('account.appeal.limit');
        }

        assertTrue(AccountAppeal::block(1, 9, 'Stop accepting appeals', 'admin'));
        $blocked = AccountAppeal::submit(1, 'Blocked attempt', '127.0.0.1', 'Test UA');
        assertSame(false, $blocked['ok']);
        assertSame('blocked', $blocked['error']);

        assertTrue(AccountAppeal::unblock(1, 9));
        $reopened = AccountAppeal::submit(1, 'New ticket', '127.0.0.1', 'Test UA');
        assertTrue($reopened['ok']);
        $pending = AccountAppeal::latestFor(1);
        assertTrue(AccountAppeal::block(1, 9, 'Stop again'));
        $blockedReply = AccountAppeal::reply((string)$pending['unid'], 1, 'Blocked reply', '127.0.0.1', 'Test UA');
        assertSame(false, $blockedReply['ok']);
        assertSame('blocked', $blockedReply['error']);
    } finally {
        Database::setInstance($previousDb);
    }
});

test('申诉安全钩子可以拦下提交和审核且不留下状态变化', static function (): void {
    $prop = new ReflectionProperty(Database::class, 'instance');
    $prop->setAccessible(true);
    $previousDb = $prop->getValue();

    $pdo = account_appeals_test_db();
    Database::setInstance($pdo);

    try {
        AccountStatus::disable(1, 9, 'Spam');

        Hooks::add('account.appeal.submit.pre', static function (array $screen, array $context): array {
            return ['decision' => 'block', 'message' => 'blocked by test hook'];
        }, 1);
        $submitBlocked = false;
        try {
            AccountAppeal::submit(1, 'Should not be stored', '127.0.0.1', 'Test UA');
        } catch (AccountBlocked $e) {
            $submitBlocked = $e->getMessage() === 'blocked by test hook';
        }
        assertTrue($submitBlocked);
        assertSame(null, AccountAppeal::latestFor(1));
        Hooks::removeAll('account.appeal.submit.pre');

        assertTrue(AccountAppeal::submit(1, 'Reachable', '127.0.0.1', 'Test UA')['ok']);
        $appeal = AccountAppeal::latestFor(1);

        Hooks::add('account.appeal.review.pre', static function (array $screen, array $context): array {
            return ['decision' => 'block', 'message' => 'review blocked'];
        }, 1);
        $reviewBlocked = false;
        try {
            AccountAppeal::approve((int)$appeal['id'], 9, 'OK', 'admin');
        } catch (AccountBlocked $e) {
            $reviewBlocked = $e->getMessage() === 'review blocked';
        }
        assertTrue($reviewBlocked);
        assertSame('pending', AccountAppeal::latestFor(1)['status']);
        assertSame(0, (int)AccountStatus::find(1)['status']);
        Hooks::removeAll('account.appeal.review.pre');
    } finally {
        Hooks::removeAll('account.appeal.submit.pre');
        Hooks::removeAll('account.appeal.review.pre');
        Database::setInstance($previousDb);
    }
});

test('账号状态和申诉工单的关键钩子都会触发', static function (): void {
    $prop = new ReflectionProperty(Database::class, 'instance');
    $prop->setAccessible(true);
    $previousDb = $prop->getValue();

    $pdo = account_appeals_test_db();
    Database::setInstance($pdo);

    $events = [
        'account.disable.pre',
        'account.disabled',
        'account.enable.pre',
        'account.enabled',
        'account.appeal.submit.pre',
        'account.appeal.submitted',
        'account.appeal.reply.pre',
        'account.appeal.replied',
        'account.appeal.admin_reply.pre',
        'account.appeal.admin_replied',
        'account.appeal.note_added',
        'account.appeal.review.pre',
        'account.appeal.approved',
        'account.appeal.rejected',
        'account.appeal.closed',
        'account.appeal.block.pre',
        'account.appeal.blocked',
        'account.appeal.unblocked',
        'account.appeal.limit',
    ];
    $seen = [];
    foreach ($events as $event) {
        Hooks::add($event, static function (...$args) use (&$seen, $event): void {
            $seen[] = $event;
        }, 1);
    }

    try {
        AccountStatus::disable(1, 9, 'Spam', 'note');
        AccountAppeal::submit(1, 'Initial', '127.0.0.1', 'Test UA');
        $appeal = AccountAppeal::latestFor(1);
        AccountAppeal::messageLimit(1, (int)$appeal['id']);
        AccountAppeal::reply((string)$appeal['unid'], 1, 'More', '127.0.0.1', 'Test UA');
        AccountAppeal::adminReply((int)$appeal['id'], 9, 'Admin reply', 'admin');
        AccountAppeal::addNote((int)$appeal['id'], 9, 'Note', 'admin');
        AccountAppeal::approve((int)$appeal['id'], 9, 'OK', 'admin');

        AccountStatus::disable(1, 9, 'Again');
        AccountAppeal::submit(1, 'Second', '127.0.0.1', 'Test UA');
        $second = AccountAppeal::latestFor(1);
        AccountAppeal::reject((int)$second['id'], 9, 'No', 'admin');

        AccountAppeal::submit(1, 'Third', '127.0.0.1', 'Test UA');
        $third = AccountAppeal::latestFor(1);
        AccountAppeal::close((int)$third['id'], 9, 'Closed', 'admin');

        AccountAppeal::block(1, 9, 'Stop', 'admin');
        AccountAppeal::unblock(1, 9);
        AccountStatus::enable(1, 9);

        foreach ($events as $event) {
            assertTrue(in_array($event, $seen, true), '缺少钩子事件：' . $event);
        }
    } finally {
        foreach ($events as $event) {
            Hooks::removeAll($event);
        }
        Database::setInstance($previousDb);
    }
});
