<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

use Nomen\Src\AutoUpdate;

/** 造一份 JSON 行的更新日志，返回路径 */
$logFile = static function (array $entries): string {
    $path = tempnam(sys_get_temp_dir(), 'nomen-log-');
    $lines = '';
    foreach ($entries as $entry) {
        $lines .= json_encode($entry, JSON_UNESCAPED_UNICODE) . "\n";
    }
    file_put_contents($path, $lines);
    register_shutdown_function(static fn () => @unlink($path));

    return $path;
};

test('更新日志新的在前，级别与关键字能筛', static function () use ($logFile): void {
    $file = $logFile([
        ['ts' => '2026-12-02T08:00:00Z', 'level' => 'info', 'step' => 'prepare', 'message' => '准备更新目录'],
        ['ts' => '2026-12-02T08:00:01Z', 'level' => 'warning', 'step' => 'backup', 'message' => '备份跳过 uploads'],
        ['ts' => '2026-12-02T08:00:02Z', 'level' => 'error', 'step' => 'download', 'message' => 'Download failed: timeout'],
    ]);

    $all = AutoUpdate::readLogFrom($file);
    assertSame(3, $all['total']);
    assertSame('download', $all['entries'][0]['step'], '最后写的最先出现');
    assertSame(1, $all['counts']['error']);
    assertSame(1, $all['counts']['warning']);
    assertSame(1, $all['counts']['info']);

    $errors = AutoUpdate::readLogFrom($file, 'error');
    assertSame(1, $errors['total']);
    assertSame('download', $errors['entries'][0]['step']);

    // 大小写不敏感，message 和 step 都算
    $byStep = AutoUpdate::readLogFrom($file, '', 'BACKUP');
    assertSame(1, $byStep['total']);
    $byMessage = AutoUpdate::readLogFrom($file, '', 'timeout');
    assertSame(1, $byMessage['total']);
    assertSame(0, AutoUpdate::readLogFrom($file, '', '没这条')['total']);
});

test('更新日志分页与级别数字', static function () use ($logFile): void {
    $entries = [];
    for ($i = 1; $i <= 30; $i++) {
        $entries[] = [
            'ts'      => '2026-12-02T08:00:' . str_pad((string)$i, 2, '0', STR_PAD_LEFT) . 'Z',
            'level'   => $i % 3 === 0 ? 'error' : 'info',
            'step'    => 'step' . $i,
            'message' => '第 ' . $i . ' 条',
        ];
    }
    $file = $logFile($entries);

    $first = AutoUpdate::readLogFrom($file, '', '', 1, 20);
    assertSame(30, $first['total']);
    assertSame(2, $first['pages']);
    assertSame(20, count($first['entries']));
    assertSame('step30', $first['entries'][0]['step']);

    $second = AutoUpdate::readLogFrom($file, '', '', 2, 20);
    assertSame(10, count($second['entries']));
    assertSame('step10', $second['entries'][0]['step']);

    // 超出页码夹到最后一页，不会给空页
    $beyond = AutoUpdate::readLogFrom($file, '', '', 99, 20);
    assertSame(2, $beyond['page']);

    // 关键字过滤后的级别数字，是给标签显示用的：第 2 / 20…29 共 11 条，其中 21、24、27 是 error
    $filtered = AutoUpdate::readLogFrom($file, 'error', '第 2');
    assertSame(3, $filtered['total'], '级别筛选后 total 只算这一级');
    assertSame(3, $filtered['counts']['error']);
    assertSame(8, $filtered['counts']['info']);
});
