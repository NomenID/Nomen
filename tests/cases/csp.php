<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Csp;
use Nomen\Src\Loading;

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

test('CSP 允许站点追加 script-src 和 connect-src 外部来源', static function (): void {
    $prop = new ReflectionProperty(Csp::class, 'config');
    $before = $prop->getValue();
    $prop->setValue(null, [
        'mode' => 'report',
        'report_uri' => '',
        'script_src' => ['https://security.example.com', 'https://security.example.com', 'bad;source', ''],
        'connect_src' => ['https://security.example.com/api'],
    ]);

    try {
        $policy = Csp::policy();
        assertTrue(str_contains($policy, "script-src 'self' 'nonce-" . Csp::nonce() . "' https://security.example.com;"), 'script-src 要接上 script_src');
        assertTrue(str_contains($policy, "connect-src 'self' https://security.example.com/api;"), 'connect-src 要接上 connect_src');
        assertTrue(!str_contains($policy, 'bad;source'), '带分号的来源不能进策略');
        assertSame(1, substr_count($policy, 'https://security.example.com;'), '重复来源只保留一次');
    } finally {
        $prop->setValue(null, $before);
    }
});

test('加载层的内联脚本带 CSP nonce', static function (): void {
    $rendered = new ReflectionProperty(Loading::class, 'rendered');
    $before = $rendered->getValue();
    $rendered->setValue(null, false);

    try {
        $html = Loading::html();
        $nonce = htmlspecialchars(Csp::nonce(), ENT_QUOTES);
        assertSame(2, substr_count($html, '<script nonce="' . $nonce . '">'), '两段加载脚本都要带 nonce');
    } finally {
        $rendered->setValue(null, $before);
    }
});
