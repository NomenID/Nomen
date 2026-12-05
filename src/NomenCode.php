<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

/**
 * NomenCode：内容里的控制行。
 *
 * 一行一条，`@name|key=value|...`；插件登记过的名字才会被当成指令，其余 @ 开头的
 * 文本原样保留。<offnomen>...</offnomen> 里的内容不解析，标签本身从输出里去掉。
 * 解析结果按正文哈希缓存，缓存存的是「去掉控制行之后的文本 + 指令列表」。
 */
class NomenCode
{
    private const VERSION = 1;

    private const DEFAULT_TTL = 3600;

    /** @var array<string, array{bare: bool, strip: bool}> */
    private static array $registered = [];

    /** @var array<string, array{bare: bool, strip: bool}>|null */
    private static ?array $resolved = null;

    /**
     * @param array{bare?: bool, strip?: bool} $options bare 允许不带 @；strip 默认把控制行从正文移除
     */
    public static function register(string $name, array $options = []): void
    {
        $name = strtolower(trim($name));
        if (!preg_match('/^[a-z][a-z0-9_-]*$/', $name)) {
            error_log('[nomencode] 指令名不合法：' . $name);
            return;
        }

        self::$registered[$name] = [
            'bare'  => !empty($options['bare']),
            'strip' => ($options['strip'] ?? true) !== false,
        ];
        self::$resolved = null;
    }

    /** @return array<string, array{bare: bool, strip: bool}> */
    public static function directives(): array
    {
        if (self::$resolved !== null) {
            return self::$resolved;
        }

        $map = self::$registered;
        $extra = Hooks::filter('nomencode.directives', []);

        foreach ((array)$extra as $key => $value) {
            if (is_int($key) && is_string($value)) {
                $name = $value;
                $options = [];
            } elseif (is_string($key) && is_array($value)) {
                $name = $key;
                $options = $value;
            } else {
                continue;
            }

            $name = strtolower(trim($name));
            if ($name === '' || !preg_match('/^[a-z][a-z0-9_-]*$/', $name)) {
                continue;
            }

            $map[$name] = [
                'bare'  => !empty($options['bare']),
                'strip' => ($options['strip'] ?? true) !== false,
            ];
        }

        ksort($map);

        return self::$resolved = $map;
    }

    /**
     * 解析一条正文，结果会被缓存（默认一小时）；插件可以用
     * nomencode.cache.ttl / nomencode.cache.key / nomencode.parse 接管。
     *
     * @param array<string, mixed> $context
     * @return array{text: string, directives: array<int, array{name: string, args: array<string, string>, positional: array<int, string>, raw: string, line: int}>}
     */
    public static function parse(string $text, array $context = []): array
    {
        $ttl = (int)Hooks::filter('nomencode.cache.ttl', self::DEFAULT_TTL, $context);
        $key = 'nomencode:v' . self::VERSION . ':' . self::signature() . ':' . sha1($text);
        $key = (string)Hooks::filter('nomencode.cache.key', $key, $text, $context);

        $parsed = $ttl > 0 ? Cache::get($key) : null;
        if (!is_array($parsed) || !isset($parsed['text'], $parsed['directives'])) {
            $parsed = self::parseNow($text);
            if ($ttl > 0) {
                Cache::put($key, $parsed, $ttl);
            }
        }

        $filtered = Hooks::filter('nomencode.parse', $parsed, $context);

        return is_array($filtered) ? $filtered : $parsed;
    }

    /**
     * @param array{text?: string, directives?: array} $parsed
     * @return array{name: string, args: array<string, string>, positional: array<int, string>, raw: string, line: int}|null
     */
    public static function first(array $parsed, string $name): ?array
    {
        foreach ((array)($parsed['directives'] ?? []) as $directive) {
            if (is_array($directive) && (string)($directive['name'] ?? '') === $name) {
                return $directive;
            }
        }

        return null;
    }

    /** @return array{text: string, directives: array<int, array{name: string, args: array<string, string>, positional: array<int, string>, raw: string, line: int}>} */
    private static function parseNow(string $text): array
    {
        $escaped = [];
        $text = (string)preg_replace_callback(
            '/<offnomen\b[^>]*>(.*?)<\/offnomen>/is',
            static function (array $m) use (&$escaped): string {
                $token = "\x02NOMENCODE" . count($escaped) . "\x03";
                $escaped[$token] = $m[1];

                return $token;
            },
            $text
        ) ?? $text;

        $directives = [];
        $out = [];
        $defs = self::directives();
        $inFence = false;

        foreach (preg_split('/\R/u', $text) ?: [] as $index => $line) {
            $trimmed = trim($line);

            if (preg_match('/^(```|~~~)/', $trimmed)) {
                $inFence = !$inFence;
                $out[] = $line;
                continue;
            }

            if ($inFence) {
                $out[] = $line;
                continue;
            }

            $name = null;
            $rawArgs = '';

            // 缩进四格是代码块，不把里面的 @ 当指令
            if (!preg_match('/^( {4}|\t)/', $line)) {
                if (preg_match('/^@([a-z][a-z0-9_.-]*)(.*)$/i', $trimmed, $m)) {
                    $name = strtolower($m[1]);
                    $rawArgs = $m[2];
                } else {
                    foreach ($defs as $defName => $options) {
                        if (empty($options['bare'])) {
                            continue;
                        }
                        if (preg_match('/^' . preg_quote($defName, '/') . '(\||$)/i', $trimmed)) {
                            $name = $defName;
                            $rawArgs = substr($trimmed, strlen($defName));
                            break;
                        }
                    }
                }
            }

            if ($name !== null && isset($defs[$name]) && ($rawArgs === '' || str_starts_with($rawArgs, '|'))) {
                $args = self::args($rawArgs);
                $directives[] = [
                    'name'       => $name,
                    'args'       => $args['named'],
                    'positional' => $args['positional'],
                    'raw'        => $trimmed,
                    'line'       => $index + 1,
                ];

                if ($defs[$name]['strip']) {
                    continue;
                }
            }

            $out[] = $line;
        }

        $text = implode("\n", $out);
        if ($escaped !== []) {
            $text = strtr($text, $escaped);
        }

        return ['text' => $text, 'directives' => $directives];
    }

    /**
     * @return array{named: array<string, string>, positional: array<int, string>}
     */
    private static function args(string $raw): array
    {
        $named = [];
        $positional = [];

        foreach (explode('|', ltrim($raw, '|')) as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

            if (preg_match('/^([a-z][a-z0-9_-]*)\s*=\s*(.*)$/i', $part, $m)) {
                $value = trim($m[2]);
                if (strlen($value) >= 2) {
                    $first = $value[0];
                    $last = $value[strlen($value) - 1];
                    if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                        $value = substr($value, 1, -1);
                    }
                }
                $named[strtolower($m[1])] = $value;
                continue;
            }

            $positional[] = $part;
        }

        return ['named' => $named, 'positional' => $positional];
    }

    private static function signature(): string
    {
        $defs = self::directives();
        if ($defs === []) {
            return 'none';
        }

        return substr(sha1((string)json_encode($defs)), 0, 12);
    }
}
