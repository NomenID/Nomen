<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\BotActions;
use Nomen\Src\BotApprovals;
use Nomen\Src\BotEvents;
use Nomen\Src\BotKeys;
use Nomen\Src\BotScopes;
use Nomen\Src\Database;
use Nomen\Src\Hooks;

/**
 * BotKey 的扩展点：平台目录、客户端映射、资源列表、资源校验、动作审批、创建前收紧。
 * 用内存库和临时钩子，不碰站点配置。
 */
$botFixture = static function (): PDO {
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, username TEXT, display_name TEXT, status INTEGER DEFAULT 1)');
    $pdo->exec("INSERT INTO users (id, username, display_name, status) VALUES (1, 'alice', 'Alice', 1)");

    $pdo->exec('CREATE TABLE bot_keys (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        key_uid TEXT NOT NULL,
        token_hash TEXT NOT NULL,
        token_prefix TEXT NOT NULL,
        user_id INTEGER NOT NULL,
        name TEXT NOT NULL,
        audience TEXT NOT NULL,
        scopes TEXT NOT NULL,
        resources TEXT,
        full_access INTEGER NOT NULL DEFAULT 0,
        created_by_client_id TEXT,
        expires_at TEXT NOT NULL,
        last_used_at TEXT,
        last_ip TEXT,
        revoked_at TEXT,
        revoked_reason TEXT,
        created_at TEXT NOT NULL,
        updated_at TEXT NOT NULL
    )');

    $pdo->exec('CREATE TABLE activity_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        unid TEXT,
        actor_type TEXT,
        actor_id INTEGER,
        actor_username TEXT,
        action TEXT,
        category TEXT,
        target_type TEXT,
        target_id TEXT,
        target_name TEXT,
        summary TEXT,
        changes TEXT,
        ip_address TEXT,
        user_agent TEXT,
        device_name TEXT,
        created_at TEXT DEFAULT \'\'
    )');

    $pdo->exec('CREATE TABLE bot_events (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        key_id INTEGER,
        key_uid TEXT,
        user_id INTEGER,
        audience TEXT,
        scope TEXT,
        action TEXT,
        status TEXT,
        detail TEXT,
        ip TEXT,
        user_agent TEXT,
        created_at TEXT
    )');

    Database::setInstance($pdo);
    BotScopes::flush();

    return $pdo;
};

test('bot.scopes 加平台，own 由核心注入', static function (): void {
    BotScopes::flush();

    Hooks::add('bot.scopes', static function (array $audiences): array {
        $audiences['demo'] = [
            'label'  => 'Demo',
            'site'   => 'https://demo.example',
            'scopes' => [
                'demo.read' => ['label' => 'Read', 'risk' => 'read', 'group' => 'Demo', 'level' => 'read'],
            ],
        ];

        return $audiences;
    }, 5, 'test');

    $catalog = BotScopes::catalog();
    assertTrue(isset($catalog['demo']), '插件能加平台');
    assertSame('https://demo.example', $catalog['demo']['site']);
    assertTrue(!empty($catalog['demo']['scopes'][BotScopes::OWN]['implicit']), 'own 自动注入');
    assertTrue(!empty($catalog['local']['scopes'][BotScopes::OWN]['implicit']), '本站也有 own');
});

test('bot.clients 让插件登记客户端映射', static function (): void {
    Hooks::add('bot.clients', static function (array $clients): array {
        $clients['app_demo'] = ['audience' => 'demo', 'allow_key_creation' => true];

        return $clients;
    }, 5, 'test');

    $mapping = BotScopes::clientAudience('app_demo');
    assertSame('demo', $mapping['audience'] ?? null);
    assertSame(true, $mapping['allow_key_creation'] ?? null);
    assertSame(null, BotScopes::clientAudience('app_missing'));
});

test('bot.resources 接管资源列表，返回 null 才走 provider', static function (): void {
    BotScopes::flush();

    Hooks::add('bot.scopes', static function (array $audiences): array {
        $audiences['demo-projects'] = [
            'label'     => 'Demo projects',
            'scopes'    => ['demo-projects.read' => ['label' => 'Read', 'risk' => 'read']],
            'resources' => ['label' => 'Projects'],
        ];
        $audiences['demo-empty'] = ['label' => 'Empty', 'scopes' => []];

        return $audiences;
    }, 5, 'test');

    Hooks::add('bot.resources', static function ($items, string $audience) {
        if ($audience !== 'demo-projects') {
            return $items;
        }

        return [['id' => 'p1', 'name' => 'Project 1'], 'p2'];
    }, 5, 'test');

    assertSame([
        ['id' => 'p1', 'name' => 'Project 1'],
        ['id' => 'p2', 'name' => 'p2'],
    ], BotScopes::resources('demo-projects', ['id' => 1]));

    assertSame([], BotScopes::resources('demo-empty', ['id' => 1]), '没有 provider 也没有插件就给空列表');
});

test('bot.resource.allowed 扩展非 sites 资源类型', static function (): void {
    $key = [
        'audience'  => 'demo-projects',
        'resources' => json_encode(['demo-projects' => ['sites' => ['site-a']]]),
    ];

    assertTrue(BotScopes::resourceAllowed($key, 'site-a', 'demo-projects'));
    assertTrue(!BotScopes::resourceAllowed($key, 'repo-1', 'demo-projects'));

    Hooks::add('bot.resource.allowed', static function (bool $allowed, array $key, string $resource, string $audience): bool {
        return $audience === 'demo-projects' && $resource === 'repo-1' ? true : $allowed;
    }, 5, 'test');

    assertTrue(BotScopes::resourceAllowed($key, 'repo-1', 'demo-projects'), '插件能放行别的资源类型');
    assertTrue(BotScopes::resourceAllowed($key, 'site-a', 'demo-projects'), '原判断不受影响');
});

test('动作 scope 不在目录里会被挡掉', static function (): void {
    BotActions::register('zz.invalid', 'zz.missing', 'read', static fn(): array => ['ok' => true]);
    BotActions::register('zz.valid', 'site.apps.read', 'read', static fn(): array => ['ok' => true]);

    $actions = BotActions::all();
    assertTrue(!isset($actions['zz.invalid']), '未知 scope 的动作不出现');
    assertTrue(isset($actions['zz.valid']));
});

test('审批策略：默认按风险，never / always / 回调 / 过滤器都能改', static function (): void {
    $method = new ReflectionMethod(BotActions::class, 'needsApproval');

    $key = ['id' => 1, 'user_id' => 1];
    $input = ['x' => 1];

    assertSame(true, $method->invoke(null, ['risk' => 'write'], $key, $input));
    assertSame(false, $method->invoke(null, ['risk' => 'read'], $key, $input));
    assertSame(false, $method->invoke(null, ['risk' => 'write', 'approval' => 'never'], $key, $input));
    assertSame(true, $method->invoke(null, ['risk' => 'read', 'approval' => 'always'], $key, $input));
    assertSame(true, $method->invoke(null, [
        'risk'     => 'read',
        'approval' => static fn(array $key, array $input): bool => true,
    ], $key, $input));

    Hooks::add('bot.action.approval', static function (bool $needs, array $action): bool {
        return ($action['approval'] ?? null) === 'never' ? true : $needs;
    }, 5, 'test');

    assertSame(true, $method->invoke(null, ['risk' => 'write', 'approval' => 'never'], $key, $input), '过滤器能加严');
});

test('审批有效期可配、可过滤，限制在 60–3600 秒', static function (): void {
    BotScopes::flush();
    Hooks::removeAll('bot.approval.ttl');

    assertSame(600, BotApprovals::ttl());

    Hooks::add('bot.approval.ttl', static fn(int $seconds): int => 7200, 5, 'test');
    assertSame(3600, BotApprovals::ttl(), '超过上限被压回');

    Hooks::removeAll('bot.approval.ttl');
    Hooks::add('bot.approval.ttl', static fn(int $seconds): int => 5, 5, 'test');
    assertSame(60, BotApprovals::ttl(), '低于下限被抬到 60');

    Hooks::removeAll('bot.approval.ttl');
});

test('bot.key.create 能改计划，改坏会被核心拒绝', static function () use ($botFixture): void {
    $botFixture();
    $user = ['id' => 1, 'username' => 'alice'];
    $input = [
        'name'      => 'orig',
        'platforms' => ['local' => ['scopes' => ['site.apps.read'], 'sites' => []]],
        'expiry'    => ['mode' => 'never'],
    ];

    Hooks::add('bot.key.create', static function (array $plan): array {
        $plan['name'] = 'policy:' . $plan['name'];

        return $plan;
    }, 5, 'test');

    try {
        $created = BotKeys::create($user, $input);
        assertSame('policy:orig', $created['key']['name']);
        assertSame(true, in_array(BotScopes::OWN, $created['key']['scopes'], true), 'own 不允许被钩子删掉');
        assertSame(true, $created['key']['never_expires']);

        Hooks::removeAll('bot.key.create');
        Hooks::add('bot.key.create', static function (array $plan): array {
            $plan['platforms'] = ['local' => ['scopes' => ['nope.missing'], 'sites' => []]];

            return $plan;
        }, 5, 'test');

        assertThrows(static fn() => BotKeys::create($user, $input), '钩子改成未知 scope 应拒绝');
    } finally {
        Hooks::removeAll('bot.key.create');
        Database::setInstance(null);
    }
});

test('完全访问写进密钥，写操作默认跳过审批', static function () use ($botFixture): void {
    $botFixture();
    $user = ['id' => 1, 'username' => 'alice'];

    try {
        $created = BotKeys::create($user, [
            'name'        => 'full',
            'platforms'   => ['local' => ['scopes' => ['site.apps.write'], 'sites' => []]],
            'expiry'      => ['mode' => 'never'],
            'full_access' => true,
        ]);

        assertSame(true, $created['key']['full_access']);

        $row = BotKeys::findByUid($created['key']['uid']);
        $method = new ReflectionMethod(BotActions::class, 'needsApproval');
        assertSame(false, $method->invoke(null, ['risk' => 'write'], $row, []), '完全访问不再走默认审批');

        $updated = BotKeys::update(1, $created['key']['uid'], ['full_access' => false]);
        assertSame(false, $updated['full_access']);
    } finally {
        Database::setInstance(null);
    }
});

test('pruneEvents 按保留期删旧事件，0 天不清', static function () use ($botFixture): void {
    $pdo = $botFixture();

    $pdo->exec("INSERT INTO bot_events (action, status, created_at) VALUES ('a', 'ok', '2020-01-01 00:00:00')");
    $pdo->exec("INSERT INTO bot_events (action, status, created_at) VALUES ('b', 'ok', '" . date('Y-m-d H:i:s') . "')");

    try {
        assertSame(0, BotKeys::pruneEvents(0), '0 表示不清理');
        assertSame(2, (int)$pdo->query('SELECT COUNT(*) FROM bot_events')->fetchColumn(), '两条都还在');
    } catch (Throwable $e) {
        Database::setInstance(null);
        throw $e;
    }

    assertSame(1, BotKeys::pruneEvents(90), '只删 90 天前的');
    assertSame(1, (int)$pdo->query('SELECT COUNT(*) FROM bot_events')->fetchColumn());
    Database::setInstance(null);
});

test('BotKey 的公开数据和最近活动不再带出调用方 IP', static function () use ($botFixture): void {
    $pdo = $botFixture();
    $pdo->exec("INSERT INTO bot_events (key_uid, user_id, audience, action, status, ip, created_at)
                VALUES ('clbk_x', 1, 'local', 'site.apps.write', 'ok', '203.0.113.9', '" . date('Y-m-d H:i:s') . "')");

    try {
        $public = BotKeys::publicRow([
            'key_uid' => 'clbk_x',
            'name' => 'test',
            'audience' => 'local',
            'scopes' => json_encode(['local' => []]),
            'resources' => null,
            'full_access' => 0,
            'token_prefix' => 'clbk',
            'expires_at' => date('Y-m-d H:i:s', time() + 3600),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        assertTrue(!array_key_exists('last_ip', $public), 'publicRow 不再带 last_ip');

        $events = BotEvents::recentForUser(1, 10);
        assertTrue(isset($events[0]));
        assertTrue(!array_key_exists('ip', $events[0]), '最近活动查询不再取 IP');

        $approval = BotApprovals::publicRow([
            'approval_uid' => 'clbk_a',
            'status' => 'pending',
            'action' => 'site.apps.write',
            'scope' => 'site.apps.write',
            'audience' => 'local',
            'key_uid' => 'clbk_x',
            'summary' => '{}',
            'ip' => '203.0.113.9',
            'expires_at' => date('Y-m-d H:i:s', time() + 3600),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        assertTrue(!array_key_exists('ip', $approval), '审批公开数据不再带 IP');
    } finally {
        Database::setInstance(null);
    }
});
