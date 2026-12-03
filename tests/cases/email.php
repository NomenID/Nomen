<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Email;

test('永不发件：空地址直接放行，不查库', static function (): void {
    assertSame(false, Email::isSuppressed(''));
    assertSame(false, Email::isSuppressed('   '));
});
