<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\NomenCode;

use Nomen\Src\Hooks;

/**
 * 模板展开：{{Name|arg}} 取模板正文，{{{name|default}}} 取调用参数。
 * 模板来源由 nomencode.template 钩子提供，核心不读文件、不执行任何东西。
 */
final class Templates
{
    private int $calls = 0;
    private int $bytes = 0;

    public function __construct(private int $maxDepth = 16)
    {
        $this->maxDepth = max(1, min(32, $maxDepth));
    }

    public function expand(string $text, array $context = []): string
    {
        if (strlen($text) > 1048576) {
            throw new \LengthException('NomenCode input exceeds 1 MiB.');
        }

        return $this->walk($text, [], $context, 0);
    }

    private function walk(string $text, array $params, array $context, int $depth): string
    {
        if ($depth >= $this->maxDepth || ++$this->calls > 512) {
            throw new \LengthException('NomenCode template expansion limit reached.');
        }

        $out = '';
        $length = strlen($text);
        for ($i = 0; $i < $length;) {
            if (preg_match('/\G(?:<offnomen\b[^>]*>.*?<\/offnomen>|\{code\}.*?\{\/code\}|^::code[^\n]*\n.*?^::end[^\n]*|^```[^\n]*\n.*?^```[^\n]*|^~~~[^\n]*\n.*?^~~~[^\n]*|\\\\.)/ms', $text, $m, 0, $i)) {
                $out .= $m[0];
                $i += strlen($m[0]);
                continue;
            }
            if (substr($text, $i, 2) !== '{{') {
                $out .= $text[$i++];
                continue;
            }

            $width = substr($text, $i, 3) === '{{{' ? 3 : 2;
            $end = self::end($text, $i, $width);
            if ($end === null) {
                $out .= $text[$i++];
                continue;
            }

            $raw = substr($text, $i, $end + $width - $i);
            $parts = self::split(substr($text, $i + $width, $end - $i - $width));
            $name = trim(array_shift($parts) ?? '');

            if ($width === 3) {
                $value = $params[$name] ?? implode('|', $parts);
                $out .= $this->walk($value, $params, $context, $depth + 1);
            } elseif ($name === '' || str_starts_with($name, '#')) {
                $out .= $raw;
            } else {
                $name = $this->walk($name, $params, $context, $depth + 1);
                $source = Hooks::filter('nomencode.template', null, $name, $context);
                if (!is_string($source)) {
                    $out .= $raw;
                } else {
                    $args = [];
                    $position = 1;
                    foreach ($parts as $part) {
                        $pair = explode('=', $part, 2);
                        $key = count($pair) === 2 ? trim($pair[0]) : (string)$position++;
                        $args[$key] = $this->walk(
                            trim(count($pair) === 2 ? $pair[1] : $part),
                            $params,
                            $context,
                            $depth + 1
                        );
                    }
                    $out .= $this->walk($source, $args, $context, $depth + 1);
                }
            }

            $i = $end + $width;
            if (strlen($out) > 1048576) {
                throw new \LengthException('NomenCode expanded output exceeds 1 MiB.');
            }
        }

        $this->bytes += strlen($out);
        if ($this->bytes > 4194304) {
            throw new \LengthException('NomenCode expansion budget exceeded.');
        }

        return $out;
    }

    private static function end(string $text, int $start, int $width): ?int
    {
        $stack = [$width];
        for ($i = $start + $width, $length = strlen($text); $i < $length;) {
            if ($text[$i] === '\\') {
                $i += 2;
            } elseif (substr($text, $i, 2) === '{{') {
                $next = substr($text, $i, 3) === '{{{' ? 3 : 2;
                $stack[] = $next;
                $i += $next;
            } elseif (substr($text, $i, end($stack)) === str_repeat('}', end($stack))) {
                $close = array_pop($stack);
                if ($stack === []) {
                    return $i;
                }
                $i += $close;
            } else {
                $i++;
            }
        }

        return null;
    }

    /** @return array<int, string> */
    public static function split(string $text): array
    {
        $parts = [];
        $start = 0;
        for ($i = 0, $length = strlen($text); $i < $length; $i++) {
            if ($text[$i] === '\\') {
                $i++;
            } elseif (substr($text, $i, 2) === '{{') {
                $width = substr($text, $i, 3) === '{{{' ? 3 : 2;
                $end = self::end($text, $i, $width);
                if ($end !== null) {
                    $i = $end + $width - 1;
                }
            } elseif ($text[$i] === '|') {
                $parts[] = substr($text, $start, $i - $start);
                $start = $i + 1;
            }
        }
        $parts[] = substr($text, $start);

        return $parts;
    }
}
