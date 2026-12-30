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
 * 行内：NomenCode 原生 {tag} / {function:...}，外加经过白名单过滤的 HTML 标签。
 *
 * Markdown、wikitext 不在这里处理；需要兼容层的是插件自己的事。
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
        $text = $this->protectBackslash($text);
        $text = $this->protectNative($text);
        $stack = [];
        if ((bool)(NomenCode::config()['html'] ?? true)) {
            $text = $this->protectHtml($text, $stack);
        }
        $text = htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $text = str_replace("\n", ' ', $text);

        foreach (array_reverse($stack) as $tag) {
            $text .= '</' . $tag . '>';
        }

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

    private function protectBackslash(string $text): string
    {
        return (string)preg_replace_callback(
            '/\\\\([\\\\`*_{}\[\]()#+\-.!~|<>])(?!\n)/',
            fn(array $m): string => $this->token(htmlspecialchars($m[1], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')),
            $text
        );
    }

    /** @param array<int, string> $stack 当前还没闭合的行内标签 */
    private function protectHtml(string $text, array &$stack): string
    {
        $pattern = '/<!-->|<!--->|<!--.*?-->|<\?.*?\?>|<!\[CDATA\[.*?\]\]>'
            . '|<![A-Za-z][^>]*>|<\/[A-Za-z][A-Za-z0-9-]*\s*>'
            . '|<[A-Za-z][A-Za-z0-9-]*(?:\s+[A-Za-z_:][A-Za-z0-9_.:-]*'
            . '(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+))?)*\s*\/?>/s';

        return (string)preg_replace_callback(
            $pattern,
            function (array $m) use (&$stack): string {
                $raw = $m[0];

                // 注释、声明、处理指令和 CDATA 直接丢掉
                if ($raw[1] === '!' || $raw[1] === '?') {
                    return '';
                }

                $info = Html::tag($raw);
                if ($info === null) {
                    return $this->token(htmlspecialchars($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
                }

                if ($info['kind'] === 'close') {
                    if (end($stack) !== $info['name']) {
                        return $this->token(htmlspecialchars($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
                    }
                    array_pop($stack);
                } elseif ($info['kind'] === 'open') {
                    $stack[] = $info['name'];
                }

                return $this->token($info['html']);
            },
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

            // 标签 / 函数名以字母开头；JSON、数组这类 { 直接跳过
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

        if ($body === 'br') {
            return ['html' => '<br>', 'next' => $closing + 1];
        }

        if (preg_match('/^([a-z][a-z0-9-]*)\s*:\s*(.*)$/is', $body, $m)) {
            $name = strtolower($m[1]);
            if (!$this->hasFunction($name)) {
                error_log('[nomencode] 未知函数：' . $name);
                return null;
            }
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
            if (NomenCode::function($name) === null) {
                error_log('[nomencode] 未知标签：' . $name);
                return null;
            }
            $html = $this->nativeFunction($name, []);

            return $html === null ? null : ['html' => $html, 'next' => $closing + 1];
        }

        $open = '{' . $name . '}';
        $close = '{/' . $name . '}';
        $end = $this->closingTag($text, $start, $name);
        if ($end === null) {
            // 没有闭合标签时，允许同名函数按零参数调用
            if (NomenCode::function($name) === null) {
                error_log('[nomencode] 未闭合标签：' . $name);
                return null;
            }
            $html = $this->nativeFunction($name, []);

            return $html === null ? null : ['html' => $html, 'next' => $closing + 1];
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
                return '<a href="' . htmlspecialchars($this->redLinkHref($target), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                    . '" class="nc-redlink">' . $label . '</a>';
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

    /** 红链保留目标作为 href（照 MediaWiki），加标记便于识别；协议相对目标只给标记。 */
    private function redLinkHref(string $target): string
    {
        if ($target === '' || str_starts_with($target, '/') || str_starts_with($target, '\\')) {
            return '?nc-redlink=1';
        }
        $hash = strpos($target, '#');
        if ($hash !== false) {
            return substr($target, 0, $hash) . '?nc-redlink=1' . substr($target, $hash);
        }

        return $target . (str_contains($target, '?') ? '&' : '?') . 'nc-redlink=1';
    }

    private function hasFunction(string $name): bool
    {
        return in_array($name, ['link', 'url', 'img'], true) || NomenCode::function($name) !== null;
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

    private function url(string $url): ?string
    {
        $url = html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $url = trim((string)preg_replace('/[\x00-\x1F\x7F]/', '', $url));
        if ($url === '' || preg_match('#^[\\\\/]{2}#', $url) === 1) {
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
