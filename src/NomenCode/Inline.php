<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\NomenCode;

use Nomen\Src\NomenCode;

/**
 * 行内：原生 {tag} / {function:...} 优先，'''...'''、**...**、[[...]] 等
 * 只作兼容写法；两边都能解释时原生赢。
 */
final class Inline
{
    /** @var array<string, mixed> */
    private array $context;

    private int $depth;

    /** @var array<string, string> */
    private array $tokens = [];

    private int $seq = 0;

    /** @param array<string, mixed> $context */
    public function __construct(array $context = [], int $depth = 0)
    {
        $this->context = $context;
        $this->depth = $depth;
    }

    public function render(string $text): string
    {
        if ($this->depth > 4) {
            return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        $text = str_replace(["\r\n", "\r", "\x00"], ["\n", "\n", ''], $text);
        $text = $this->protectOffnomen($text);
        $text = $this->protectCode($text);
        $text = $this->protectBackslash($text);
        $text = (string)preg_replace('/<!--.*?-->/s', '', $text);
        $text = $this->protectNative($text);
        $text = $this->protectWikiEmphasis($text);
        $text = $this->protectTags($text);
        $text = $this->protectLinks($text);
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $text = $this->emphasis($text);
        $text = $this->breaks($text);

        return strtr($text, $this->tokens);
    }

    private function protectOffnomen(string $text): string
    {
        return (string)preg_replace_callback(
            '/<offnomen\b[^>]*>(.*?)<\/offnomen>/is',
            fn(array $m): string => $this->token(htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')),
            $text
        );
    }

    private function protectCode(string $text): string
    {
        $text = (string)preg_replace_callback(
            '/`([^`\n]+)`/',
            fn(array $m): string => $this->token('<code>' . htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code>'),
            $text
        );

        return (string)preg_replace_callback(
            '/<code\b[^>]*>(.*?)<\/code>/is',
            fn(array $m): string => $this->token('<code>' . htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code>'),
            $text
        );
    }

    private function protectBackslash(string $text): string
    {
        return (string)preg_replace_callback(
            '/\\\\([\\\\`*_{}\[\]()#+\-.!~|])(?!\n)/',
            fn(array $m): string => $this->token(htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')),
            $text
        );
    }

    private function protectNative(string $text): string
    {
        $out = '';
        $length = strlen($text);
        $i = 0;

        while ($i < $length) {
            if ($text[$i] !== '{') {
                $out .= $text[$i];
                $i++;
                continue;
            }

            // 标签 / 函数名都以字母开头；JSON、数组这类 { 直接跳过，别白扫一遍
            if ($i + 1 >= $length || !ctype_alpha($text[$i + 1])) {
                $out .= '{';
                $i++;
                continue;
            }

            $parsed = $this->parseBrace($text, $i);
            if ($parsed === null) {
                $out .= '{';
                $i++;
                continue;
            }

            $out .= $this->token($parsed['html']);
            $i = $parsed['next'];
        }

        return $out;
    }

    /** @return array{html:string,next:int}|null */
    private function parseBrace(string $text, int $start): ?array
    {
        $closing = $this->closingBrace($text, $start);
        if ($closing === null) {
            return null;
        }

        $body = substr($text, $start + 1, $closing - $start - 1);
        if ($body === '') {
            return null;
        }

        if (preg_match('/^([a-z][a-z0-9-]*)\s*:\s*(.*)$/is', $body, $m)) {
            $name = strtolower($m[1]);
            $html = $this->nativeFunction($name, $this->args($m[2]));
            if ($html === null) {
                return null;
            }

            return ['html' => $html, 'next' => $closing + 1];
        }

        if (!preg_match('/^([a-z][a-z0-9-]*)$/i', $body, $m)) {
            return null;
        }

        $name = strtolower($m[1]);
        if (!$this->isNativeTag($name)) {
            return null;
        }

        $open = '{' . $name . '}';
        $close = '{/' . $name . '}';
        $end = $this->closingTag($text, $start, $name);
        if ($end === null) {
            return null;
        }

        $inner = substr($text, $start + strlen($open), $end - $start - strlen($open));
        $html = $this->nativeTag($name, $inner);
        if ($html === null) {
            return null;
        }

        return ['html' => $html, 'next' => $end + strlen($close)];
    }

    private function closingBrace(string $text, int $start): ?int
    {
        $depth = 1;
        $length = strlen($text);

        for ($i = $start + 1; $i < $length; $i++) {
            if ($text[$i] === '{') {
                $depth++;
                continue;
            }
            if ($text[$i] === '}') {
                $depth--;
                if ($depth === 0) {
                    return $i;
                }
            }
        }

        return null;
    }

    private function closingTag(string $text, int $start, string $name): ?int
    {
        $open = '{' . $name . '}';
        $close = '{/' . $name . '}';
        $depth = 1;
        $pos = $start + strlen($open);
        $length = strlen($text);

        while ($pos < $length) {
            $next = strpos($text, '{', $pos);
            if ($next === false) {
                return null;
            }

            if (substr($text, $next, strlen($open)) === $open) {
                $depth++;
                $pos = $next + strlen($open);
                continue;
            }
            if (substr($text, $next, strlen($close)) === $close) {
                $depth--;
                if ($depth === 0) {
                    return $next;
                }
                $pos = $next + strlen($close);
                continue;
            }

            $pos = $next + 1;
        }

        return null;
    }

    private function nativeTag(string $name, string $inner): ?string
    {
        $map = [
            'b'      => 'strong',
            'strong' => 'strong',
            'i'      => 'em',
            'em'     => 'em',
            'u'      => 'u',
            's'      => 'del',
            'del'    => 'del',
            'sub'    => 'sub',
            'sup'    => 'sup',
            'mark'   => 'mark',
            'small'  => 'small',
        ];

        if (isset($map[$name])) {
            $tag = $map[$name];

            return '<' . $tag . '>' . $this->inner($inner) . '</' . $tag . '>';
        }

        if ($name === 'code') {
            return '<code>' . htmlspecialchars($inner, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code>';
        }

        $handler = NomenCode::tag($name);
        if ($handler === null) {
            return null;
        }

        try {
            return $this->extensionResult($handler($inner, $this->context));
        } catch (\Throwable $e) {
            error_log('[nomencode] 标签 ' . $name . ' 渲染失败：' . $e->getMessage());
            return null;
        }
    }

    /** @param array<int, string> $args */
    private function nativeFunction(string $name, array $args): ?string
    {
        if ($name === 'link') {
            $target = trim($args[0] ?? '');
            if ($target === '') {
                return null;
            }
            $label = trim($args[1] ?? '') !== '' ? $this->inner($args[1]) : htmlspecialchars($target, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $url = NomenCode::resolveLink($target, $this->context);

            if ($url === null) {
                return '<span class="nc-redlink">' . $label . '</span>';
            }

            return '<a href="' . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                . '" class="nc-internal">' . $label . '</a>';
        }

        if ($name === 'url') {
            $raw = trim($args[0] ?? '');
            $url = $this->url($raw);
            if ($url === null) {
                return null;
            }
            $label = trim($args[1] ?? '') !== '' ? $this->inner($args[1]) : htmlspecialchars($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            return '<a href="' . $url . '" rel="noopener">' . $label . '</a>';
        }

        if ($name === 'img') {
            $url = $this->url(trim($args[0] ?? ''));
            if ($url === null) {
                return null;
            }
            $alt = htmlspecialchars($args[1] ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

            return '<img src="' . $url . '" alt="' . $alt . '">';
        }

        $handler = NomenCode::function($name);
        if ($handler === null) {
            return null;
        }

        try {
            return $this->extensionResult($handler($args, $this->context));
        } catch (\Throwable $e) {
            error_log('[nomencode] 函数 ' . $name . ' 渲染失败：' . $e->getMessage());
            return null;
        }
    }

    private function isNativeTag(string $name): bool
    {
        return in_array($name, [
            'b', 'strong', 'i', 'em', 'u', 's', 'del', 'code', 'sub', 'sup', 'mark', 'small',
        ], true) || NomenCode::tag($name) !== null;
    }

    private function inner(string $text): string
    {
        return (new self($this->context, $this->depth + 1))->render($text);
    }

    private function extensionResult(mixed $result): ?string
    {
        if (is_array($result) && isset($result['html']) && is_string($result['html'])) {
            return $result['html'];
        }

        if (is_string($result)) {
            return htmlspecialchars($result, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }

        return null;
    }

    /** @return array<int, string> */
    private function args(string $raw): array
    {
        return array_map(static fn(string $value): string => trim($value), explode('|', $raw));
    }

    private function protectTags(string $text): string
    {
        $text = (string)preg_replace_callback(
            '/<([a-z][a-z0-9-]*)((?:\s+[^>]*)?)>(.*?)<\/\1>/is',
            function (array $m): string {
                $handler = NomenCode::tag(strtolower($m[1]));
                if ($handler === null) {
                    return $m[0];
                }

                try {
                    $html = $this->extensionResult($handler($m[3], $this->context));
                } catch (\Throwable $e) {
                    error_log('[nomencode] 标签 ' . $m[1] . ' 渲染失败：' . $e->getMessage());
                    return $m[0];
                }

                return $html !== null ? $this->token($html) : $m[0];
            },
            $text
        );

        return (string)preg_replace_callback(
            '/<\s*(\/?)\s*(b|strong|i|em|s|del|code|br|sub|sup|kbd|mark|small)\s*\/?>/i',
            function (array $m): string {
                $tag = strtolower($m[2]);
                if ($tag === 'br') {
                    return $this->token('<br>');
                }

                return $this->token($m[1] === '/' ? '</' . $tag . '>' : '<' . $tag . '>');
            },
            $text
        );
    }

    private function protectLinks(string $text): string
    {
        $text = (string)preg_replace_callback(
            '/!\[([^\]]*)\]\(([^)\s]+)(?:\s+["\']([^"\']*)["\'])?\)/u',
            function (array $m): string {
                $url = $this->url($m[2]);
                if ($url === null) {
                    return $m[0];
                }
                $title = isset($m[3]) && $m[3] !== ''
                    ? ' title="' . htmlspecialchars($m[3], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
                    : '';

                return $this->token(
                    '<img src="' . $url . '" alt="'
                    . htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"' . $title . '>'
                );
            },
            $text
        );

        $text = (string)preg_replace_callback(
            '/\[([^\]]+)\]\(([^)\s]+)(?:\s+["\']([^"\']*)["\'])?\)/u',
            function (array $m): string {
                $url = $this->url($m[2]);
                if ($url === null) {
                    return $m[0];
                }
                $label = $this->inner($m[1]);
                $title = isset($m[3]) && $m[3] !== ''
                    ? ' title="' . htmlspecialchars($m[3], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"'
                    : '';

                return $this->token('<a href="' . $url . '"' . $title . ' rel="noopener">' . $label . '</a>');
            },
            $text
        );

        $text = (string)preg_replace_callback(
            '/\[(https?:\/\/[^\s\]]+)(?:\s+([^\]]+))?\]/iu',
            function (array $m): string {
                $url = $this->url($m[1]);
                if ($url === null) {
                    return $m[0];
                }
                $label = isset($m[2]) && trim($m[2]) !== ''
                    ? $this->inner($m[2])
                    : htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

                return $this->token('<a href="' . $url . '" rel="noopener">' . $label . '</a>');
            },
            $text
        );

        $text = (string)preg_replace_callback(
            '/\[\[([^\]|]+)(?:\|([^\]]+))?\]\]/u',
            function (array $m): string {
                $target = trim($m[1]);
                if ($target === '') {
                    return $m[0];
                }
                $label = isset($m[2]) && trim($m[2]) !== ''
                    ? $this->inner($m[2])
                    : htmlspecialchars($target, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                $url = NomenCode::resolveLink($target, $this->context);

                if ($url === null) {
                    return $this->token('<span class="nc-redlink">' . $label . '</span>');
                }

                return $this->token(
                    '<a href="' . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                    . '" class="nc-internal">' . $label . '</a>'
                );
            },
            $text
        );

        return (string)preg_replace_callback(
            '~(?<![\w"/])(https?://[A-Za-z0-9\-._\~:/?#\[\]@!$&\'()*+,;=%]+)~u',
            function (array $m): string {
                $url = rtrim($m[1], '.,!?)。，；：！？');
                $tail = substr($m[1], strlen($url));
                $escaped = $this->url($url);
                if ($escaped === null) {
                    return $m[0];
                }

                return $this->token(
                    '<a href="' . $escaped . '" rel="noopener">'
                    . htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</a>'
                ) . $tail;
            },
            $text
        );
    }

    private function protectWikiEmphasis(string $text): string
    {
        $rules = [
            ["/'''''(?=\\S)(.+?)(?<=\\S)'''''/s", '<strong><em>', '</em></strong>'],
            ["/'''(?=\\S)(.+?)(?<=\\S)'''/s", '<strong>', '</strong>'],
            ["/''(?=\\S)(.+?)(?<=\\S)''/s", '<em>', '</em>'],
        ];

        foreach ($rules as [$pattern, $open, $close]) {
            $text = (string)preg_replace_callback(
                $pattern,
                fn(array $m): string => $this->token($open . $this->inner($m[1]) . $close),
                $text
            );
        }

        return $text;
    }

    private function emphasis(string $text): string
    {
        $text = (string)preg_replace('/\*\*\*(?=\S)(.+?)(?<=\S)\*\*\*/s', '<strong><em>$1</em></strong>', $text);
        $text = (string)preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/s', '<strong>$1</strong>', $text);
        $text = (string)preg_replace('/__(?=\S)(.+?)(?<=\S)__/s', '<strong>$1</strong>', $text);
        $text = (string)preg_replace('/(?<![\w*])\*(?=\S)(.+?)(?<=\S)\*(?![\w*])/s', '<em>$1</em>', $text);
        $text = (string)preg_replace('/(?<![\w_])_(?=\S)(.+?)(?<=\S)_(?![\w_])/s', '<em>$1</em>', $text);

        return (string)preg_replace('/~~(?=\S)(.+?)(?<=\S)~~/s', '<del>$1</del>', $text);
    }

    private function breaks(string $text): string
    {
        $text = (string)preg_replace('/ {2,}\n/', "<br>\n", $text);
        $text = (string)preg_replace('/\\\\\n/', "<br>\n", $text);

        return str_replace("\n", ' ', $text);
    }

    private function url(string $url): ?string
    {
        $url = trim(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($url === '' || str_starts_with($url, '//')) {
            return null;
        }

        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $url)) {
            if (!preg_match('/^(https?|mailto):/i', $url)) {
                return null;
            }
        } elseif (!str_starts_with($url, '/') && !str_starts_with($url, '#') && !str_starts_with($url, '?')) {
            return null;
        }

        return htmlspecialchars($url, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function token(string $html): string
    {
        $key = "\x01NCI" . $this->seq++ . "\x01";
        $this->tokens[$key] = $html;

        return $key;
    }
}
