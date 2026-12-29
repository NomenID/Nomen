<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\SBOM;
use Nomen\Src\Special\Version;

test('version 页：正式版版本号链到官方版本页', static function (): void {
    assertSame('https://nomenid.org/w/version/1.20.2', Version::versionUrl('1.20.2'));
});

test('version 页：QuickBuild 版本号链到版本目录那一页', static function (): void {
    assertSame(
        'https://nomenid.org/w/quickbuild-version/1.21.0-qb.202612151530',
        Version::versionUrl('1.21.0+qb.202612151530')
    );
    assertSame(
        'https://nomenid.org/w/quickbuild-version/1.5.0-qb.20261112',
        Version::versionUrl('1.5.0+qb.20261112')
    );
});

test('version 页：认不出的版本号不给链接', static function (): void {
    assertSame(null, Version::versionUrl(''));
    assertSame(null, Version::versionUrl('dev'));
    assertSame(null, Version::versionUrl('1.20.0-rc.1'));
    assertSame(null, Version::versionUrl('1.20'));
});

test('version 页：匿名也能看到 SBOM 下载链接', static function (): void {
    assertTrue(
        str_contains(Version::render(), '/special/version/sbom'),
        '匿名版本页应显示 SBOM 下载链接'
    );
});

test('version 页：PHP 扩展默认关闭，打开配置后才列出', static function (): void {
    $config = require dirname(__DIR__, 2) . '/config/version.php';
    assertSame(false, $config['show_php_extensions'] ?? null, 'PHP 扩展应默认关闭');

    $findPhp = static function (array $sbom): array {
        foreach ($sbom['components'] as $component) {
            if (($component['name'] ?? '') === 'PHP') {
                return $component;
            }
        }

        throw new RuntimeException('SBOM 里没有 PHP 组件');
    };

    $off = $findPhp(SBOM::generate());
    $on = $findPhp(SBOM::generate(true));
    $loaded = array_filter(get_loaded_extensions(), static fn(string $name): bool => $name !== 'Core');

    assertTrue(($off['components'] ?? []) === [], '默认 SBOM 不应列出 PHP 扩展');
    assertSame(count($loaded), count($on['components'] ?? []), '打开后应列出全部 PHP 扩展');
});

test('version 页：SBOM 是 CycloneDX 1.6，带 Nomen 本体和平台组件', static function (): void {
    $sbom = SBOM::generate();

    assertSame('CycloneDX', $sbom['bomFormat']);
    assertSame('1.6', $sbom['specVersion']);
    assertSame(1, $sbom['version']);
    assertMatches('/^urn:uuid:[0-9a-f-]{36}$/', $sbom['serialNumber']);

    $names = array_column($sbom['components'], 'name');
    assertTrue(in_array('PHP', $names, true), 'SBOM 应有 PHP 平台组件');
    assertTrue(in_array('Nomen', $names, true), 'SBOM 应有 Nomen 本体');

    if (defined('INTL_ICU_VERSION')) {
        assertTrue(in_array('ICU', $names, true), 'SBOM 应包含 ICU');
    }
});
