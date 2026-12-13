<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\NomenCode;

use Nomen\Src\I18n;

/**
 * NomenCode Editor 的资产与挂载点。编辑器的源码在 nomencode-js 的
 * packages/editor，构建产物在 frontend/vendor/nomencode-editor，这里只给宿主用。
 */
final class Editor
{
    private const DIR = '/assets/dist/editor/';

    /** 编辑器界面里会出现的英文母键，宿主词典按这些键翻译。 */
    public const STRINGS = [
        'Paragraph', 'Bold', 'Italic', 'Underline', 'Strikethrough', 'Inline code',
        'Subscript', 'Superscript', 'Highlight', 'Link', 'Image', 'Remove link',
        'Clear formatting', 'Bulleted list', 'Numbered list', 'Quote', 'Code block',
        'Table', 'Divider', 'Undo', 'Redo', 'Edit source', 'Visual editor', 'Add row',
        'Delete row', 'Add column', 'Delete column', 'Delete table', 'Header row',
        'Alignment', 'Language', 'Plain text', 'Directive', 'Edit directive',
        'Link address', 'Link text', 'Image address', 'Image description', 'Insert',
        'Cancel', 'Find a page',
    ];

    public static function available(): bool
    {
        return is_file(self::path('editor.js'));
    }

    public static function jsUrl(): string
    {
        return self::url('editor.js');
    }

    public static function cssUrl(): string
    {
        return self::url('editor.css');
    }

    /** @param array<string, mixed> $options */
    public static function options(array $options = []): array
    {
        $i18n = [];
        foreach (self::STRINGS as $key) {
            $i18n[$key] = I18n::t($key);
        }

        return array_replace(['i18n' => $i18n], $options);
    }

    /** 直接放在 textarea 上的属性串；编辑器找不到脚本时 textarea 照常可用。 */
    public static function attributes(array $options = []): string
    {
        $json = (string)json_encode(
            self::options($options),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_APOS | JSON_HEX_QUOT
        );

        return 'data-nce data-nce-options="' . htmlspecialchars($json, ENT_QUOTES) . '"';
    }

    private static function url(string $file): string
    {
        $path = self::path($file);

        return self::DIR . $file . '?v=' . (is_file($path) ? substr(md5_file($path), 0, 8) : '0');
    }

    private static function path(string $file): string
    {
        return dirname(__DIR__, 2) . '/public/assets/dist/editor/' . $file;
    }
}
