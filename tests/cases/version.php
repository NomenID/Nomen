<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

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
