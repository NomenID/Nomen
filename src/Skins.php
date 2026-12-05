<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

class Skins
{
    /**
     * 兜底皮肤：站在把自定义皮肤设成站点默认时，active 和 default 是同一个，
     * 只按 defaultSlug 回退等于自己回退给自己，布局就找不到了。
     * 这一层固定兜到随核心分发的皮肤，保证「皮肤只写自己改的模板」这条路走得通。
     */
    private const BASE_SKIN = 'nomen-2026';

    private const ASSET_TYPES = [
        'css'   => 'text/css; charset=utf-8',
        'js'    => 'text/javascript; charset=utf-8',
        'svg'   => 'image/svg+xml',
        'png'   => 'image/png',
        'jpg'   => 'image/jpeg',
        'jpeg'  => 'image/jpeg',
        'gif'   => 'image/gif',
        'webp'  => 'image/webp',
        'ico'   => 'image/x-icon',
        'woff'  => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf'   => 'font/ttf',
        'json'  => 'application/json; charset=utf-8',
    ];

    private static ?array $all = null;
    private static ?array $available = null;
    private static ?string $default = null;

    public static function dir(): string
    {
        return LocalPaths::get('skins', dirname(__DIR__) . '/skins');
    }

    /**
     * 扫 skins/ 下一层带 skin.json 的目录。
     *
     * @return array<string, array> slug => manifest
     */
    public static function all(): array
    {
        if (self::$all !== null) {
            return self::$all;
        }

        $skins = [];
        foreach (glob(self::dir() . '/*/skin.json') ?: [] as $file) {
            $meta = json_decode((string)file_get_contents($file), true);
            if (!is_array($meta) || empty($meta['name'])) {
                continue;
            }
            $slug = basename(dirname($file));
            $meta['slug'] = $slug;
            $skins[$slug] = $meta;
        }
        ksort($skins);

        return self::$all = $skins;
    }

    public static function exists(string $slug): bool
    {
        return isset(self::available()[$slug]);
    }

    /**
     * 站点启用的皮肤：config/skins.php 的 enabled 列表，没配就表示全部可用。
     *
     * @return array<string, array> slug => manifest
     */
    public static function available(): array
    {
        if (self::$available !== null) {
            return self::$available;
        }

        $file = dirname(__DIR__) . '/config/skins.php';
        $config = is_file($file) ? require $file : [];
        $enabled = $config['enabled'] ?? null;
        if (!is_array($enabled)) {
            return self::$available = self::all();
        }

        $slugs = array_map('strval', $enabled);

        return self::$available = array_intersect_key(self::all(), array_flip($slugs));
    }

    public static function defaultSlug(): string
    {
        if (self::$default !== null) {
            return self::$default;
        }

        $file = dirname(__DIR__) . '/config/skins.php';
        $config = is_file($file) ? require $file : [];
        $slug = (string)($config['default'] ?? '');
        if (!self::exists($slug)) {
            $slug = (string)array_key_first(self::available());
        }

        return self::$default = $slug;
    }

    /**
     * 当前生效的皮肤：账号偏好 > cookie > 配置里的默认。
     */
    public static function active(): string
    {
        $candidates = [
            // ?useskin= 覆盖（MediaWiki 的做法，方便预览和分享）
            (string)($_GET['useskin'] ?? ''),
            (string)(Session::get('user_skin') ?? ''),
            (string)($_COOKIE['nomen_skin'] ?? ''),
            self::defaultSlug(),
        ];

        foreach ($candidates as $slug) {
            if ($slug !== '' && self::exists($slug)) {
                return $slug;
            }
        }

        return self::defaultSlug();
    }

    /**
     * 皮肤里没有这个布局就退回默认皮肤的，再没有就返回 null（调用方报错）。
     * 插件可以用 @<slug>/<layout> 自带布局，皮肤仍可覆盖。
     */
    public static function layoutFile(string $layout): ?string
    {
        if (str_starts_with($layout, '@')) {
            [$plugin, $name] = self::splitExtensionView($layout);
            if ($plugin === null) {
                return null;
            }

            foreach ([self::active(), self::defaultSlug()] as $skin) {
                $file = self::dir() . '/' . $skin . '/layouts/@' . $plugin . '/' . $name . '.php';
                if (file_exists($file)) {
                    return $file;
                }
            }

            $file = dirname(__DIR__) . '/plugins/' . $plugin . '/layouts/' . $name . '.php';

            return file_exists($file) ? $file : null;
        }

        $active = self::dir() . '/' . self::active() . '/layouts/' . $layout . '.php';
        if (file_exists($active)) {
            return $active;
        }

        return self::locate('layouts', $layout . '.php');
    }

    /**
     * 按「当前皮肤 → 站点默认皮肤 → 兜底皮肤」找同名文件，同一个 slug 只试一次。
     *
     * 前两层相同时（自定义皮肤同时是站点默认）仍然会走到兜底层，
     * 这就是皮肤可以只保留自己真正改过的模板、其余继承默认皮肤的原因。
     */
    private static function locate(string $sub, string $file): ?string
    {
        $tried = [];

        foreach ([self::active(), self::defaultSlug(), self::BASE_SKIN] as $slug) {
            if ($slug === '' || isset($tried[$slug])) {
                continue;
            }
            $tried[$slug] = true;

            $path = self::dir() . '/' . $slug . '/' . $sub . '/' . $file;
            if (is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * 模板解析：当前皮肤 templates/ → 默认皮肤 templates/ → 核心 templates/。
     * 皮肤想改哪个页面就把同名文件放进自己的 templates/，不用动核心。
     *
     * 插件模板写成 @<slug>/<name>：皮肤仍可覆盖（templates/@<slug>/<name>.php），
     * 没覆盖就用插件自己的 templates/<name>.php。
     */
    public static function template(string $name): ?string
    {
        if (str_starts_with($name, '@')) {
            [$plugin, $template] = self::splitExtensionView($name);
            if ($plugin === null) {
                return null;
            }

            foreach ([self::active(), self::defaultSlug()] as $skin) {
                $file = self::dir() . '/' . $skin . '/templates/@' . $plugin . '/' . $template . '.php';
                if (file_exists($file)) {
                    return $file;
                }
            }

            $file = dirname(__DIR__) . '/plugins/' . $plugin . '/templates/' . $template . '.php';

            return file_exists($file) ? $file : null;
        }

        $found = self::locate('templates', $name . '.php');
        if ($found !== null) {
            return $found;
        }

        $core = dirname(__DIR__) . '/templates/' . $name . '.php';

        return file_exists($core) ? $core : null;
    }

    /** 皮肤静态资源 URL；路径相对皮肤的 assets/ 目录。 */
    public static function assetUrl(string $slug, string $path): string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        $file = self::dir() . '/' . $slug . '/assets/' . $path;
        // 和插件资源一样用内容哈希，避免时间戳泄露部署时间。
        $version = is_file($file) ? substr((string)md5_file($file), 0, 8) : '0';
        $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));

        return Url::to('/skin-assets/' . rawurlencode($slug) . '/' . $encoded, ['v' => $version]);
    }

    /** 由 /skin-assets/{slug}/{path} 路由调用；只发皮肤 assets/ 下的白名单类型。 */
    public static function serveAsset(string $slug, string $path): void
    {
        $slug = strtolower(trim($slug));
        if (!preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug) || !self::exists($slug)) {
            self::assetNotFound();
            return;
        }

        $base = realpath(self::dir() . '/' . $slug . '/assets');
        if ($base === false) {
            self::assetNotFound();
            return;
        }

        $relative = ltrim(str_replace('\\', '/', rawurldecode($path)), '/');
        if ($relative === '' || preg_match('/[\x00-\x1F]/', $relative)) {
            self::assetNotFound();
            return;
        }

        $file = realpath($base . '/' . $relative);
        if ($file === false || !str_starts_with($file, $base . DIRECTORY_SEPARATOR)) {
            self::assetNotFound();
            return;
        }

        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!isset(self::ASSET_TYPES[$ext])) {
            self::assetNotFound();
            return;
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header_remove('Set-Cookie');
        header_remove('Expires');
        header_remove('Pragma');

        header('Content-Type: ' . self::ASSET_TYPES[$ext]);
        header('Cache-Control: public, max-age=604800, immutable');
        header('CDN-Cache-Control: public, max-age=604800');
        header('Cloudflare-CDN-Cache-Control: public, max-age=604800');
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        exit;
    }

    private static function assetNotFound(): void
    {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Not Found';
        exit;
    }

    /**
     * @return array{0: ?string, 1: string}
     */
    private static function splitExtensionView(string $name): array
    {
        $parts = explode('/', substr($name, 1), 2);
        if (count($parts) !== 2) {
            return [null, ''];
        }

        [$plugin, $view] = $parts;
        if (!preg_match('/^[a-z0-9][a-z0-9-]*$/', $plugin) || !preg_match('#^[A-Za-z0-9_\-/]+$#', $view)) {
            return [null, ''];
        }

        return [$plugin, trim($view, '/')];
    }
}
