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

test('version 页：SBOM 是 CycloneDX 1.6，带 Nomen 本体和平台组件', static function (): void {
    $sbom = SBOM::generate();

    assertSame('CycloneDX', $sbom['bomFormat']);
    assertSame('1.6', $sbom['specVersion']);
    assertSame(1, $sbom['version']);
    assertMatches('/^urn:uuid:[0-9a-f-]{36}$/', $sbom['serialNumber']);

    $names = array_column($sbom['components'], 'name');
    assertTrue(in_array('PHP', $names, true), 'SBOM 应有 PHP 平台组件');
    assertTrue(in_array('Nomen', $names, true), 'SBOM 应有 Nomen 本体');
});
