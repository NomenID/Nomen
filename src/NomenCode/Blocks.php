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
 * 块级：原生 `::` 开头；围栏代码、`{| ... |}`、管道表格和 `;` / `:` 定义列表
 * 是兼容写法，只在不会和原生语法打架的位置生效。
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
        $text = (string)preg_replace('/<!--.*?-->/s', '', $text);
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

            if (preg_match('/^\s{0,3}(`{3,}|~{3,})\s*([\w#+.-]*)\s*$/', $line, $m)) {
                $fence = $m[1][0];
                $length = strlen($m[1]);
                $lang = $m[2];
                $i++;
                $code = [];
                while ($i < $n) {
                    if (preg_match('/^\s{0,3}(' . preg_quote($fence, '/') . '{' . $length . ',})\s*$/', $lines[$i])) {
                        $i++;
                        break;
                    }
                    $code[] = $lines[$i];
                    $i++;
                }
                $out[] = '<pre><code'
                    . ($lang !== '' ? ' class="language-' . htmlspecialchars($lang, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"' : '')
                    . '>' . htmlspecialchars(implode("\n", $code), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
                    . '</code></pre>';
                continue;
            }

            if (preg_match('/^\s*\{\|/', $line)) {
                $out[] = $this->wikiTable($lines, $i);
                continue;
            }

            if ($this->isPipeTableStart($lines, $i)) {
                $out[] = $this->pipeTable($lines, $i);
                continue;
            }

            if (preg_match('/^\s*[;:]\s+/', $line)) {
                $out[] = $this->definitionList($lines, $i);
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
            || preg_match('/^\s{0,3}(```|~~~)/', $line)
            || preg_match('/^\s*\{\|/', $line)
            || $this->isPipeTableStart($lines, $i)
            || preg_match('/^\s*[;:]\s+/', $line)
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

    /**
     * @param array<int, string> $lines
     * @return string
     */
    private function definitionList(array $lines, int &$i): string
    {
        $items = [];
        $n = count($lines);

        while ($i < $n && preg_match('/^\s*([;:])\s+(.*)$/', $lines[$i], $m)) {
            $kind = $m[1];
            $text = $m[2];
            $i++;

            if ($kind === ';' && preg_match('/^(.*?)\s+:\s+(.*)$/', $text, $pair)) {
                $items[] = ['dt' => $pair[1], 'dd' => $pair[2]];
                continue;
            }

            $items[] = $kind === ';'
                ? ['dt' => $text, 'dd' => null]
                : ['dt' => null, 'dd' => $text];
        }

        $html = '<dl>';
        foreach ($items as $item) {
            if ($item['dt'] !== null) {
                $html .= '<dt>' . $this->inline($item['dt']) . '</dt>';
            }
            if ($item['dd'] !== null) {
                $html .= '<dd>' . $this->inline($item['dd']) . '</dd>';
            }
        }

        return $html . '</dl>';
    }

    /**
     * @param array<int, string> $lines
     * @return string
     */
    private function wikiTable(array $lines, int &$i): string
    {
        $rows = [];
        $caption = '';
        $n = count($lines);
        $i++;

        while ($i < $n && !preg_match('/^\s*\|\}/', $lines[$i])) {
            $line = trim($lines[$i]);

            if ($line === '') {
                $i++;
                continue;
            }
            if (preg_match('/^\|\+(.*)$/', $line, $m)) {
                $caption = trim($m[1]);
                $i++;
                continue;
            }
            if (preg_match('/^\|-/', $line)) {
                $rows[] = ['header' => false, 'cells' => []];
                $i++;
                continue;
            }
            if (preg_match('/^!(.*)$/', $line, $m)) {
                if ($rows === []) {
                    $rows[] = ['header' => true, 'cells' => []];
                }
                $rows[count($rows) - 1]['header'] = true;
                foreach (preg_split('/!!/', $m[1]) ?: [] as $cell) {
                    $rows[count($rows) - 1]['cells'][] = $this->wikiCell($cell);
                }
                $i++;
                continue;
            }
            if (preg_match('/^\|(.*)$/', $line, $m)) {
                if ($rows === []) {
                    $rows[] = ['header' => false, 'cells' => []];
                }
                foreach (preg_split('/\|\|/', $m[1]) ?: [] as $cell) {
                    $rows[count($rows) - 1]['cells'][] = $this->wikiCell($cell);
                }
                $i++;
                continue;
            }

            $i++;
        }

        if ($i < $n) {
            $i++;
        }

        $thead = [];
        $tbody = [];
        foreach ($rows as $row) {
            $cells = '';
            foreach ($row['cells'] as $cell) {
                $cells .= $row['header'] ? '<th>' . $cell . '</th>' : '<td>' . $cell . '</td>';
            }
            $tr = '<tr>' . $cells . '</tr>';
            if ($row['header'] && $tbody === []) {
                $thead[] = $tr;
            } else {
                $tbody[] = $tr;
            }
        }

        $html = '<div class="nc-table"><table>';
        if ($caption !== '') {
            $html .= '<caption>' . $this->inline($caption) . '</caption>';
        }
        if ($thead !== []) {
            $html .= '<thead>' . implode('', $thead) . '</thead>';
        }
        $html .= '<tbody>' . implode('', $tbody) . '</tbody></table></div>';

        return $html;
    }

    private function wikiCell(string $cell): string
    {
        $cell = trim($cell);

        if (preg_match('/^[a-z][a-z0-9_-]*\s*=/i', $cell) && preg_match('/^[^|]*\|(.*)$/', $cell, $m)) {
            $cell = trim($m[1]);
        }

        return $this->inline($cell);
    }

    /** @param array<int, string> $lines */
    private function isPipeTableStart(array $lines, int $i): bool
    {
        if (!isset($lines[$i + 1])) {
            return false;
        }
        if (!str_contains($lines[$i], '|') || !str_contains($lines[$i + 1], '|')) {
            return false;
        }

        $head = $this->pipeCells($lines[$i]);
        $separator = $this->pipeCells($lines[$i + 1]);
        if ($head === [] || count($head) !== count($separator)) {
            return false;
        }

        foreach ($separator as $cell) {
            if (!preg_match('/^:?-{3,}:?$/', trim($cell))) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<int, string> $lines
     * @return string
     */
    private function pipeTable(array $lines, int &$i): string
    {
        $head = $this->pipeCells($lines[$i]);
        $i += 2;
        $rows = [];
        $n = count($lines);

        while ($i < $n && trim($lines[$i]) !== '' && str_contains($lines[$i], '|')) {
            $rows[] = $this->pipeCells($lines[$i]);
            $i++;
        }

        $html = '<div class="nc-table"><table><thead><tr>';
        foreach ($head as $cell) {
            $html .= '<th>' . $this->inline($cell) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $html .= '<tr>';
            foreach ($head as $index => $_) {
                $html .= '<td>' . $this->inline($row[$index] ?? '') . '</td>';
            }
            $html .= '</tr>';
        }

        return $html . '</tbody></table></div>';
    }

    /** @return array<int, string> */
    private function pipeCells(string $line): array
    {
        $line = trim($line);
        $line = (string)preg_replace('/^\|/', '', $line);
        $line = (string)preg_replace('/\|$/', '', $line);

        $cells = [];
        $current = '';
        $escaped = false;
        $length = strlen($line);

        for ($i = 0; $i < $length; $i++) {
            $char = $line[$i];

            if ($char === '|' && !$escaped) {
                $cells[] = trim($current);
                $current = '';
                continue;
            }

            if ($char === '\\' && !$escaped && $i + 1 < $length && $line[$i + 1] === '|') {
                $current .= '|';
                $i++;
                $escaped = false;
                continue;
            }

            $current .= $char;
            $escaped = $char === '\\';
        }

        $cells[] = trim($current);

        return $cells;
    }
}
