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
 * 服务端输出的空白收拾。动两处：标签之间的缩进，和标签内部属性之间的换行 / 缩进
 * （引号里的值原样保留）。正文、pre、textarea、脚本和样式原样保留；
 * 两个内联标签之间留一个空格，免得链接和文字粘在一起。
 */
class Html
{
    private const PROTECTED = 'pre|textarea|script|style|code|svg|math';

    private const INLINE = [
        'a', 'abbr', 'audio', 'b', 'bdi', 'bdo', 'br', 'button', 'canvas', 'cite', 'data', 'del',
        'dfn', 'em', 'i', 'iframe', 'img', 'input', 'ins', 'kbd', 'label', 'mark', 'q', 's',
        'samp', 'select', 'small', 'span', 'strong', 'sub', 'sup', 'time', 'u', 'var', 'video', 'wbr',
    ];

    public static function minify(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $blocks = [];
        $html = (string)preg_replace_callback(
            '#<(' . self::PROTECTED . ')\b[^>]*>.*?</\1\s*>#is',
            static function (array $m) use (&$blocks): string {
                $token = "\x02HTML" . count($blocks) . "\x03";
                $blocks[$token] = $m[0];

                return $token;
            },
            $html
        );

        $html = (string)preg_replace('/<!--(?!\s*\[if)[\s\S]*?-->/', '', $html);

        $parts = preg_split(
            '/(\x02HTML\d+\x03|<(?:"[^"]*"|\'[^\']*\'|[^\'">])*>)/',
            $html,
            -1,
            PREG_SPLIT_DELIM_CAPTURE
        );
        if (!is_array($parts)) {
            return $html;
        }

        $out = '';
        $count = count($parts);

        for ($i = 0; $i < $count; $i++) {
            $part = $parts[$i];

            // 偶数位是文本，奇数位是标签
            if ($i % 2 === 1) {
                $out .= self::compactTag($part);
                continue;
            }

            if (trim($part) !== '') {
                $out .= $part;
                continue;
            }

            $prev = $i > 0 ? $parts[$i - 1] : '';
            $next = $i + 1 < $count ? $parts[$i + 1] : '';

            if ($prev !== '' && $next !== '' && self::isInlineTag($prev) && self::isInlineTag($next)) {
                $out .= ' ';
            }
        }

        if ($blocks !== []) {
            $out = strtr($out, $blocks);
        }

        return $out;
    }

    private static function isInlineTag(string $tag): bool
    {
        if (preg_match('/^<\s*\/?\s*([a-z0-9-]+)/i', $tag, $m) !== 1) {
            return false;
        }

        return in_array(strtolower($m[1]), self::INLINE, true);
    }

    /**
     * 标签内部属性之间的空白折叠成一个空格，属性值（引号内）原样保留。
     * 模板里为了好读把属性换行缩进，输出时不该把这个缩进发给访客。
     */
    private static function compactTag(string $tag): string
    {
        if (strpbrk($tag, "\r\n\t") === false && !str_contains($tag, '  ')) {
            return $tag;
        }

        $pieces = preg_split('/("[^"]*"|\'[^\']*\')/', $tag, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($pieces)) {
            return $tag;
        }

        $out = '';
        foreach ($pieces as $i => $piece) {
            $out .= $i % 2 === 1 ? $piece : (string)preg_replace('/\s+/', ' ', $piece);
        }

        // 空格只用于分隔属性，收尾那个没有意义
        if (str_ends_with($out, '>')) {
            $out = rtrim(substr($out, 0, -1)) . '>';
        }

        return $out;
    }
}
