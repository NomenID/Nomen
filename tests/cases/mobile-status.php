<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Database;
use Nomen\Src\Hooks;
use Nomen\Src\MobileStatus;
use Nomen\Src\OAuthClients;
use Nomen\Src\OAuthTokens;
use Nomen\Src\Oidc;

test('mobile.status scope 在目录里是 medium，并出现在 OIDC 发现文档', static function (): void {
    $catalog = OAuthClients::catalog();
    assertTrue(isset($catalog['mobile.status']), '缺少 mobile.status scope');
    assertSame('medium', $catalog['mobile.status']['risk'] ?? null);

    $doc = Oidc::discovery();
    assertTrue(in_array('mobile.status', $doc['scopes_supported'], true), 'mobile.status 没出现在发现文档里');
});

test('mobile.status 没有插件挂钩子时也返回 ok 和空 sections', static function (): void {
    Hooks::removeAll('mobile.status');
    $result = MobileStatus::build(['user_id' => 1, 'scopes' => ['mobile.status'], 'via' => 'token']);

    assertSame(true, $result['ok']);
    assertSame(1, $result['api']);
    assertSame(15, $result['poll_after']);
    assertSame([], $result['sections']);
    assertTrue((bool)preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/', (string)$result['server_time']));
});

test('一个插件抛异常时只少它自己的 section，后面的插件照常输出', static function (): void {
    Hooks::removeAll('mobile.status');
    Hooks::add('mobile.status', static function (array $sections): array {
        $sections['first'] = ['poll_after' => 2, 'pending' => [['id' => '1']]];

        return $sections;
    }, 1, 'test');
    Hooks::add('mobile.status', static function (array $sections): array {
        throw new RuntimeException('plugin exploded');
    }, 2, 'test');
    Hooks::add('mobile.status', static function (array $sections): array {
        $sections['third'] = ['poll_after' => 1];

        return $sections;
    }, 3, 'test');

    try {
        $result = MobileStatus::build(['user_id' => 1, 'scopes' => ['mobile.status'], 'via' => 'token']);
        assertSame(true, $result['ok']);
        assertTrue(isset($result['sections']['first']));
        assertTrue(isset($result['sections']['third']));
        assertSame(2, $result['sections']['first']['poll_after'] ?? null);
        assertSame(1, $result['sections']['third']['poll_after'] ?? null);
    } finally {
        Hooks::removeAll('mobile.status');
    }
});

test('mobile.status 的 context 带 scopes，插件可以按自己的 scope 把关', static function (): void {
    Hooks::removeAll('mobile.status');
    $seen = [];
    Hooks::add('mobile.status', static function (array $sections, array $context) use (&$seen): array {
        $seen = $context;
        if (in_array('device-login', $context['scopes'], true)) {
            $sections['device-login'] = ['pending' => []];
        }

        return $sections;
    }, 1, 'test');

    try {
        $without = MobileStatus::build([
            'user_id' => 42,
            'scopes' => ['mobile.status'],
            'via' => 'token',
            'client_id' => 'app_test',
        ]);
        assertTrue(!isset($without['sections']['device-login']), '没给插件 scope 不该出 section');
        assertSame(42, $seen['user_id'] ?? null);
        assertSame('token', $seen['via'] ?? null);
        assertSame('app_test', $seen['client_id'] ?? null);

        $with = MobileStatus::build(['user_id' => 42, 'scopes' => ['mobile.status', 'device-login'], 'via' => 'token']);
        assertTrue(isset($with['sections']['device-login']), '给了插件 scope 应该出 section');
    } finally {
        Hooks::removeAll('mobile.status');
    }
});

test('mobile.status 丢掉非法 section，并收拢异常 poll_after', static function (): void {
    Hooks::removeAll('mobile.status');
    Hooks::add('mobile.status', static function (array $sections): array {
        $sections['Bad Key!'] = ['x' => 1];
        $sections['not-array'] = 'text';
        $sections['clamped'] = ['poll_after' => 9999];
        $sections['zero'] = ['poll_after' => 0];
        $sections['text'] = ['poll_after' => 'soon'];

        return $sections;
    }, 1, 'test');

    try {
        $result = MobileStatus::build(['user_id' => 1, 'scopes' => ['mobile.status'], 'via' => 'token']);
        assertTrue(!isset($result['sections']['Bad Key!']));
        assertTrue(!isset($result['sections']['not-array']));
        assertSame(MobileStatus::MAX_SECTION_POLL_AFTER, $result['sections']['clamped']['poll_after'] ?? null);
        assertTrue(!array_key_exists('poll_after', $result['sections']['zero'] ?? []));
        assertTrue(!array_key_exists('poll_after', $result['sections']['text'] ?? []));
    } finally {
        Hooks::removeAll('mobile.status');
    }
});

test('mobile.status 总响应超过上限时丢 section 并带 truncated', static function (): void {
    Hooks::removeAll('mobile.status');
    Hooks::add('mobile.status', static function (array $sections): array {
        $sections['small'] = ['ok' => true];
        $sections['huge'] = ['data' => str_repeat('x', 70 * 1024)];

        return $sections;
    }, 1, 'test');

    try {
        $result = MobileStatus::build(['user_id' => 1, 'scopes' => ['mobile.status'], 'via' => 'token']);
        assertSame(true, $result['truncated'] ?? null);
        assertTrue(isset($result['sections']['small']), '放得下的小 section 应保留');
        assertTrue(!isset($result['sections']['huge']), '超大的 section 应被丢掉');
        assertTrue(
            strlen((string)json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) <= MobileStatus::MAX_BYTES,
            '响应必须不超过 64 KB'
        );
    } finally {
        Hooks::removeAll('mobile.status');
    }
});

test('OAuthTokens::parseScopes 支持空格和逗号分隔', static function (): void {
    assertSame(['openid', 'profile', 'email'], OAuthTokens::parseScopes(" openid, profile\nemail "));
    assertSame([], OAuthTokens::parseScopes('  '));
    assertTrue(OAuthTokens::hasScope(['mobile.status', 'device-login'], 'device-login'));
    assertTrue(!OAuthTokens::hasScope(['mobile.status'], 'device-login'));
});

test('OAuthTokens 校验访问令牌，并按父令牌范围换发设备令牌', static function (): void {
    $pdo = new PDO('sqlite::memory:');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec(
        'CREATE TABLE oauth_access_tokens (
            id INTEGER PRIMARY KEY AUTOINCREMENT, token_hash TEXT NOT NULL UNIQUE, client_id TEXT NOT NULL,
            user_id INTEGER NOT NULL, scopes TEXT NOT NULL, expires_at TEXT NOT NULL,
            revoked INTEGER NOT NULL DEFAULT 0, created_at TEXT NULL
        )'
    );
    $pdo->exec(
        'CREATE TABLE users (
            id INTEGER PRIMARY KEY, username TEXT, email TEXT, display_name TEXT, avatar TEXT, bio TEXT,
            email_verified INTEGER, gender TEXT, birth_date TEXT, status INTEGER
        )'
    );
    $pdo->exec("INSERT INTO users (id, username, email, status) VALUES (7, 'alice', 'a@example.test', 1)");

    $config = require dirname(__DIR__, 2) . '/config/app.php';
    $algorithm = (string)($config['token_hash_algorithm'] ?? 'sha512');
    $insert = $pdo->prepare(
        'INSERT INTO oauth_access_tokens (token_hash, client_id, user_id, scopes, expires_at)
         VALUES (:h, :c, :u, :s, :e)'
    );
    $insert->execute([
        ':h' => hash($algorithm, 'token-abc'),
        ':c' => 'app_test',
        ':u' => 7,
        ':s' => 'mobile.status device-login',
        ':e' => date('Y-m-d H:i:s', time() + 3600),
    ]);

    Database::setInstance($pdo);
    try {
        $data = OAuthTokens::validate('token-abc');
        assertTrue($data !== null);
        assertSame(['mobile.status', 'device-login'], $data['scopes'] ?? null);

        $auth = OAuthTokens::authenticate('token-abc');
        assertSame(7, (int)($auth['user']['id'] ?? 0));
        assertSame('alice', $auth['user']['username'] ?? null);

        $issued = OAuthTokens::issueDeviceToken($data['token'], ['mobile.status'], 600);
        $newHash = hash($algorithm, $issued['token']);
        $stmt = $pdo->prepare('SELECT * FROM oauth_access_tokens WHERE token_hash = :h');
        $stmt->execute([':h' => $newHash]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        assertSame('app_test', $row['client_id'] ?? null);
        assertSame(7, (int)($row['user_id'] ?? 0));
        assertSame('mobile.status', $row['scopes'] ?? null);
        assertSame(600, $issued['expires_in']);
        assertSame(['mobile.status'], OAuthTokens::validate($issued['token'])['scopes'] ?? null);
        assertSame(null, OAuthTokens::validate('wrong-token'));
    } finally {
        Database::setInstance(null);
    }
});
