<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Assets;
use Nomen\Src\Hooks;
use Nomen\Src\IconUpload;
use Nomen\Src\RecoveryHelper;

test('Assets::url 默认保持站内相对路径', function (): void {
    assertSame('/assets/avatars/a.png', Assets::url('avatars', 'a.png'));
    assertSame('/assets/avatars/a.png', Assets::url('avatars', '/a.png'));
    assertSame('/assets/develops/i.png', IconUpload::url('i.png'));
    assertSame('', IconUpload::url(null));
    assertSame('/assets/recovery/12/1-a.png', RecoveryHelper::attachmentUrl(12, '1-a.png'));
});

test('Assets::storePath 为启用分桶的类型生成两位哈希子目录', function (): void {
    $path = Assets::storePath('avatars', 'a.png');
    $alphabet = '0123456789abcdefghijklmnopqrstuvwxyz';
    $n = hexdec(substr(md5('a.png'), 0, 4)) % 1296;
    $bucket = $alphabet[intdiv($n, 36)] . $alphabet[$n % 36];

    assertMatches('#^[0-9a-z]{2}/a\.png$#', $path);
    assertSame($bucket . '/a.png', $path);
    assertSame('i.png', Assets::storePath('develops', 'i.png'));
    assertSame('/assets/avatars/' . $bucket . '/a.png', Assets::url('avatars', $path));
});

test('Assets::resolve 只解析站内 /assets/<kind>/ 路径', function (): void {
    assertSame('/assets/develops/logo.png', Assets::resolve('/assets/develops/logo.png'));
    assertSame('/assets/providers/github.svg', Assets::resolve('/assets/providers/github.svg'));
    assertSame('https://example.com/a.png', Assets::resolve('https://example.com/a.png'));
});

test('asset.base_url 可以按类型覆盖基址', function (): void {
    Hooks::add('asset.base_url', static function (string $base, string $kind): ?string {
        return $kind === 'avatars' ? 'https://avatars.example.test/u' : null;
    }, 1);

    try {
        assertSame('https://avatars.example.test/u/a.png', Assets::url('avatars', 'a.png'));
        assertSame('/assets/develops/i.png', Assets::url('develops', 'i.png'));
    } finally {
        Hooks::removeAll('asset.base_url');
    }
});

test('asset.kinds 可以注册新的资源类型', function (): void {
    Hooks::add('asset.kinds', static function (array $kinds): array {
        $kinds['banners'] = '/assets/banners/';
        return $kinds;
    }, 1);

    try {
        assertSame('/assets/banners/b.png', Assets::url('banners', 'b.png'));
    } finally {
        Hooks::removeAll('asset.kinds');
    }
});

test('asset.url 收到完整上下文并可改写最终 URL', function (): void {
    $seen = null;
    Hooks::add('asset.url', static function (string $url, string $kind, string $path, array $context) use (&$seen): string {
        $seen = [$url, $kind, $path, $context];
        return 'https://cdn.example.test/' . $kind . '/' . $path . '?signed=1';
    }, 1);

    try {
        assertSame('https://cdn.example.test/avatars/a.png?signed=1', Assets::url('avatars', 'a.png'));
        assertSame('/assets/avatars/a.png', $seen[0]);
        assertSame('avatars', $seen[1]);
        assertSame('a.png', $seen[2]);
        assertSame('', $seen[3]['base']);
    } finally {
        Hooks::removeAll('asset.url');
    }
});

test('asset.stored / asset.deleted 通知携带类型、文件与上下文', function (): void {
    $events = [];
    Hooks::add('asset.stored', static function (string $kind, string $file, array $context) use (&$events): void {
        $events[] = ['stored', $kind, $file, $context];
    }, 1);
    Hooks::add('asset.deleted', static function (string $kind, string $file, array $context) use (&$events): void {
        $events[] = ['deleted', $kind, $file, $context];
    }, 1);

    try {
        Assets::stored('avatars', 'a.png', ['user_id' => 7]);
        Assets::deleted('avatars', 'old.png', ['user_id' => 7]);
        assertSame([
            ['stored', 'avatars', 'a.png', ['user_id' => 7]],
            ['deleted', 'avatars', 'old.png', ['user_id' => 7]],
        ], $events);
    } finally {
        Hooks::removeAll('asset.stored');
        Hooks::removeAll('asset.deleted');
    }
});
