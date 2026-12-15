<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Hooks;
use Nomen\Src\NomenCode;
use Nomen\Src\PluginSettings;
use Nomen\Src\Plugins;

final class NomenCodeManifestHandlers
{
    public static function tag(string $inner, array $context): string
    {
        return '[' . $inner . ']';
    }

    public static function upper(array $args, array $context): string
    {
        return strtoupper($args[0] ?? '');
    }

    public static function empty(array $args, array $context): string
    {
        return 'ok';
    }
}

test('插件版本约束认 >= / ^ / ~ 和 quickbuild 后缀', static function (): void {
    assertTrue(Plugins::satisfiesVersion('1.4.5', '>=1.4.2'));
    assertTrue(!Plugins::satisfiesVersion('1.4.1', '>=1.4.2'));
    assertTrue(Plugins::satisfiesVersion('1.4.5', '^1.4.2'));
    assertTrue(!Plugins::satisfiesVersion('2.0.0', '^1.4.2'));
    assertTrue(Plugins::satisfiesVersion('1.4.9', '~1.4.2'));
    assertTrue(!Plugins::satisfiesVersion('1.5.0', '~1.4.2'));
    assertTrue(Plugins::satisfiesVersion('1.5.0+qb.20261201', '>=1.5.0'), 'qb 版本按基础版本比较');
    assertTrue(Plugins::satisfiesVersion('1.21.0+qb.202612151430', '>=1.21.0'), '带时分的 QuickBuild 同样按基础版本比较');
    assertTrue(Plugins::satisfiesVersion('9.9.9', ''), '不写约束就是任意版本');
    assertTrue(Plugins::satisfies('1.4.0', '>=1.2.0'), '老的 satisfies 入口保持可用');
});

test('清单 nomenCode 注册标签 / 函数 / 指令', static function (): void {
    Hooks::add('nomencode.render.cache.ttl', static fn(): int => 0);

    Plugins::registerNomenCode('zz-nomencode', [
        'nomenCode' => [
            'tags'       => ['zzref' => [NomenCodeManifestHandlers::class, 'tag']],
            'functions'  => [
                'zzupper' => [NomenCodeManifestHandlers::class, 'upper'],
                'zzempty' => [NomenCodeManifestHandlers::class, 'empty'],
            ],
            'directives' => ['zznotice' => ['bare' => true]],
        ],
    ]);

    assertTrue(NomenCode::tag('zzref') !== null);
    assertTrue(NomenCode::function('zzupper') !== null);
    assertSame(true, NomenCode::directives()['zznotice']['bare'] ?? null);

    assertSame('<p>[x]</p>', NomenCode::render('{zzref}x{/zzref}'));
    assertSame('<p>ABC</p>', NomenCode::render('{zzupper:abc}'));
    assertSame('<p>ok</p>', NomenCode::render('{zzempty}'), '零参数函数可以省冒号');
});

test('requires.plugins 决定加载顺序，缺依赖的整条跳过', static function (): void {
    $manifests = [
        'alpha' => ['version' => '1.0.0'],
        'beta'  => ['version' => '1.2.0', 'requires' => ['plugins' => ['alpha' => '^1.0']]],
        'gamma' => ['version' => '2.0.0', 'requires' => ['plugins' => ['beta' => '>=1.1']]],
        'delta' => ['version' => '0.1.0', 'requires' => ['plugins' => ['ghost']]],
    ];

    $result = Plugins::orderByRequirements($manifests, ['gamma', 'beta', 'alpha', 'delta']);

    assertSame(['alpha', 'beta', 'gamma'], $result['order']);
    assertSame(['ghost'], $result['blocked']['delta'] ?? null);
    assertTrue(!in_array('delta', $result['order'], true), '缺依赖的插件不加载');
});

test('requires.plugins 成环不会死循环，也不吞掉插件', static function (): void {
    $manifests = [
        'left'  => ['version' => '1.0.0', 'requires' => ['plugins' => ['right']]],
        'right' => ['version' => '1.0.0', 'requires' => ['plugins' => ['left']]],
    ];

    $result = Plugins::orderByRequirements($manifests, ['left', 'right']);

    assertSame(2, count($result['order']));
    assertTrue(in_array('left', $result['order'], true));
    assertTrue(in_array('right', $result['order'], true));
});

test('assets 依赖把被依赖的资源排在前面，priority 只管同层', static function (): void {
    $method = new ReflectionMethod(Plugins::class, 'orderAssets');

    $defs = [
        'app.js'    => ['deps' => ['vendor.js'], 'when' => [], 'priority' => 10],
        'vendor.js' => ['deps' => [], 'when' => [], 'priority' => 30],
        'extra.js'  => ['deps' => [], 'when' => [], 'priority' => 5],
    ];

    assertSame(['extra.js', 'vendor.js', 'app.js'], $method->invoke(null, $defs, 'demo'));
});

test('assets 的 when 是路径通配，空数组表示全站', static function (): void {
    $method = new ReflectionMethod(Plugins::class, 'whenMatches');

    assertTrue($method->invoke(null, [], '/anything'));
    assertTrue($method->invoke(null, ['/admin*'], '/admin/users'));
    assertTrue($method->invoke(null, ['/admin*'], '/admin'));
    assertTrue(!$method->invoke(null, ['/admin*'], '/login'));
    assertTrue($method->invoke(null, ['/w/*'], '/w/plugin-pages'));
    assertTrue($method->invoke(null, ['/w/*', '/login'], '/login'), '多条里命中一条就加载');
});

test('插件 settings：默认值、类型校验、只存声明过的键', static function (): void {
    $slug = 'zz-test-settings';
    $file = PluginSettings::storageFile($slug);

    PluginSettings::register($slug, [
        'endpoint' => ['type' => 'url', 'default' => 'https://example.com/hook'],
        'retries'  => ['type' => 'int', 'default' => 3, 'min' => 0, 'max' => 10],
        'enabled'  => ['type' => 'bool', 'default' => true],
        'mode'     => ['type' => 'enum', 'options' => ['fast', 'safe'], 'default' => 'safe'],
        'tags'     => ['type' => 'list', 'default' => []],
        'token'    => ['type' => 'string', 'default' => '', 'secret' => true],
    ]);

    try {
        assertSame('https://example.com/hook', PluginSettings::get($slug, 'endpoint'));
        assertSame(3, PluginSettings::get($slug, 'retries'));

        $bad = PluginSettings::save($slug, ['retries' => '99', 'nope' => 1]);
        assertSame(false, $bad['ok']);
        assertSame(2, count($bad['errors']), '越界和未知键各报一条');
        assertTrue(!is_file($file), '有错时整批不写');

        $ok = PluginSettings::save($slug, ['retries' => '5', 'tags' => "a, b, a", 'enabled' => 'off']);
        assertSame(true, $ok['ok']);
        assertSame(5, PluginSettings::get($slug, 'retries'));
        assertSame(['a', 'b'], PluginSettings::get($slug, 'tags'));
        assertSame(false, PluginSettings::get($slug, 'enabled'));
        assertSame('safe', PluginSettings::get($slug, 'mode'), '没提交的键保持默认');

        $export = PluginSettings::export($slug);
        assertSame('', $export['values']['token'], '没设过值的 secret 显示为空');

        PluginSettings::save($slug, ['token' => 'shhh']);
        assertSame('••••••', PluginSettings::export($slug)['values']['token'], '设过值的 secret 只显示掩码');
    } finally {
        if (is_file($file)) {
            @unlink($file);
        }

        $prop = new ReflectionProperty(PluginSettings::class, 'schemas');
        $schemas = $prop->getValue();
        unset($schemas[$slug]);
        $prop->setValue(null, $schemas);
    }
});
