<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\GeoIP;

test('GeoIP 没装插件时不可用，位置为空', static function (): void {
    GeoIP::setResolvers(null, null);

    assertSame(false, GeoIP::available());
    assertSame('', GeoIP::getLocation('1.1.1.1'));
});

test('GeoIP 插件装上后由解析器返回位置，卸下后隐藏', static function (): void {
    GeoIP::setResolvers(
        static fn(string $ip): ?string => $ip === '1.1.1.1' ? 'AU' : null,
        static fn(string $ip): string => $ip === '1.1.1.1' ? 'Australia' : ''
    );

    try {
        assertSame(true, GeoIP::available());
        assertSame('Australia', GeoIP::getLocation('1.1.1.1'));
        assertSame('', GeoIP::getLocation('8.8.8.8'));
    } finally {
        GeoIP::setResolvers(null, null);
    }

    assertSame(false, GeoIP::available());
});
