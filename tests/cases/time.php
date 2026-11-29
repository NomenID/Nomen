<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\Time;
use Nomen\Src\UserActivity;

test('UTC 时间按 IANA 时区显示，夏令时自动生效', static function (): void {
    $shanghai = new DateTimeZone('Asia/Shanghai');
    $newYork = new DateTimeZone('America/New_York');

    assertSame('2026-11-29 12:00', Time::formatIn('2026-11-29 04:00:00', 'Y-m-d H:i', $shanghai));
    // 2026-03-08 美东进入夏令时：07:00Z 是 EDT（-4），06:30Z 还是 EST（-5）
    assertSame('2026-03-08 03:00', Time::formatIn('2026-03-08 07:00:00', 'Y-m-d H:i', $newYork));
    assertSame('2026-03-08 01:30', Time::formatIn('2026-03-08 06:30:00', 'Y-m-d H:i', $newYork));
});

test('用户输入的本地时间按同一时区转 UTC', static function (): void {
    $shanghai = new DateTimeZone('Asia/Shanghai');

    assertSame('2026-11-29 04:00:00', Time::parseIn('2026-11-29T12:00', $shanghai));
    assertSame('2026-11-29 04:00:00', Time::parseIn('2026-11-29 12:00:00', $shanghai));
    assertSame(null, Time::parseIn('not a time', $shanghai));
});

test('按本地一整天换算查询边界', static function (): void {
    $shanghai = new DateTimeZone('Asia/Shanghai');

    assertSame('2026-11-28 16:00:00', Time::dayStartUtc('2026-11-29', $shanghai));
    assertSame('2026-11-29 16:00:00', Time::dayEndUtc('2026-11-29', $shanghai));
});

test('行里的 *_at 转本地，日期列不动', static function (): void {
    $row = [
        'created_at' => '2026-11-29 04:00:00',
        'birth_date' => '2012-05-01',
        'last_login_ip' => '127.0.0.1',
    ];

    // 默认站点时区 UTC，转换后文本不变
    $out = Time::localizeRow($row);
    assertSame('2026-11-29 04:00', $out['created_at']);
    assertSame('2012-05-01', $out['birth_date']);
    assertSame('127.0.0.1', $out['last_login_ip']);
});

test('旧库时间按配置时区一次性转 UTC', static function (): void {
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec('CREATE TABLE users (id INTEGER PRIMARY KEY, created_at TEXT, updated_at TEXT)');
    $pdo->exec("INSERT INTO users (created_at, updated_at) VALUES ('2026-11-29 12:00:00', '2026-11-29 12:00:00')");

    $rows = Time::convertLegacy($pdo, new DateTimeZone('Asia/Shanghai'));

    assertSame(1, $rows);
    $row = $pdo->query('SELECT created_at, updated_at FROM users WHERE id = 1')->fetch(PDO::FETCH_ASSOC);
    assertSame('2026-11-29 04:00:00', $row['created_at']);
    assertSame('2026-11-29 04:00:00', $row['updated_at']);
});

test('UTC 转换标记只落一次', static function (): void {
    $pdo = new PDO('sqlite::memory:', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    assertSame(true, Time::legacyConversionNeeded($pdo));
    Time::markLegacyConverted($pdo, 3, 'Asia/Shanghai');
    assertSame(false, Time::legacyConversionNeeded($pdo));
});

test('活跃配置默认 30 秒节流、15 分钟在线窗口', static function (): void {
    UserActivity::flush();

    assertSame(30, UserActivity::throttle());
    assertSame(900, UserActivity::onlineWindow());
    assertSame(true, UserActivity::onlineEnabled());
});
