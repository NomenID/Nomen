<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\RecoveryHelper;

test('恢复要求默认不强制补登录方式', static function (): void {
    assertSame(['off', 3], RecoveryHelper::normalizeExtraRequirement('off', 3));
    assertSame(['off', 3], RecoveryHelper::normalizeExtraRequirement(null, 3));
    assertSame(['off', 3], RecoveryHelper::normalizeExtraRequirement('随便写点别的', 3));
    assertSame(['off', 5], RecoveryHelper::normalizeExtraRequirement(false, 5));
    assertSame(['off', 4], RecoveryHelper::normalizeExtraRequirement(0, 4));
});

test('恢复要求支持建议 / 强制 / 数字 / 数组几种写法', static function (): void {
    assertSame(['advise', 3], RecoveryHelper::normalizeExtraRequirement('advise', 3));
    assertSame(['require', 3], RecoveryHelper::normalizeExtraRequirement('require', 3));
    assertSame(['require', 3], RecoveryHelper::normalizeExtraRequirement(true, 3));
    assertSame(['require', 4], RecoveryHelper::normalizeExtraRequirement(4, 3));
    assertSame(['require', 2], RecoveryHelper::normalizeExtraRequirement(['mode' => 'require', 'min' => 2], 3));
    assertSame(['require', 4], RecoveryHelper::normalizeExtraRequirement(['min' => 4], 3));
    assertSame(['advise', 3], RecoveryHelper::normalizeExtraRequirement(['mode' => 'advise'], 3));
});
