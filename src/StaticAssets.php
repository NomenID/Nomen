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
 * 构建后带内容哈希的核心静态资源（public/css、public/js）。
 *
 * 清单由 frontend/scripts/build-static-assets.mjs 生成到
 * public/assets/dist/core-manifest.json；清单不存在时回退到原始 /css、/js 路径，
 * 方便源码直接运行。模板里旧的 ?v= 查询串在命中清单后会被忽略。
 */
final class StaticAssets
{
    private const DIST_PREFIX = '/assets/dist/';
    private static bool $loaded = false;
    private static ?array $manifest = null;

    /** 逻辑路径（/css/style.css 或 css/style.css）→ 带哈希的实际地址 */
    public static function url(string $path): string
    {
        $key = ltrim((string)parse_url($path, PHP_URL_PATH), '/');
        $file = self::lookup($key);
        if ($file !== null) {
            return self::DIST_PREFIX . ltrim($file, '/');
        }

        return '/' . $key;
    }

    /** 解析模板 / 皮肤的引用；命中 manifest 时替换掉旧 ?v= */
    public static function resolve(string $href): string
    {
        $path = (string)parse_url($href, PHP_URL_PATH);
        if (!str_starts_with($path, '/css/') && !str_starts_with($path, '/js/')) {
            return $href;
        }

        $key = ltrim($path, '/');
        $file = self::lookup($key);
        if ($file === null) {
            return $href;
        }

        return self::DIST_PREFIX . ltrim($file, '/');
    }

    /** 把渲染好的 HTML 里指向核心 CSS / JS 的 href、src 换成本次构建的哈希地址 */
    public static function rewriteHtml(string $html): string
    {
        if ($html === '' || !self::hasManifest()) {
            return $html;
        }

        $rewritten = preg_replace_callback(
            '#\b(href|src)=("|\')(/(?:css|js)/[A-Za-z0-9_.-]+\.(?:css|js))(?:\?[^"\']*)?\2#i',
            static function (array $m): string {
                $file = self::lookup(ltrim($m[3], '/'));
                if ($file === null) {
                    return $m[0];
                }

                return $m[1] . '=' . $m[2] . self::DIST_PREFIX . ltrim($file, '/') . $m[2];
            },
            $html
        );

        return $rewritten ?? $html;
    }

    private static function lookup(string $key): ?string
    {
        $manifest = self::manifest();
        if ($manifest === null) {
            return null;
        }

        $entry = $manifest[$key] ?? null;
        if (is_array($entry) && isset($entry['file']) && is_string($entry['file']) && $entry['file'] !== '') {
            return $entry['file'];
        }

        return null;
    }

    private static function hasManifest(): bool
    {
        return self::manifest() !== null;
    }

    private static function manifest(): ?array
    {
        if (self::$loaded) {
            return self::$manifest;
        }
        self::$loaded = true;

        $file = dirname(__DIR__) . '/public/assets/dist/core-manifest.json';
        if (!is_file($file)) {
            return self::$manifest = null;
        }

        $data = json_decode((string)file_get_contents($file), true);
        return self::$manifest = is_array($data) ? $data : null;
    }
}
