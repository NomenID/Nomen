<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Api;

function apiHelp(): array
{
    $method = new ReflectionMethod(Api::class, 'help');
    $method->setAccessible(true);

    return (array)$method->invoke(null);
}

test('站点 API help 固定英文并带模块参数说明', static function (): void {
    $help = apiHelp();
    $actions = (array)$help['actions'];

    assertSame('Show this help', $actions['help']['description'] ?? null);
    assertTrue(isset($actions['help']['parameters']));
    assertTrue(isset(((array)$actions['query']['parameters'])['titles']));

    $meta = (array)$help['query']['meta'];
    assertSame('Nomen version', $meta['version']['description'] ?? null);
    assertTrue(isset(((array)$meta['siteinfo']['parameters'])['siprop']));

    $json = (string)json_encode($help);
    assertTrue(preg_match('/\p{Han}/u', $json) === 0, 'help 里不该有中文');
});

test('插件能向站点 API 注册带参数说明的模块', static function (): void {
    $class = new ReflectionClass(Api::class);
    $backup = [];
    foreach (['actions', 'meta', 'lists', 'props'] as $property) {
        $backup[$property] = $class->getProperty($property)->getValue();
    }

    try {
        Api::list('zz-test', static fn(array $params): array => ['zz' => 1], 'public', 'Test module', [
            'limit' => 'Maximum number of results',
        ]);

        $help = apiHelp();
        $lists = (array)$help['query']['list'];

        assertSame('Test module', $lists['zz-test']['description'] ?? null);
        assertSame('Maximum number of results', ((array)$lists['zz-test']['parameters'])['limit'] ?? null);
    } finally {
        foreach ($backup as $property => $value) {
            $class->getProperty($property)->setValue(null, $value);
        }
    }
});
