<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\Cli;

/**
 * CLI 的输入 / 输出小工具：隐藏密码、读一行、给输出上色。
 * 存疑时宁可不彩色，也别往日志或管道里灌 ANSI 转义。
 */
final class Terminal
{
    public static function hidden(string $label): string
    {
        fwrite(STDOUT, $label . ': ');

        $canHide = PHP_OS_FAMILY !== 'Windows' && function_exists('shell_exec');
        $restore = $canHide ? @shell_exec('stty -g 2>/dev/null') : null;
        if ($restore) {
            @shell_exec('stty -echo 2>/dev/null');
        }

        $value = fgets(STDIN);
        if ($value === false) {
            $value = '';
        }

        if ($restore) {
            @shell_exec('stty ' . escapeshellarg(trim($restore)) . ' 2>/dev/null');
            fwrite(STDOUT, PHP_EOL);
        }

        return trim($value, " \t\r\n");
    }

    public static function readline(string $prompt = ''): ?string
    {
        if (function_exists('readline')) {
            $line = readline($prompt);
            return $line === false ? null : $line;
        }

        fwrite(STDOUT, $prompt);
        $line = fgets(STDIN);

        return $line === false ? null : rtrim($line, "\r\n");
    }

    public static function color(string $text, string $class): string
    {
        if (!self::wantsColor()) {
            return $text;
        }

        $code = match ($class) {
            'err'  => "\033[31m",
            'ok'   => "\033[32m",
            'warn' => "\033[33m",
            'dim'  => "\033[2m",
            default => '',
        };

        return $code === '' ? $text : $code . $text . "\033[0m";
    }

    public static function clear(): void
    {
        if (self::wantsColor()) {
            fwrite(STDOUT, "\033[2J\033[H");
        }
    }

    private static function wantsColor(): bool
    {
        if (getenv('NO_COLOR') !== false) {
            return false;
        }

        return function_exists('stream_isatty') ? @stream_isatty(STDOUT) : true;
    }
}
