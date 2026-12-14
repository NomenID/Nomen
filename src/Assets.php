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
 * 上传资源 URL 的统一出口：avatars / develops / recovery。
 *
 * 默认返回站内相对路径 /assets/<kind>/<path>；config/assets.php 可以配外域
 * 或按类型单独覆盖。插件通过 asset.kinds / asset.base_url / asset.url 介入。
 */
class Assets
{
    private static ?array $config = null;

    /**
     * 资源类型 => 站内默认前缀。
     *
     * @return array<string, string>
     */
    public static function kinds(): array
    {
        $kinds = [
            'avatars'  => '/assets/avatars/',
            'develops' => '/assets/develops/',
            'recovery' => '/assets/recovery/',
        ];

        $filtered = Hooks::filter('asset.kinds', $kinds);

        return is_array($filtered) ? $filtered : $kinds;
    }

    /**
     * 新上传文件存到 /assets/<kind>/ 下的相对路径；config/assets.php 的 buckets
     * 里列出的类型会多一级两位哈希目录。
     */
    public static function storePath(string $kind, string $filename): string
    {
        $buckets = self::config()['buckets'] ?? [];
        if (!is_array($buckets) || !in_array($kind, $buckets, true)) {
            return $filename;
        }

        return self::bucketDir($filename) . '/' . $filename;
    }

    public static function url(string $kind, string $path): string
    {
        $path = ltrim($path, '/');
        $kinds = self::kinds();
        $base = self::baseFor($kind, $kinds);

        if ($base !== '') {
            $url = rtrim($base, '/') . '/' . $path;
        } else {
            $prefix = isset($kinds[$kind]) ? (string)$kinds[$kind] : '/assets/' . $kind . '/';
            $url = rtrim($prefix, '/') . '/' . $path;
        }

        return (string)Hooks::filter('asset.url', $url, $kind, $path, ['base' => $base]);
    }

    /** 把存进库里的站内路径 /assets/<kind>/<path> 按当前配置解析成完整 URL。 */
    public static function resolve(string $url): string
    {
        if (preg_match('#^/assets/([a-z0-9_-]+)/(.+)$#', $url, $m)) {
            return self::url($m[1], $m[2]);
        }

        return $url;
    }

    public static function stored(string $kind, string $file, array $context = []): void
    {
        Hooks::run('asset.stored', [$kind, $file, $context]);
    }

    public static function deleted(string $kind, string $file, array $context = []): void
    {
        Hooks::run('asset.deleted', [$kind, $file, $context]);
    }

    /** @param array<string, string> $kinds */
    private static function baseFor(string $kind, array $kinds): string
    {
        $config = self::config();
        $base = '';

        $types = $config['types'] ?? [];
        if (is_array($types) && isset($types[$kind]) && is_string($types[$kind])) {
            $base = self::normalizeBase($types[$kind]);
        }

        if ($base === '') {
            $root = self::normalizeBase((string)($config['base_url'] ?? ''));
            if ($root !== '') {
                $prefix = isset($kinds[$kind]) ? (string)$kinds[$kind] : '/assets/' . $kind . '/';
                $base = rtrim($root, '/') . '/' . ltrim($prefix, '/');
            }
        }

        return (string)Hooks::filter('asset.base_url', $base, $kind, $config);
    }

    private static function bucketDir(string $filename): string
    {
        $alphabet = '0123456789abcdefghijklmnopqrstuvwxyz';
        $n = hexdec(substr(md5($filename), 0, 4)) % 1296;

        return $alphabet[intdiv($n, 36)] . $alphabet[$n % 36];
    }

    private static function normalizeBase(string $value): string
    {
        $value = trim($value);
        if ($value === '') {
            return '';
        }
        if (preg_match('#^https?://#i', $value) || str_starts_with($value, '/')) {
            return $value;
        }

        return '';
    }

    private static function config(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }

        $file = dirname(__DIR__) . '/config/assets.php';
        $loaded = is_file($file) ? require $file : [];

        return self::$config = is_array($loaded) ? $loaded : [];
    }
}
