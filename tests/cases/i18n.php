<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\I18n;

test('数量为 1 时用单数词条', static function (): void {
    assertSame('Up to 1 image', I18n::t('Up to {:n} images', ['n' => 1], 'en'));
    assertSame('1 authorization so far', I18n::t('{:count} authorizations so far', ['count' => 1], 'en'));
});

test('数量不是 1 时保持原句', static function (): void {
    assertSame('Up to 5 images', I18n::t('Up to {:n} images', ['n' => 5], 'en'));
    assertSame('0 authorizations so far', I18n::t('{:count} authorizations so far', ['count' => 0], 'en'));
});

test('没有单数词条的语言照常出原句', static function (): void {
    assertSame('最多只能上传 1 张图片', I18n::t('Up to {:n} images', ['n' => 1], 'zh-hans'));
});
