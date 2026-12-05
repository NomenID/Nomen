<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\NomenCode;

/**
 * 块级：只认 NomenCode 原生 `::` 开头。
 *
 * 表格、定义列表、围栏代码这些兼容写法不在核心；需要的话由插件自己的渲染器处理。
 */
final class Blocks
{
    /** @var array<string, mixed> */
    private array $context;

    /** @var array<string, string> */
    private array $escapes;

    /**
     * @param array<string, mixed> $context
     * @param array<string, string> $escapes
     */
    public function __construct(array $context = [], array $escapes = [])
    {
        $this->context = $context;
        $this->escapes = $escapes;
    }

    public function render(string $text): string
    {
        $text = str_replace(["\r\n", "\r", "\x00"], ["\n", "\n", ''], $text);
        $html = $this->blocks(explode("\n", $text));

        if ($this->escapes !== []) {
            $map = [];
            foreach ($this->escapes as $token => $raw) {
                $map[$token] = htmlspecialchars($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            }
            $html = strtr($html, $map);
        }

        return $html;
    }

    /** @param array<int, string> $lines */
    private function blocks(array $lines): string
    {
        $out = [];
        $i = 0;
        $n = count($lines);

        while ($i < $n) {
            $line = $lines[$i];

            if (trim($line) === '') {
                $i++;
                continue;
            }

            if (preg_match('/^\s*::---+\s*$/', $line)) {
                $out[] = '<hr>';
                $i++;
                continue;
            }

            if (preg_match('/^\s*::>\s?(.*)$/', $line, $m)) {
                $quote = [];
                while ($i < $n && preg_match('/^\s*::>\s?(.*)$/', $lines[$i], $m)) {
                    $quote[] = $m[1];
                    $i++;
                }
                $out[] = '<blockquote>' . $this->blocks($quote) . '</blockquote>';
                continue;
            }

            if (preg_match('/^\s*::([*#]+)\s+(.*)$/', $line)) {
                $out[] = $this->listBlock($lines, $i);
                continue;
            }

            if (preg_match('/^\s*(:{2,6})\s+(.+?)\s*$/', $line, $m)) {
                $level = min(6, strlen($m[1]));
                $out[] = '<h' . $level . '>' . $this->inline($m[2]) . '</h' . $level . '>';
                $i++;
                continue;
            }

            if (preg_match('/^\s*::code(?:\s+([\w#+.-]+))?\s*$/', $line, $m)) {
                $lang = (string)($m[1] ?? '');
                $i++;
                $code = [];
                while ($i < $n && !preg_match('/^\s*::end\s*$/', $lines[$i])) {
                    $code[] = $lines[$i];
                    $i++;
                }
                if ($i < $n) {
                    $i++;
                }
                $out[] = '<pre><code'
                    . ($lang !== '' ? ' class="language-' . htmlspecialchars($lang, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"' : '')
                    . '>' . htmlspecialchars(implode("\n", $code), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                    . '</code></pre>';
                continue;
            }

            $para = [];
            while ($i < $n && trim($lines[$i]) !== '' && !$this->startsBlock($lines, $i)) {
                $para[] = ltrim($lines[$i]);
                $i++;
            }
            if ($para === []) {
                $para[] = trim($line);
                $i++;
            }
            $out[] = '<p>' . $this->inline(implode("\n", $para)) . '</p>';
        }

        return implode("\n", $out);
    }

    private function inline(string $text): string
    {
        return (new Inline($this->context))->render($text);
    }

    /** @param array<int, string> $lines */
    private function startsBlock(array $lines, int $i): bool
    {
        $line = $lines[$i];

        return (bool)(
            preg_match('/^\s*::---+\s*$/', $line)
            || preg_match('/^\s*::>\s?/', $line)
            || preg_match('/^\s*::[*#]+\s+/', $line)
            || preg_match('/^\s*:{2,6}\s+/', $line)
            || preg_match('/^\s*::code(?:\s|$)/', $line)
        );
    }

    /**
     * @param array<int, string> $lines
     * @return string
     */
    private function listBlock(array $lines, int &$i): string
    {
        $items = [];
        $n = count($lines);

        while ($i < $n && preg_match('/^\s*::([*#]+)\s+(.*)$/', $lines[$i], $m)) {
            $marker = $m[1];
            $text = $m[2];
            $i++;

            while ($i < $n
                && trim($lines[$i]) !== ''
                && preg_match('/^\s{2,}\S/', $lines[$i])
                && !preg_match('/^\s*::/', $lines[$i])
            ) {
                $text .= "\n" . trim($lines[$i]);
                $i++;
            }

            $items[] = [
                'depth' => strlen($marker),
                'type'  => $marker[0] === '#' ? 'ol' : 'ul',
                'text'  => $text,
            ];
        }

        $html = '';
        $index = 0;
        while ($index < count($items)) {
            $html .= $this->listTree($items, $index, $items[$index]['depth'], $items[$index]['type']);
        }

        return $html;
    }

    /**
     * @param array<int, array{depth:int,type:string,text:string}> $items
     */
    private function listTree(array $items, int &$index, int $depth, string $type): string
    {
        $tag = $type === 'ol' ? 'ol' : 'ul';
        $html = '<' . $tag . '>';

        while ($index < count($items)) {
            $item = $items[$index];
            if ($item['depth'] !== $depth || $item['type'] !== $type) {
                break;
            }

            $index++;
            $children = '';
            if ($index < count($items) && $items[$index]['depth'] > $depth) {
                $children = $this->listTree(
                    $items,
                    $index,
                    $items[$index]['depth'],
                    $items[$index]['type']
                );
            }
            $html .= '<li>' . $this->inline($item['text']) . $children . '</li>';
        }

        return $html . '</' . $tag . '>';
    }
}
