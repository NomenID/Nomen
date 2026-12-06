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
 * 块级：只认 NomenCode 原生 `::` 开头。
 *
 * 表格用 `::table` … `::end` 包住 `|` 分隔的行；HTML 用 `::html` … `::end`，
 * 也可以直接写块级标签，两者都只保留白名单里的标签和属性。
 * 围栏代码、定义列表这些兼容写法不在核心。
 */
final class Blocks
{
    /** @var array<string, mixed> */
    private array $context;

    /** @var array<string, string> */
    private array $escapes;

    /** @var array<string, true> */
    private array $anchors = [];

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
        $this->anchors = [];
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

            if (preg_match('/^\s*::table\s*$/', $line)) {
                $out[] = $this->tableBlock($lines, $i);
                continue;
            }

            if (preg_match('/^\s*::html\s*$/', $line)) {
                $out[] = $this->htmlBlock($lines, $i);
                continue;
            }

            if ((bool)(NomenCode::config()['html'] ?? true) && ($block = Html::block($line)) !== null) {
                $out[] = $this->rawHtmlBlock($lines, $i, $block);
                continue;
            }

            if (preg_match('/^\s*(:{2,6})\s+(.+?)\s*$/', $line, $m)) {
                $level = min(6, strlen($m[1]));
                $inline = $this->inline($m[2]);
                $id = $this->anchor(self::headingText($m[2]));
                $out[] = '<h' . $level . ' id="' . $id . '">' . $inline . '</h' . $level . '>';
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
    private function tableBlock(array $lines, int &$i): string
    {
        $i++;
        $rows = [];
        $align = [];

        while ($i < count($lines)) {
            $line = $lines[$i];
            $i++;
            if (preg_match('/^\s*::end\s*$/', $line)) {
                break;
            }

            $trimmed = trim($line);
            if ($trimmed === '' || !str_starts_with($trimmed, '|')) {
                continue;
            }

            $cells = self::tableCells($trimmed);
            if ($cells === []) {
                continue;
            }

            if (self::tableSeparator($cells)) {
                if ($align === []) {
                    $align = self::tableAlign($cells);
                }
                continue;
            }

            $rows[] = $cells;
        }

        if ($rows === []) {
            return '';
        }

        $head = array_shift($rows);
        $width = count($head);
        $html = '<div class="nc-table"><table><thead><tr>';
        foreach ($head as $index => $cell) {
            $html .= '<th' . self::alignStyle($align[$index] ?? '') . '>' . $this->inline($cell) . '</th>';
        }
        $html .= '</tr></thead><tbody>';

        foreach ($rows as $row) {
            $html .= '<tr>';
            for ($index = 0; $index < $width; $index++) {
                $html .= '<td' . self::alignStyle($align[$index] ?? '') . '>'
                    . $this->inline($row[$index] ?? '') . '</td>';
            }
            $html .= '</tr>';
        }

        return $html . '</tbody></table></div>';
    }

    /** @param array<int, string> $lines */
    private function htmlBlock(array $lines, int &$i): string
    {
        $i++;
        $raw = [];

        while ($i < count($lines)) {
            $line = $lines[$i];
            $i++;
            if (preg_match('/^\s*::end\s*$/', $line)) {
                break;
            }
            $raw[] = $line;
        }

        $source = implode("\n", $raw);
        if (!(bool)(NomenCode::config()['html'] ?? true)) {
            return '<pre><code>' . htmlspecialchars($source, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</code></pre>';
        }

        $html = Html::sanitize($source);

        return $html === '' ? '' : '<div class="nc-html">' . $html . '</div>';
    }

    /**
     * @param array<int, string> $lines
     * @param array{tag: string, end: string} $block
     */
    private function rawHtmlBlock(array $lines, int &$i, array $block): string
    {
        $raw = [];
        $n = count($lines);

        if ($block['end'] === 'line') {
            $raw[] = $lines[$i];
            $i++;
        } elseif ($block['end'] === 'pre') {
            while ($i < $n) {
                $raw[] = $lines[$i];
                $done = preg_match('/<\/pre\s*>/i', $lines[$i]) === 1;
                $i++;
                if ($done) {
                    break;
                }
            }
        } elseif ($block['end'] === 'comment') {
            while ($i < $n) {
                $raw[] = $lines[$i];
                $done = str_contains($lines[$i], '-->');
                $i++;
                if ($done) {
                    break;
                }
            }
        } else {
            while ($i < $n && trim($lines[$i]) !== '') {
                $raw[] = $lines[$i];
                $i++;
            }
        }

        $html = Html::sanitize(implode("\n", $raw));

        return $html === '' ? '' : '<div class="nc-html">' . $html . '</div>';
    }

    /** @return array<int, string> */
    private static function tableCells(string $line): array
    {
        $line = trim($line);
        if (str_starts_with($line, '|')) {
            $line = substr($line, 1);
        }
        if (str_ends_with($line, '|')) {
            $line = substr($line, 0, -1);
        }

        $cells = [];
        $current = '';
        $length = strlen($line);

        for ($index = 0; $index < $length; $index++) {
            $char = $line[$index];
            if ($char === '\\' && $index + 1 < $length && $line[$index + 1] === '|') {
                $current .= '|';
                $index++;
                continue;
            }
            if ($char === '{') {
                if (substr($line, $index, 6) === '{code}') {
                    $close = strpos($line, '{/code}', $index + 6);
                    if ($close !== false) {
                        $current .= substr($line, $index, $close + 7 - $index);
                        $index = $close + 6;
                        continue;
                    }
                }
                $close = strpos($line, '}', $index + 1);
                if ($close !== false) {
                    $current .= substr($line, $index, $close + 1 - $index);
                    $index = $close;
                    continue;
                }
            }
            if ($char === '|') {
                $cells[] = trim($current);
                $current = '';
                continue;
            }
            $current .= $char;
        }
        $cells[] = trim($current);

        return $cells;
    }

    /** @param array<int, string> $cells */
    private static function tableSeparator(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (preg_match('/^:?-{3,}:?$/', $cell) !== 1) {
                return false;
            }
        }

        return true;
    }

    /** @param array<int, string> $cells */
    private static function tableAlign(array $cells): array
    {
        $align = [];
        foreach ($cells as $cell) {
            $left = str_starts_with($cell, ':');
            $right = str_ends_with($cell, ':');
            $align[] = $left && $right ? 'center' : ($right ? 'right' : ($left ? 'left' : ''));
        }

        return $align;
    }

    private static function alignStyle(string $align): string
    {
        return in_array($align, ['left', 'center', 'right'], true)
            ? ' style="text-align:' . $align . '"'
            : '';
    }

    /** 标题的纯文本：去掉行内标签和链接目标，给锚点和目录用 */
    public static function headingText(string $text): string
    {
        $text = strip_tags($text);
        $text = preg_replace('/\{code\}(.*?)\{\/code\}/su', '$1', $text) ?? $text;
        $text = preg_replace('/\{(?:link|url|img):([^|{}]+)\|([^{}]*)\}/u', '$2', $text) ?? $text;
        $text = preg_replace('/\{(?:link|url|img):([^{}]+)\}/u', '$1', $text) ?? $text;
        $text = preg_replace('/\{\/[a-z][^{}]*\}/ui', '', $text) ?? $text;
        $text = preg_replace('/\{[a-z][^{}]*\}/ui', '', $text) ?? $text;
        $text = str_replace(['{', '}'], '', $text);

        return trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public static function slug(string $text): string
    {
        $id = mb_strtolower($text, 'UTF-8');
        $id = preg_replace('/[^\p{L}\p{N}\s_-]+/u', '', $id) ?? $id;
        $id = preg_replace('/[\s_-]+/u', '-', $id) ?? $id;
        $id = trim($id, '-');

        return $id === '' ? 'section' : $id;
    }

    private function anchor(string $text): string
    {
        $base = self::slug($text);
        $id = $base;
        $index = 0;
        while (isset($this->anchors[$id])) {
            $index++;
            $id = $base . '-' . $index;
        }
        $this->anchors[$id] = true;

        return $id;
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
            || preg_match('/^\s*::table\s*$/', $line)
            || preg_match('/^\s*::html\s*$/', $line)
            || ((bool)(NomenCode::config()['html'] ?? true) && Html::block($line) !== null)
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
