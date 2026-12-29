<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Avatars;
use Nomen\Src\Database;
use Nomen\Src\Hooks;

test('头像文件：只清理没被引用且超过保留期的文件', static function (): void {
    $directory = sys_get_temp_dir() . '/nomen-avatars-' . bin2hex(random_bytes(4));
    mkdir($directory . '/ab', 0775, true);

    $current = $directory . '/ab/current.png';
    $old = $directory . '/ab/old.png';
    $recent = $directory . '/ab/recent.png';
    file_put_contents($current, 'current');
    file_put_contents($old, 'old');
    file_put_contents($recent, 'recent');
    touch($current, time() - 120 * 86400);
    touch($old, time() - 40 * 86400);

    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, avatar TEXT)');
    $pdo->exec("INSERT INTO users (id, avatar) VALUES (1, 'ab/current.png')");
    Database::setInstance($pdo);

    $deleted = [];
    Hooks::add('asset.deleted', static function (string $kind, string $file) use (&$deleted): void {
        $deleted[] = [$kind, $file];
    }, 1);

    try {
        $preview = Avatars::prune(30, false, $directory);
        assertSame(3, $preview['scanned']);
        assertSame(2, $preview['orphans']);
        assertSame(1, $preview['eligible']);
        assertSame(['ab/old.png'], $preview['files']);
        assertSame(0, $preview['deleted']);
        assertTrue(is_file($old), '预演不删文件');
        assertTrue(is_file($current), '当前头像不删');

        $result = Avatars::prune(30, true, $directory);
        assertSame(1, $result['deleted']);
        assertTrue(!is_file($old), '过期且未被引用的文件被删');
        assertTrue(is_file($current), '被当前账号引用的文件保留');
        assertTrue(is_file($recent), '还在保留期内的文件保留');
        assertSame([['avatars', 'ab/old.png']], $deleted);
    } finally {
        Hooks::removeAll('asset.deleted');
        Database::setInstance(null);
        @unlink($current);
        @unlink($old);
        @unlink($recent);
        @rmdir($directory . '/ab');
        @rmdir($directory);
    }
});

test('头像文件：retire 把保留期的起点拨到现在', static function (): void {
    $directory = sys_get_temp_dir() . '/nomen-avatars-' . bin2hex(random_bytes(4));
    mkdir($directory, 0775, true);
    $file = $directory . '/old.png';
    file_put_contents($file, 'old');
    touch($file, time() - 90 * 86400);

    try {
        Avatars::retire('old.png', $directory);
        clearstatcache(true, $file);
        assertTrue(filemtime($file) > time() - 10, 'mtime 应被刷新');
    } finally {
        @unlink($file);
        @rmdir($directory);
    }
});
