<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\Cli;

use Nomen\Src\Avatars as AvatarStore;
use Throwable;

class Avatars
{
    public static function run(array $args): int
    {
        $days = 30;
        $apply = false;

        for ($i = 0; $i < count($args); $i++) {
            $arg = (string)$args[$i];
            if ($arg === '--yes') {
                $apply = true;
                continue;
            }
            if ($arg === '--help' || $arg === '-h') {
                self::usage();
                return 0;
            }
            if ($arg === '--days' && isset($args[$i + 1])) {
                $days = (int)$args[++$i];
                continue;
            }
            if (str_starts_with($arg, '--days=')) {
                $days = (int)substr($arg, 7);
                continue;
            }

            fwrite(STDERR, '未知参数：' . $arg . PHP_EOL . PHP_EOL);
            self::usage();
            return 1;
        }

        if ($days < 0) {
            fwrite(STDERR, '--days 不能是负数' . PHP_EOL);
            return 1;
        }

        try {
            $result = AvatarStore::prune($days, $apply);
        } catch (Throwable $e) {
            fwrite(STDERR, '读取当前头像失败，已中止（没有删除任何文件）：' . $e->getMessage() . PHP_EOL);
            return 1;
        }

        $action = $apply ? '删除' : '可删除';
        echo '头像文件：扫描 ' . $result['scanned'] . ' 个，未被当前账号引用 ' . $result['orphans'] . ' 个'
            . '，超过 ' . $result['days'] . ' 天' . $action . ' ' . $result['eligible'] . ' 个'
            . '（' . number_format((int)$result['bytes']) . ' 字节）' . PHP_EOL;

        if ($result['files'] !== []) {
            foreach (array_slice($result['files'], 0, 20) as $file) {
                echo '  ' . $file . PHP_EOL;
            }
            if (count($result['files']) > 20) {
                echo '  … 另有 ' . (count($result['files']) - 20) . ' 个' . PHP_EOL;
            }
        }

        if (!$apply && $result['eligible'] > 0) {
            echo PHP_EOL . '这是预演，没有删除任何文件；确认后加 --yes 再跑一次。' . PHP_EOL;
        } elseif ($apply) {
            echo '已删除 ' . $result['deleted'] . ' 个文件。' . PHP_EOL;
        }

        return 0;
    }

    private static function usage(): void
    {
        echo '用法：php bin/nomen avatars:prune [--days=30] [--yes]', PHP_EOL;
        echo '  删除没有账号引用、且超过保留天数的头像文件；默认 30 天、默认只预演。', PHP_EOL;
        echo '  --days=0 表示不按时间限制（所有未被引用的都算）。', PHP_EOL;
    }
}
