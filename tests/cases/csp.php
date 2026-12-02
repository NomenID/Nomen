<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Csp;

test('CSP 策略带 nonce、禁内联事件之外的默认源', static function (): void {
    $policy = Csp::policy();

    assertMatches('/script-src \'self\' \'nonce-[A-Za-z0-9_-]{16,}\'/', $policy);
    assertTrue(str_contains($policy, "frame-ancestors 'none'"), '授权页要禁止被嵌套');
    assertTrue(str_contains($policy, "object-src 'none'"), '不该允许 object');
    assertTrue(str_contains($policy, "base-uri 'self'"), 'base 只允许本站');
    assertTrue(!str_contains($policy, 'unsafe-eval'), '不该放 eval');
});

test('同一次请求里 nonce 不变', static function (): void {
    assertSame(Csp::nonce(), Csp::nonce());
    assertTrue(strlen(Csp::nonce()) >= 20, 'nonce 至少 20 个字符');
});

test('模式只认 off / report / enforce', static function (): void {
    assertTrue(in_array(Csp::mode(), ['off', 'report', 'enforce'], true));
});
