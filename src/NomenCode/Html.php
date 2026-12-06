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
 * 文档里允许嵌入的 HTML：只保留常用结构标签和一小撮属性。
 * script、事件属性、javascript: 和 data: 地址、外链样式表、SVG 与表单全部丢掉。
 */
final class Html
{
    private const MAX_BYTES = 524288;

    private const ALLOWED = [
        'a' => true, 'abbr' => true, 'b' => true, 'blockquote' => true, 'br' => true,
        'caption' => true, 'code' => true, 'col' => true, 'colgroup' => true,
        'dd' => true, 'del' => true, 'div' => true, 'dl' => true, 'dt' => true,
        'em' => true, 'figcaption' => true, 'figure' => true, 'h1' => true,
        'h2' => true, 'h3' => true, 'h4' => true, 'h5' => true, 'h6' => true,
        'hr' => true, 'i' => true, 'img' => true, 'ins' => true, 'li' => true,
        'mark' => true, 'ol' => true, 'p' => true, 'pre' => true, 'q' => true,
        's' => true, 'small' => true, 'span' => true, 'strong' => true,
        'sub' => true, 'sup' => true, 'table' => true, 'tbody' => true,
        'td' => true, 'tfoot' => true, 'th' => true, 'thead' => true, 'tr' => true,
        'u' => true, 'ul' => true,
    ];

    private const DROP = [
        'audio' => true, 'base' => true, 'button' => true, 'canvas' => true,
        'embed' => true, 'form' => true, 'iframe' => true, 'input' => true,
        'link' => true, 'math' => true, 'meta' => true, 'noscript' => true,
        'object' => true, 'option' => true, 'select' => true, 'source' => true,
        'style' => true, 'svg' => true, 'template' => true, 'textarea' => true,
        'track' => true, 'video' => true,
    ];

    private const VOID = ['br' => true, 'col' => true, 'hr' => true, 'img' => true];

    private const GLOBAL_ATTRS = [
        'class' => true, 'dir' => true, 'id' => true, 'lang' => true,
        'style' => true, 'title' => true,
    ];

    private const TAG_ATTRS = [
        'a' => ['href' => true],
        'blockquote' => ['cite' => true],
        'col' => ['span' => true],
        'colgroup' => ['span' => true],
        'img' => ['alt' => true, 'height' => true, 'src' => true, 'width' => true],
        'ol' => ['start' => true, 'type' => true],
        'q' => ['cite' => true],
        'td' => ['align' => true, 'colspan' => true, 'rowspan' => true, 'scope' => true],
        'th' => ['align' => true, 'colspan' => true, 'rowspan' => true, 'scope' => true],
    ];

    private const STYLE_PROPS = [
        'background' => true, 'background-color' => true, 'border' => true,
        'border-collapse' => true, 'border-color' => true, 'border-style' => true,
        'border-width' => true, 'clear' => true, 'color' => true, 'float' => true,
        'font-size' => true, 'font-style' => true, 'font-weight' => true,
        'line-height' => true, 'margin' => true, 'max-width' => true,
        'min-width' => true, 'padding' => true, 'text-align' => true,
        'vertical-align' => true, 'white-space' => true, 'width' => true,
    ];

    public static function sanitize(string $html): string
    {
        $html = trim($html);
        if ($html === '' || strlen($html) > self::MAX_BYTES || !class_exists(\DOMDocument::class)) {
            return '';
        }

        $doc = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $loaded = $doc->loadHTML(
            '<!DOCTYPE html><html><head><meta charset="utf-8"></head><body>' . $html . '</body></html>',
            LIBXML_HTML_NODEFDTD | LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $body = $loaded ? $doc->getElementsByTagName('body')->item(0) : null;
        if ($body === null) {
            return '';
        }

        $out = '';
        foreach ($body->childNodes as $child) {
            $out .= self::node($child);
        }

        return trim($out);
    }

    private static function node(\DOMNode $node): string
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            return htmlspecialchars(
                (string)$node->nodeValue,
                ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5,
                'UTF-8'
            );
        }
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return '';
        }

        $tag = strtolower($node->nodeName);
        if (isset(self::DROP[$tag])) {
            return '';
        }

        $children = '';
        foreach ($node->childNodes as $child) {
            $children .= self::node($child);
        }

        if (!isset(self::ALLOWED[$tag])) {
            return $children;
        }

        $attrs = self::attributes($node, $tag);
        if (isset(self::VOID[$tag])) {
            return '<' . $tag . $attrs . '>';
        }

        return '<' . $tag . $attrs . '>' . $children . '</' . $tag . '>';
    }

    private static function attributes(\DOMElement $element, string $tag): string
    {
        $out = '';

        foreach ($element->attributes as $attribute) {
            $name = strtolower($attribute->nodeName);
            if (str_starts_with($name, 'on')) {
                continue;
            }
            if (!isset(self::GLOBAL_ATTRS[$name]) && !isset(self::TAG_ATTRS[$tag][$name])) {
                continue;
            }

            $value = (string)$attribute->nodeValue;
            $clean = match ($name) {
                'href', 'cite' => self::url($value, false),
                'src' => self::url($value, true),
                'class' => preg_match('/^[A-Za-z0-9_\-\s]+$/', $value) === 1 ? trim($value) : null,
                'id' => preg_match('/^[A-Za-z0-9_-]{1,64}$/', $value) === 1 ? $value : null,
                'style' => self::style($value),
                'width', 'height' => preg_match('/^\d{1,5}%?$/', trim($value)) === 1 ? trim($value) : null,
                'colspan', 'rowspan' => self::span($value),
                'span' => self::span($value),
                'scope' => in_array($value, ['row', 'col', 'rowgroup', 'colgroup'], true) ? $value : null,
                'align' => in_array($value, ['left', 'center', 'right', 'justify'], true) ? $value : null,
                'dir' => in_array($value, ['ltr', 'rtl', 'auto'], true) ? $value : null,
                'start' => preg_match('/^-?\d{1,6}$/', trim($value)) === 1 ? trim($value) : null,
                'type' => in_array($value, ['1', 'a', 'A', 'i', 'I'], true) ? $value : null,
                'lang' => preg_match('/^[A-Za-z]{1,8}(?:-[A-Za-z0-9]{1,8})*$/', $value) === 1 ? $value : null,
                default => null,
            };

            if ($clean === null || $clean === '') {
                continue;
            }

            $out .= ' ' . $name . '="' . htmlspecialchars($clean, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '"';
        }

        if ($tag === 'a' && str_contains($out, ' href="')) {
            $out .= ' rel="noopener nofollow"';
        }
        if ($tag === 'img') {
            $out .= ' loading="lazy"';
        }

        return $out;
    }

    private static function span(string $value): ?string
    {
        $value = trim($value);

        return preg_match('/^\d{1,3}$/', $value) === 1 && (int)$value > 0 && (int)$value <= 1000
            ? $value
            : null;
    }

    private static function url(string $value, bool $image): ?string
    {
        $value = trim(str_replace(["\0", "\r", "\n", "\t"], '', $value));
        if ($value === '' || str_starts_with($value, '//')) {
            return null;
        }

        if (preg_match('/^([a-z][a-z0-9+.-]*):/i', $value, $match) === 1) {
            $scheme = strtolower($match[1]);
            $allowed = $image ? ['http', 'https'] : ['http', 'https', 'mailto'];

            return in_array($scheme, $allowed, true) ? $value : null;
        }

        return $value;
    }

    private static function style(string $value): ?string
    {
        $out = [];

        foreach (explode(';', $value) as $declaration) {
            $declaration = trim($declaration);
            if ($declaration === '') {
                continue;
            }

            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2) {
                continue;
            }

            $property = strtolower(trim($parts[0]));
            $propertyValue = trim($parts[1]);
            if (!isset(self::STYLE_PROPS[$property]) || $propertyValue === '') {
                continue;
            }
            if (preg_match('/[<>{}]|javascript:|expression|url\s*\(|@import|behavior/i', $propertyValue) === 1) {
                continue;
            }
            if (preg_match('/^[#a-zA-Z0-9%.,\s()\-\/+]+$/', $propertyValue) !== 1) {
                continue;
            }

            $out[] = $property . ':' . $propertyValue;
        }

        return $out === [] ? null : implode(';', $out);
    }
}
