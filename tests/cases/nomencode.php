<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Hooks;
use Nomen\Src\NomenCode;

Hooks::add('nomencode.cache.ttl', static fn(): int => 0);
NomenCode::register('redirect');

test('NomenCode 解析 @ 指令和参数', static function (): void {
    $parsed = NomenCode::parse("@redirect|way=temporary|target=/w/start\n\nbody");
    $directive = NomenCode::first($parsed, 'redirect');

    assertSame('redirect', $directive['name']);
    assertSame('temporary', $directive['args']['way']);
    assertSame('/w/start', $directive['args']['target']);
    assertSame("\nbody", $parsed['text']);
});

test('NomenCode 的 offnomen 和代码块不解析', static function (): void {
    $off = NomenCode::parse("<offnomen>@redirect|target=/x</offnomen>\n\nbody");
    assertSame([], $off['directives']);
    assertSame("@redirect|target=/x\n\nbody", $off['text']);

    $fence = NomenCode::parse("```\n@redirect|target=/x\n```\n\nbody");
    assertSame([], $fence['directives']);
    assertSame("```\n@redirect|target=/x\n```\n\nbody", $fence['text']);
});

test('NomenCode 只认已登记的指令', static function (): void {
    $parsed = NomenCode::parse("@hello|there\n\nbody");

    assertSame([], $parsed['directives']);
    assertSame("@hello|there\n\nbody", $parsed['text']);
});

test('NomenCode 支持不带 @ 的裸指令', static function (): void {
    NomenCode::register('baretest', ['bare' => true]);
    $parsed = NomenCode::parse("baretest|target=/x\n\nbody");
    $directive = NomenCode::first($parsed, 'baretest');

    assertSame('/x', $directive['args']['target']);
    assertSame("\nbody", $parsed['text']);
});
