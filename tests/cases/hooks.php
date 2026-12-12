<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

require_once dirname(__DIR__, 2) . '/src/I18n.php';

use Nomen\Controllers\AuthController;
use Nomen\Src\Hooks;
use Nomen\Src\Plugins;
use Nomen\Src\SecurityScreen;

test('auth.login.pre 返回 block / challenge / allow 时的约定', function (): void {
    Hooks::add('auth.login.pre', static function (array $screen, array $context): array {
        return match ($context['identifier']) {
            'blocked'   => ['decision' => 'block', 'message' => 'stop', 'payload' => ['x' => 1]],
            'challenge' => ['decision' => 'challenge'],
            'weird'     => ['decision' => 'whatever'],
            default     => $screen,
        };
    }, 1);

    $blocked = AuthController::screenLoginRequest('password', 'blocked', [
        ['id' => 3, 'username' => 'alice', 'email' => 'a@example.com', 'password_hash' => 'SECRET'],
    ], true);

    assertSame('block', $blocked['decision']);
    assertSame('stop', $blocked['message']);
    assertSame(['x' => 1], $blocked['payload']);
    assertSame(3, $blocked['user_id']);
    assertTrue(!str_contains(json_encode($blocked['context']), 'SECRET'), '密码哈希不能交给插件');

    $challenge = AuthController::screenLoginRequest('password', 'challenge', []);
    assertSame('challenge', $challenge['decision']);
    assertSame('Please complete the human check', $challenge['message']);

    assertSame(null, AuthController::screenLoginRequest('password', 'fine', []));
    assertSame(null, AuthController::screenLoginRequest('password', 'weird', []), '未知 decision 按放行处理');
});

test('auth.register.pre 的 degraded 用兜底文案', function (): void {
    Hooks::add('auth.register.pre', static fn(array $screen, array $context): array => [
        'decision' => 'degraded',
    ], 1);

    $result = AuthController::screenRegisterRequest(['username' => 'newbie', 'email' => 'n@example.com']);
    assertSame('degraded', $result['decision']);
    assertSame('Service temporarily unavailable, try again later', $result['message']);
});

test('插件 provides 只收自己 slug 前缀的钩子', function (): void {
    $method = new ReflectionMethod(Plugins::class, 'registerProvides');
    $method->setAccessible(true);
    $method->invoke(null, 'bookmarks', ['provides' => [
        'bookmarks.saved' => '书签保存之后',
        'bookmarks.page.rendered' => '书签页渲染完之后',
        'pages.saved' => '别人的命名空间',
    ]]);

    $provided = Plugins::providedHooks()['bookmarks'] ?? [];
    assertTrue(isset($provided['bookmarks.saved']));
    assertTrue(isset($provided['bookmarks.page.rendered']));
    assertTrue(!isset($provided['pages.saved']));
});

test('Hooks::define 记定义，别的命名空间不能抢', function (): void {
    assertTrue(Hooks::define('demo.page.rendered', [
        'owner'       => 'demo',
        'type'        => 'filter',
        'args'        => 'html, page',
        'description' => '演示页渲染完之后',
    ]));

    $definition = Hooks::describe('demo.page.rendered');
    assertSame('demo', $definition['owner']);
    assertSame('filter', $definition['type']);
    assertSame('html, page', $definition['args']);

    assertTrue(!Hooks::define('demo.page.rendered', ['owner' => 'other']), '别人的命名空间不能定义');
    assertTrue(!Hooks::define('demo.page.rendered', ['owner' => 'demo', 'type' => 'whatever']), '类型不合法');
});

test('auth.human_check 的默认值与插件返回约定', function (): void {
    $method = new ReflectionMethod(AuthController::class, 'humanCheck');
    $method->setAccessible(true);

    assertSame(
        ['required' => true, 'verified' => false],
        $method->invoke(null, 'login', 'render', true, 'alice'),
        '没有插件时保持核心原来的行为'
    );

    $seen = [];
    Hooks::add('auth.human_check', static function (array $check, array $context) use (&$seen): array {
        $seen[] = $context;
        return $context['page'] === 'login'
            ? ['required' => false, 'verified' => false]
            : ['required' => true, 'verified' => true];
    }, 1);

    assertSame(
        ['required' => false, 'verified' => false],
        $method->invoke(null, 'login', 'render', true, 'alice')
    );
    assertSame(
        ['required' => true, 'verified' => true],
        $method->invoke(null, 'register', 'verify', true, 'alice')
    );
    assertSame('alice', $seen[0]['identifier'] ?? '');
    assertSame('login', $seen[0]['page'] ?? '');
    assertSame('render', $seen[0]['stage'] ?? '');
});

test('Hooks::alias 两个方向都触发，并标记弃用', function (): void {
    $calls = [];

    Hooks::add('demo.old_event', static function (string $value) use (&$calls): void {
        $calls[] = 'old:' . $value;
    }, 10, 'legacy-plugin');

    Hooks::alias('demo.old_event', 'demo.new_event', '2.0.0');

    Hooks::add('demo.new_event', static function (string $value) use (&$calls): void {
        $calls[] = 'new:' . $value;
    }, 20, 'modern-plugin');

    Hooks::run('demo.new_event', ['a']);
    assertSame(['old:a', 'new:a'], $calls, '触发新名字时旧监听者也跑');

    $calls = [];
    Hooks::run('demo.old_event', ['b']);
    assertSame(['old:b', 'new:b'], $calls, '触发旧名字时新监听者也跑');

    assertSame('demo.new_event', Hooks::canonicalName('demo.old_event'));
    assertSame('demo.new_event', Hooks::deprecated()['demo.old_event']['replacement']);

    $listeners = Hooks::listeners()['demo.new_event'] ?? [];
    assertSame(2, count($listeners));
});


test('Hooks::remove / removeAll 摘得掉监听者，别名一起算', static function (): void {
    $calls = [];

    $first = static function (string $value) use (&$calls): void {
        $calls[] = 'first:' . $value;
    };
    $second = static function (string $value) use (&$calls): void {
        $calls[] = 'second:' . $value;
    };

    Hooks::add('demo.remove_event', $first, Hooks::EARLY, 'a');
    Hooks::add('demo.remove_event', $second, Hooks::LATE, 'b');

    assertTrue(Hooks::remove('demo.remove_event', $second), '按回调摘掉');
    Hooks::run('demo.remove_event', ['x']);
    assertSame(['first:x'], $calls);

    // 按优先级摘：只摘 EARLY 那个
    assertTrue(Hooks::remove('demo.remove_event', $first, Hooks::EARLY));
    assertTrue(!Hooks::has('demo.remove_event'));

    // 不存在的回调返回 false，不报错
    assertTrue(!Hooks::remove('demo.remove_event', $second));

    Hooks::add('demo.remove_alias_old', $first);
    Hooks::alias('demo.remove_alias_old', 'demo.remove_alias_new');
    assertTrue(Hooks::remove('demo.remove_alias_new', $first), '用新名字摘旧名字注册的回调');
    assertTrue(!Hooks::has('demo.remove_alias_old'));
});

test('Hooks::did / doing / current 给出触发上下文', static function (): void {
    $seen = [];

    Hooks::add('demo.context', static function (string $value) use (&$seen): void {
        $seen[] = [
            'current' => Hooks::current(),
            'doing'   => Hooks::doing('demo.context'),
            'did'     => Hooks::did('demo.context'),
            'value'   => $value,
        ];
    }, 5);

    Hooks::run('demo.context', ['one']);
    Hooks::run('demo.context', ['two']);

    assertSame('demo.context', $seen[0]['current']);
    assertSame(true, $seen[0]['doing']);
    assertSame(1, $seen[0]['did'], '第一次触发时计数是 1');
    assertSame(2, $seen[1]['did'], '第二次触发时计数是 2');
    assertSame('two', $seen[1]['value']);

    assertSame(false, Hooks::doing('demo.context'), '跑完之后不在栈里');
    assertSame(null, Hooks::current());
});

test('all 钩子观察每个事件，但不能改值或中断', static function (): void {
    $observed = [];

    Hooks::add('all', static function (string $event, array $args) use (&$observed): bool {
        if (str_starts_with($event, 'demo.all')) {
            $observed[$event] = $args;
        }

        return false; // 故意返回 false：all 是观察者，不该中断
    }, 1, 'debug');

    Hooks::run('demo.all_action', ['a', 1]);
    $filtered = Hooks::filter('demo.all_filter', 'value', ['ctx']);

    assertSame('value', $filtered, 'all 的返回值被忽略');
    assertSame(['a', 1], $observed['demo.all_action'] ?? null);
    assertSame(['value', ['ctx']], $observed['demo.all_filter'] ?? null);

    Hooks::removeAll('all');
});

test('SecurityScreen：密码 / 恢复钩子只认 allow / block / degraded', function (): void {
    Hooks::add('user.password.change.pre', static function (array $screen, array $context): array {
        return match ($context['source']) {
            'blocked'  => ['decision' => 'block', 'message' => 'nope', 'payload' => ['reason' => 'weak']],
            'degraded' => ['decision' => 'degraded'],
            'challenge' => ['decision' => 'challenge'],
            'weird'    => ['decision' => 'whatever'],
            default    => $screen,
        };
    }, 1);

    $blocked = SecurityScreen::check('user.password.change.pre', ['source' => 'blocked']);
    assertSame('block', $blocked['decision']);
    assertSame('nope', $blocked['message']);
    assertSame(['reason' => 'weak'], $blocked['payload']);

    $degraded = SecurityScreen::check('user.password.change.pre', ['source' => 'degraded']);
    assertSame('degraded', $degraded['decision']);
    assertSame('', $degraded['message'], 'message 留空，由调用方给兜底文案');

    assertSame(null, SecurityScreen::check('user.password.change.pre', ['source' => 'fine']));
    assertSame(null, SecurityScreen::check('user.password.change.pre', ['source' => 'challenge']), '密码流程不支持 challenge');
    assertSame(null, SecurityScreen::check('user.password.change.pre', ['source' => 'weird']), '未知 decision 按放行处理');

    assertSame('nope', SecurityScreen::message(['message' => 'nope'], 'fallback'));
    assertSame('fallback', SecurityScreen::message(['message' => ''], 'fallback'));

    Hooks::removeAll('user.password.change.pre');
});
