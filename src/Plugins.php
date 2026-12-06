<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

class Plugins
{
    private static ?array $all = null;
    private static array $loaded = [];
    /** @var array<int, array{method: string, path: string, handler: callable|array, middleware: string[]}> */
    private static array $routes = [];
    /** @var array<string, array> */
    private static array $mounts = [];
    /** @var array<string, string> */
    private static array $styles = [];
    /** @var array<string, string> */
    private static array $scripts = [];
    /** @var array<string, array{handler: callable, description: string}> */
    private static array $commands = [];
    /** @var array<string, array<string, string>> slug => 钩子名 => 说明 */
    private static array $provided = [];
    /**
     * 清单 assets 段声明的资源（还没解析成 URL）。
     *
     * @var array<string, array{styles: array<string, array>, scripts: array<string, array>}>
     */
    private static array $assets = [];
    /** @var array<string, array{label: string, owner: string, every: int, daily_at: ?string, run: callable}> */
    private static array $scheduled = [];
    private static bool $scheduleWired = false;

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

    public static function dir(): string
    {
        return LocalPaths::get('plugins', dirname(__DIR__) . '/plugins');
    }

    /**
     * 扫 plugins/* /plugin.json。
     *
     * @return array<string, array> slug => manifest
     */
    public static function all(): array
    {
        if (self::$all !== null) {
            return self::$all;
        }

        $plugins = [];
        foreach (glob(self::dir() . '/*/plugin.json') ?: [] as $file) {
            $meta = json_decode((string)file_get_contents($file), true);
            if (!is_array($meta) || empty($meta['name'])) {
                continue;
            }
            $slug = basename(dirname($file));
            $meta['slug'] = $slug;
            $plugins[$slug] = $meta;
        }
        ksort($plugins);

        return self::$all = $plugins;
    }

    /** @return string[] */
    public static function enabled(): array
    {
        $file = dirname(__DIR__) . '/config/plugins.php';
        $config = is_file($file) ? require $file : [];

        return array_values(array_map('strval', (array)($config['enabled'] ?? [])));
    }

    public static function boot(): void
    {
        $config = require dirname(__DIR__) . '/config/app.php';
        $coreVersion = (string)($config['version'] ?? '0');

        foreach (self::loadOrder() as $slug) {
            $manifest = self::all()[$slug] ?? null;
            if ($manifest === null) {
                error_log('[Plugins] 找不到插件：' . $slug);
                continue;
            }

            $need = (string)($manifest['requires']['Nomen'] ?? '');
            if ($need !== '' && !self::satisfies($coreVersion, $need)) {
                error_log('[Plugins] ' . $slug . ' 要求 Nomen ' . $need . '，当前 ' . $coreVersion);
                continue;
            }

            $missing = array_filter(
                (array)($manifest['requires']['php'] ?? []),
                static fn(string $ext): bool => !extension_loaded($ext)
            );
            if ($missing !== []) {
                error_log('[Plugins] ' . $slug . ' 缺 PHP 扩展：' . implode(', ', $missing));
                continue;
            }

            self::registerAutoload($slug, $manifest);
            self::registerNomenCode($slug, $manifest);
            self::registerHooks($manifest);
            self::registerProvides($slug, $manifest);
            self::registerPermissions($slug, $manifest);
            self::registerSettings($slug, $manifest);
            self::registerSpecialPages($manifest);
            self::registerAdminPages($slug, $manifest);
            self::registerMounts($slug, $manifest);
            self::registerAssets($slug, $manifest);
            self::registerSchedule($slug, $manifest);

            if (!empty($manifest['boot']) && is_callable($manifest['boot'])) {
                call_user_func($manifest['boot']);
            }

            self::$loaded[$slug] = $manifest;
        }

        // 站点自己的修改放最后：插件已经就位，站长可以不写插件直接接钩子 / 加导航项。
        Modifications::load();
    }

    /**
     * 按 requires.plugins 排加载顺序：被依赖的先加载。
     *
     * 缺依赖的插件直接不加载（和 require Nomen 版本不够一个处理方式），
     * 写在 error_log 里，`php bin/nomen plugins list` 也会显示「启用但加载失败」。
     * 成环时保留配置里的原始顺序，别让整站因为两个插件互指而挂掉。
     *
     * @return string[]
     */
    public static function loadOrder(): array
    {
        $result = self::orderByRequirements(self::all(), self::enabled());

        foreach ($result['blocked'] as $slug => $why) {
            error_log('[Plugins] ' . $slug . ' 依赖的插件不可用：' . implode(', ', $why));
        }

        // 清单都不存在的 slug 也带上，交给 boot() 统一记「找不到插件」
        $unknown = array_values(array_diff(self::enabled(), array_keys(self::all())));

        return array_merge($result['order'], $unknown);
    }

    /**
     * 纯排序：不读磁盘、不记日志，方便单测和 `plugins list --order` 复用。
     *
     * @param array<string, array> $manifests
     * @param string[] $enabled
     * @return array{order: string[], blocked: array<string, string[]>}
     */
    public static function orderByRequirements(array $manifests, array $enabled): array
    {
        $enabled = array_values(array_unique(array_map('strval', $enabled)));
        $blocked = [];
        $deps = [];

        foreach ($enabled as $slug) {
            if (!isset($manifests[$slug])) {
                continue;
            }

            $deps[$slug] = [];
            $requirements = $manifests[$slug]['requires']['plugins'] ?? [];

            foreach ((array)$requirements as $key => $value) {
                $dep = is_int($key) ? (string)$value : (string)$key;
                $constraint = is_int($key) ? '' : (string)$value;

                if (!isset($manifests[$dep])) {
                    $blocked[$slug][] = $dep;
                    continue;
                }
                if (!self::satisfiesVersion((string)($manifests[$dep]['version'] ?? '0'), $constraint)) {
                    $blocked[$slug][] = $dep . ' ' . $constraint;
                    continue;
                }

                $deps[$slug][] = $dep;
            }
        }

        $ordered = [];
        $visiting = [];
        $visit = static function (string $slug) use (&$visit, &$ordered, &$visiting, $deps): void {
            if (in_array($slug, $ordered, true)) {
                return;
            }
            if (isset($visiting[$slug])) {
                error_log('[Plugins] requires.plugins 成环：' . $slug . '（按配置顺序继续）');
                return;
            }

            $visiting[$slug] = true;
            foreach ($deps[$slug] ?? [] as $dep) {
                if (isset($deps[$dep])) {
                    $visit($dep);
                }
            }
            unset($visiting[$slug]);
            $ordered[] = $slug;
        };

        foreach ($enabled as $slug) {
            if (isset($blocked[$slug]) || !isset($manifests[$slug])) {
                continue;
            }
            $visit($slug);
        }

        return ['order' => $ordered, 'blocked' => $blocked];
    }

    /**
     * 清单里 requires.plugins 的依赖表。
     *
     * @return array<string, string> slug => 版本约束（空字符串表示任意版本）
     */
    public static function pluginRequirements(string $slug): array
    {
        $manifest = self::all()[$slug] ?? [];
        $raw = $manifest['requires']['plugins'] ?? [];

        if (!is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $key => $value) {
            if (is_int($key)) {
                // 简写成 ["other-plugin"]
                $out[(string)$value] = '';
                continue;
            }
            $out[(string)$key] = (string)$value;
        }

        return $out;
    }

    /**
     * 某个插件的依赖状态，给后台展示用；和加载顺序用同一份清单数据，
     * 但这里不抛异常，缺依赖、没启用、版本不够都只是状态。
     *
     * @return array<int, array{slug:string,name:string,constraint:string,version:string,state:string,homepage:string}>
     */
    public static function dependencyReport(string $slug): array
    {
        $all = self::all();
        $enabled = self::enabled();
        $loaded = self::loaded();
        $out = [];

        foreach (self::pluginRequirements($slug) as $dependency => $constraint) {
            $manifest = $all[$dependency] ?? null;
            $version = $manifest !== null ? (string)($manifest['version'] ?? '') : '';

            if ($manifest === null) {
                $state = 'missing';
            } elseif (!in_array($dependency, $enabled, true)) {
                $state = 'disabled';
            } elseif (!self::satisfiesVersion($version, $constraint)) {
                $state = 'version';
            } elseif (!isset($loaded[$dependency])) {
                $state = 'failed';
            } else {
                $state = 'ok';
            }

            $out[] = [
                'slug'       => $dependency,
                'name'       => (string)($manifest['name'] ?? $dependency),
                'constraint' => $constraint,
                'version'    => $version,
                'state'      => $state,
                'homepage'   => (string)($manifest['homepage'] ?? ''),
            ];
        }

        return $out;
    }

    /** @return array<string, array> */
    public static function loaded(): array
    {
        return self::$loaded;
    }

    /**
     * 插件配置：config/plugins/<slug>.json 或 .ini。
     *
     * 配置放核心的 config/ 目录、不放插件目录，这样升级插件不会覆盖站长的设置。
     * 没有配置文件时用调用方给的默认值。
     */
    public static function config(string $slug, array $defaults = []): array
    {
        $base = dirname(__DIR__) . '/config/plugins/' . $slug;

        foreach (['json', 'ini'] as $format) {
            $file = $base . '.' . $format;
            if (!is_file($file)) {
                continue;
            }

            $data = $format === 'json'
                ? json_decode((string)file_get_contents($file), true)
                : parse_ini_file($file, true);

            if (!is_array($data)) {
                error_log('[Plugins] 配置文件格式不对：' . $file);
                return $defaults;
            }

            return array_replace_recursive($defaults, $data);
        }

        return $defaults;
    }

    /** 写回 JSON 配置（管理后台改挂载点这类用），只合并传入的键。 */
    public static function setConfig(string $slug, array $data): bool
    {
        $dir = dirname(__DIR__) . '/config/plugins';
        if (!is_dir($dir)) {
            return false;
        }

        $file = $dir . '/' . $slug . '.json';
        $existing = [];
        if (is_file($file)) {
            $existing = json_decode((string)file_get_contents($file), true);
            if (!is_array($existing)) {
                $existing = [];
            }
        }

        $merged = array_replace_recursive($existing, $data);
        $json = json_encode($merged, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $json !== false && file_put_contents($file, $json . "\n") !== false;
    }

    /**
     * 插件在 boot 里注册路由。路径由插件自己决定（通常来自 Plugins::config()），
     * 在 index.php 建好 Router 之后统一灌进去。
     */
    public static function route(string $method, string $path, callable|array $handler, array $middleware = []): void
    {
        self::$routes[] = [
            'method'     => strtoupper($method),
            'path'       => '/' . trim($path, '/'),
            'handler'    => $handler,
            'middleware' => $middleware,
        ];
    }

    /** @return array<int, array> */
    public static function routes(): array
    {
        return self::$routes;
    }

    /**
     * 把插件路由灌进 Router。必须在核心路由之前调用：
     * 核心路由后注册，同名的精确路径会被核心覆盖，插件顶不掉登录、OAuth 这些入口。
     */
    public static function applyRoutes(Router $router): void
    {
        foreach (self::$routes as $route) {
            if ($route['method'] === 'POST') {
                $router->post($route['path'], $route['handler'], $route['middleware']);
            } elseif ($route['method'] === 'ANY') {
                $router->any($route['path'], $route['handler'], $route['middleware']);
            } else {
                $router->get($route['path'], $route['handler'], $route['middleware']);
            }
        }
    }

    /**
     * 登记一个公开挂载点：后台「接入点」页会列出来，站长还能改路径。
     *
     * $def: id, path, title, description, access(public|admin), config（配置键名）
     */
    public static function mount(string $slug, array $def): void
    {
        $id = trim((string)($def['id'] ?? $slug));
        if ($id === '') {
            $id = $slug;
        }

        self::$mounts[$slug . ':' . $id] = $def + [
            'id'          => $id,
            'plugin'      => $slug,
            'path'        => '',
            'title'       => $id,
            'description' => '',
            'access'      => 'public',
            'config'      => null,
        ];
    }

    /** @return array<int, array> */
    public static function mounts(): array
    {
        $out = [];

        foreach (self::$mounts as $key => $mount) {
            $path = (string)($mount['path'] ?? '');
            if (!empty($mount['config'])) {
                $config = self::config((string)$mount['plugin'], []);
                $path = (string)($config[(string)$mount['config']] ?? $path);
            }

            $mount['path'] = '/' . trim($path, '/');
            $out[$key] = $mount;
        }

        uasort($out, static fn(array $a, array $b): int => [$a['plugin'], $a['id']] <=> [$b['plugin'], $b['id']]);

        return array_values($out);
    }

    /** 取某个插件的挂载点 URL；没装或没声明返回 null。 */
    public static function mountUrl(string $slug, ?string $id = null): ?string
    {
        foreach (self::mounts() as $mount) {
            if ($mount['plugin'] === $slug && ($id === null || $mount['id'] === $id)) {
                return $mount['path'];
            }
        }

        return null;
    }

    /** 插件静态资源 URL；路径相对插件的 assets/ 目录。 */
    public static function assetUrl(string $slug, string $path): string
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        $file = self::dir() . '/' . $slug . '/assets/' . $path;
        // ?v= 用内容哈希，不用 filemtime：时间戳会泄露部署时间，缓存键也不稳定。
        $version = is_file($file) ? substr((string)md5_file($file), 0, 8) : '0';
        $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));

        return Url::to('/plugin-assets/' . rawurlencode($slug) . '/' . $encoded, ['v' => $version]);
    }

    public static function style(string $slug, string $path): void
    {
        $url = self::assetUrl($slug, $path);
        self::$styles[$url] = $url;
    }

    public static function script(string $slug, string $path): void
    {
        $url = self::assetUrl($slug, $path);
        self::$scripts[$url] = $url;
    }

    /**
     * 当前页面该加载的插件样式：清单 assets 声明的（按 deps 排序、按 when 过滤）+ boot 里动态注册的。
     *
     * @return string[]
     */
    public static function styles(?string $path = null): array
    {
        $urls = array_merge(self::assetUrls('styles', $path), array_values(self::$styles));

        return array_values(array_unique($urls));
    }

    /** @return string[] */
    public static function scripts(?string $path = null): array
    {
        $urls = array_merge(self::assetUrls('scripts', $path), array_values(self::$scripts));

        return array_values(array_unique($urls));
    }

    /**
     * 清单声明的资源，按依赖排序后再转成 URL。
     *
     * @return string[]
     */
    private static function assetUrls(string $type, ?string $path): array
    {
        $path ??= self::requestPath();
        $urls = [];

        foreach (self::$assets as $slug => $defs) {
            $list = self::orderAssets($defs[$type] ?? [], $slug);

            foreach ($list as $file) {
                $when = $defs[$type][$file]['when'] ?? [];
                if (!self::whenMatches($when, $path)) {
                    continue;
                }
                $urls[] = self::assetUrl($slug, $file);
            }
        }

        return $urls;
    }

    /**
     * 同类型资源按 deps 拓扑排序；deps 指向不存在的文件时只记日志，照样输出自己。
     *
     * @param array<string, array{deps: string[], when: string[], priority: int}> $defs
     * @return string[]
     */
    private static function orderAssets(array $defs, string $slug): array
    {
        $ordered = [];
        $visiting = [];

        $visit = static function (string $file) use (&$visit, &$ordered, &$visiting, $defs, $slug): void {
            if (in_array($file, $ordered, true)) {
                return;
            }
            if (isset($visiting[$file])) {
                error_log('[Plugins] ' . $slug . ' 的资源依赖成环：' . $file);
                return;
            }

            $visiting[$file] = true;
            foreach ($defs[$file]['deps'] ?? [] as $dep) {
                if (isset($defs[$dep])) {
                    $visit($dep);
                } else {
                    error_log('[Plugins] ' . $slug . ' 的 ' . $file . ' 依赖不存在的资源：' . $dep);
                }
            }
            unset($visiting[$file]);
            $ordered[] = $file;
        };

        // 先按 priority 排出访问顺序：同层资源按 priority，依赖总在自己的使用者之前
        $files = array_map('strval', array_keys($defs));
        usort($files, static function (string $a, string $b) use ($defs): int {
            $pa = (int)($defs[$a]['priority'] ?? 10);
            $pb = (int)($defs[$b]['priority'] ?? 10);

            return $pa === $pb ? 0 : $pa <=> $pb;
        });

        foreach ($files as $file) {
            $visit($file);
        }

        return $ordered;
    }

    /**
     * when 是路径通配（`/admin*`、`/w/*`），空数组表示所有页面。
     *
     * @param string[] $patterns
     */
    private static function whenMatches(array $patterns, string $path): bool
    {
        if ($patterns === []) {
            return true;
        }

        foreach ($patterns as $pattern) {
            $regex = '#^' . str_replace('\*', '.*', preg_quote((string)$pattern, '#')) . '$#';
            if (preg_match($regex, $path) === 1) {
                return true;
            }
        }

        return false;
    }

    private static function requestPath(): string
    {
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string)parse_url($uri, PHP_URL_PATH);

        return '/' . trim($path, '/');
    }

    /** 插件注册一个 CLI 命令，用 php bin/nomen plugins <名字> 跑。 */
    public static function command(string $name, callable $handler, string $description = ''): void
    {
        self::$commands[$name] = ['handler' => $handler, 'description' => $description];
    }

    /** @return array<string, array{handler: callable, description: string}> */
    public static function commands(): array
    {
        return self::$commands;
    }

    /**
     * 插件在清单 provides 里声明的、由插件自己触发的钩子。
     *
     * @return array<string, array<string, string>> slug => 钩子名 => 说明
     */
    public static function providedHooks(): array
    {
        return self::$provided;
    }

    /** 由 /plugin-assets/{slug}/{path} 路由调用；只发插件 assets/ 下的白名单类型。 */
    public static function serveAsset(string $slug, string $path): void
    {
        $slug = strtolower(trim($slug));
        if (!preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug) || !in_array($slug, self::enabled(), true)) {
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

        // 静态资源不写 Session Cookie：带上 Set-Cookie 时 Cloudflare 会直接 BYPASS
        // 缓存，每次页面加载都要回源拿 verify.js。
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

    /** 清单里的 requires.Nomen 是否满足当前核心版本；站点健康也用它在后台说明插件为什么没加载 */
    public static function satisfies(string $version, string $constraint): bool
    {
        return self::satisfiesVersion($version, $constraint);
    }

    /** 任意两个版本比较；插件之间的 requires.plugins 也用它。 */
    public static function satisfiesVersion(string $version, string $constraint): bool
    {
        $constraint = trim($constraint);
        if ($constraint === '' || $constraint === '*') {
            return true;
        }

        if (!preg_match('/^(>=|<=|>|<|=|\^|~)?\s*([0-9][0-9A-Za-z.\-]*)$/', $constraint, $m)) {
            return true;
        }

        // quickbuild 的 1.5.0+qb.<日期> 按基础版本比较，否则会被当成预发布版
        $version = (string)preg_replace('/\+.*$/', '', $version);
        $target = (string)preg_replace('/\+.*$/', '', $m[2]);
        $operator = $m[1] !== '' ? $m[1] : '>=';

        if ($operator === '^') {
            // ^1.4.2 → >=1.4.2 <2.0.0；^0.3 → >=0.3 <0.4
            $parts = array_map('intval', explode('.', $target));
            $major = $parts[0] ?? 0;
            $upper = $major > 0 ? ($major + 1) . '.0.0' : '0.' . (($parts[1] ?? 0) + 1) . '.0';

            return version_compare($version, $target, '>=')
                && version_compare($version, $upper, '<');
        }

        if ($operator === '~') {
            // ~1.4.2 → >=1.4.2 <1.5.0
            $parts = array_map('intval', explode('.', $target));
            $upper = ($parts[0] ?? 0) . '.' . (($parts[1] ?? 0) + 1) . '.0';

            return version_compare($version, $target, '>=')
                && version_compare($version, $upper, '<');
        }

        return version_compare($version, $target, $operator);
    }

    private static function registerAutoload(string $slug, array $manifest): void
    {
        static $registered = [];

        if (isset($registered[$slug])) {
            return;
        }
        $registered[$slug] = true;

        foreach ((array)($manifest['autoload'] ?? []) as $prefix => $dir) {
            $base = self::dir() . '/' . $slug . '/' . trim((string)$dir, '/') . '/';
            spl_autoload_register(static function (string $class) use ($prefix, $base): void {
                if (!str_starts_with($class, $prefix)) {
                    return;
                }
                $file = $base . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (file_exists($file)) {
                    require $file;
                }
            });
        }
    }

    /** 给没启用的插件注册 autoload：启用 / 卸载回调要在 boot 之外解析类名。 */
    public static function autoloadFor(string $slug): void
    {
        $manifest = self::all()[$slug] ?? null;
        if ($manifest !== null) {
            self::registerAutoload($slug, $manifest);
        }
    }

    /** 清单 permissions 段：能力 + 默认授权。 */
    private static function registerPermissions(string $slug, array $manifest): void
    {
        foreach ((array)($manifest['permissions'] ?? []) as $ability => $def) {
            $ability = (string)$ability;

            if (!is_array($def)) {
                error_log('[Plugins] ' . $slug . ' 的权限 ' . $ability . ' 必须是对象');
                continue;
            }

            Permissions::register($ability, [
                'label'       => (string)($def['label'] ?? $ability),
                'description' => (string)($def['description'] ?? ''),
            ]);

            $defaults = $def['defaults'] ?? [];
            if (is_array($defaults) && $defaults !== []) {
                Permissions::registerDefaults($slug, [$ability => $defaults]);
            }
        }
    }

    /** 清单 settings 段：交给 PluginSettings 校验、存盘、读值。 */
    private static function registerSettings(string $slug, array $manifest): void
    {
        PluginSettings::register($slug, $manifest['settings'] ?? null);
    }

    /**
     * 清单 assets 段：
     *
     *   "assets": {
     *       "styles":  {"base.css": {}, "admin.css": {"when": ["/admin*"]}},
     *       "scripts": {"app.js": {"deps": ["base.js"], "when": ["/w/*"]}}
     *   }
     *
     * 列表写法 `["base.css"]` 也认。路径相对插件 assets/ 目录。
     */
    private static function registerAssets(string $slug, array $manifest): void
    {
        $raw = $manifest['assets'] ?? null;
        if (!is_array($raw)) {
            return;
        }

        $out = ['styles' => [], 'scripts' => []];
        foreach (['styles', 'scripts'] as $type) {
            $out[$type] = self::normalizeAssets((array)($raw[$type] ?? []), $type, $slug);
        }

        if ($out['styles'] !== [] || $out['scripts'] !== []) {
            self::$assets[$slug] = $out;
        }
    }

    /**
     * @return array<string, array{deps: string[], when: string[], priority: int}>
     */
    private static function normalizeAssets(array $raw, string $type, string $slug): array
    {
        $out = [];
        $expected = $type === 'styles' ? 'css' : 'js';

        foreach ($raw as $key => $value) {
            $file = is_int($key) ? (string)$value : (string)$key;
            $def = is_array($value) ? $value : [];

            $file = ltrim(str_replace('\\', '/', trim($file)), '/');
            if (
                $file === ''
                || str_contains($file, '..')
                || preg_match('#^[A-Za-z0-9._/-]+$#', $file) !== 1
                || strtolower((string)pathinfo($file, PATHINFO_EXTENSION)) !== $expected
            ) {
                error_log('[Plugins] ' . $slug . ' 的 ' . $type . ' 路径不合法：' . $file);
                continue;
            }

            $when = $def['when'] ?? [];
            $out[$file] = [
                'deps'     => array_values(array_filter(
                    array_map('strval', (array)($def['deps'] ?? [])),
                    static fn(string $dep): bool => $dep !== ''
                )),
                'when'     => array_values(array_filter(
                    array_map('strval', is_array($when) ? $when : [$when]),
                    static fn(string $one): bool => $one !== ''
                )),
                'priority' => (int)($def['priority'] ?? 10),
            ];
        }

        return $out;
    }

    /**
     * 清单 schedule 段：任务 id 不写点号就自动加 `<slug>.` 前缀，避免和核心撞名。
     *
     *   "schedule": {"sync": {"every": 600, "label": "Sync", "handler": ["...\\Cron", "sync"]}}
     */
    private static function registerSchedule(string $slug, array $manifest): void
    {
        foreach ((array)($manifest['schedule'] ?? []) as $id => $def) {
            if (!is_array($def)) {
                error_log('[Plugins] ' . $slug . ' 的定时任务 ' . $id . ' 必须是对象');
                continue;
            }

            $handler = $def['handler'] ?? null;
            if (!is_callable($handler)) {
                error_log('[Plugins] ' . $slug . ' 的定时任务 ' . $id . ' 没有可调用的 handler');
                continue;
            }

            $id = (string)$id;
            if (!str_contains($id, '.')) {
                $id = $slug . '.' . $id;
            }

            self::$scheduled[$id] = [
                'id'       => $id,
                'label'    => (string)($def['label'] ?? $id),
                'owner'    => $slug,
                'every'    => (int)($def['every'] ?? 300),
                'daily_at' => isset($def['daily_at']) ? (string)$def['daily_at'] : null,
                'run'      => $handler,
            ];
        }

        if (self::$scheduled !== [] && !self::$scheduleWired) {
            self::$scheduleWired = true;
            Hooks::add(
                'schedule.tasks',
                static fn(array $tasks): array => array_merge($tasks, array_values(self::$scheduled)),
                5,
                'core'
            );
        }
    }

    /** @return array<string, array> 清单声明的定时任务（排错 / CLI 用） */
    public static function scheduledTasks(): array
    {
        return self::$scheduled;
    }

    /**
     * 取清单 lifecycle 段里的回调；没写或不可调用返回 null。
     */
    public static function lifecycleHandler(string $slug, string $event): ?callable
    {
        self::autoloadFor($slug);

        $manifest = self::all()[$slug] ?? [];
        $handler = $manifest['lifecycle'][$event] ?? null;

        return is_callable($handler) ? $handler : null;
    }

    /** config/plugins.php 的绝对路径（生命周期命令要改它）。 */
    public static function configFile(): string
    {
        return dirname(__DIR__) . '/config/plugins.php';
    }

    /**
     * 改写 config/plugins.php 的 enabled 列表。
     *
     * 只替换 `'enabled' => [...]` 这一段，文件里的注释和别的配置原样保留；
     * 改之前留一份 plugins.php.bak，站长手写的改动还能找回来。
     *
     * @param string[] $slugs
     * @return array{ok: bool, message: string}
     */
    public static function setEnabled(array $slugs): array
    {
        $clean = [];
        foreach ($slugs as $slug) {
            $slug = (string)$slug;
            if (preg_match('/^[a-z0-9][a-z0-9-]*$/', $slug) === 1 && !in_array($slug, $clean, true)) {
                $clean[] = $slug;
            }
        }

        $file = self::configFile();
        if (!is_file($file)) {
            return ['ok' => false, 'message' => '找不到 ' . $file];
        }

        $source = (string)file_get_contents($file);
        $replacement = "[\n";
        foreach ($clean as $slug) {
            $replacement .= "        '" . addcslashes($slug, "'\\") . "',\n";
        }
        $replacement .= '    ]';

        $count = 0;
        $updated = preg_replace_callback(
            "~('enabled'\\s*=>\\s*)\\[[^\\]]*\\]~s",
            static fn(array $m): string => $m[1] . $replacement,
            $source,
            1,
            $count
        );

        if ($updated === null || $count !== 1) {
            return ['ok' => false, 'message' => 'config/plugins.php 里找不到 enabled 数组，请手动改'];
        }

        @copy($file, $file . '.bak');

        if (file_put_contents($file, $updated) === false) {
            return ['ok' => false, 'message' => '写不进 ' . $file];
        }

        return ['ok' => true, 'message' => '已更新 ' . $file];
    }

    private static function registerHooks(array $manifest): void
    {
        foreach ((array)($manifest['hooks'] ?? []) as $event => $handlers) {
            foreach (self::normalizeHandlers($handlers) as [$handler, $priority]) {
                if (!is_callable($handler)) {
                    error_log('[Plugins] ' . $manifest['slug'] . ' 的钩子 ' . $event . ' 不可调用');
                    continue;
                }
                Hooks::add((string)$event, $handler, $priority, (string)$manifest['slug']);
            }
        }
    }

    /**
     * 清单里的 nomenCode 段：插件不用改核心，就能注册自己的 {tag} / {function:...} / @指令。
     *
     *   "nomenCode": {
     *       "tags": {"ref": ["Nomen\\Plugin\\Cite\\Refs", "tag"]},
     *       "functions": {"references": ["Nomen\\Plugin\\Cite\\Refs", "list"]},
     *       "directives": {"cite": {"bare": false, "strip": true}}
     *   }
     *
     * 标签回调是 ($inner, $context)，函数回调是 ($args, $context)；返回值规则和
     * NomenCode::registerTag() / registerFunction() 一样。
     */
    public static function registerNomenCode(string $slug, array $manifest): void
    {
        $defs = $manifest['nomenCode'] ?? $manifest['nomencode'] ?? null;
        if (!is_array($defs)) {
            return;
        }

        foreach ((array)($defs['tags'] ?? []) as $name => $handler) {
            if (!is_string($name) || !is_callable($handler)) {
                error_log('[Plugins] ' . $slug . ' 的 NomenCode 标签不可调用：' . (string)$name);
                continue;
            }
            NomenCode::registerTag($name, $handler);
        }

        foreach ((array)($defs['functions'] ?? []) as $name => $handler) {
            if (!is_string($name) || !is_callable($handler)) {
                error_log('[Plugins] ' . $slug . ' 的 NomenCode 函数不可调用：' . (string)$name);
                continue;
            }
            NomenCode::registerFunction($name, $handler);
        }

        foreach ((array)($defs['directives'] ?? []) as $name => $options) {
            if (!is_string($name)) {
                continue;
            }
            NomenCode::registerDirective($name, is_array($options) ? $options : []);
        }
    }

    /**
     * 清单里可以写 ["Class", "method"]，也可以写一组回调；
     * 想调优先级就写 {"handler": ["Class", "method"], "priority": 5}。
     *
     * @return array<int, array{0: callable|array, 1: int}>
     */
    private static function normalizeHandlers(mixed $handlers): array
    {
        if (!is_array($handlers)) {
            return [[$handlers, 10]];
        }

        if (isset($handlers[0]) && is_string($handlers[0])) {
            return [[$handlers, 10]];
        }

        $out = [];
        foreach ($handlers as $item) {
            if (is_array($item) && isset($item['handler'])) {
                $out[] = [$item['handler'], (int)($item['priority'] ?? 10)];
            } else {
                $out[] = [$item, 10];
            }
        }

        return $out;
    }

    /**
     * 插件在清单里用 provides 声明自己会触发的钩子：
     *   {"pages.rendered": "正文渲染完之后"}
     *   {"pages.rendered": {"description": "...", "type": "filter", "args": "html, page"}}
     * 钩子名必须落在自己的 slug 前缀下，避免和核心或别的插件撞名。
     */
    private static function registerProvides(string $slug, array $manifest): void
    {
        foreach ((array)($manifest['provides'] ?? []) as $hook => $description) {
            // 允许写成 {"pages.rendered": "说明"}，也允许直接列 ["pages.rendered"]
            if (is_int($hook)) {
                if (!is_string($description)) {
                    error_log('[Plugins] ' . $slug . ' 的 provides 列表项必须是钩子名');
                    continue;
                }
                $hook = $description;
                $description = '';
            }

            $meta = ['owner' => $slug, 'description' => ''];
            if (is_string($description)) {
                $meta['description'] = $description;
            } elseif (is_array($description)) {
                $meta['description'] = (string)($description['description'] ?? '');
                $meta['type'] = (string)($description['type'] ?? '');
                $meta['args'] = $description['args'] ?? '';
                $meta['since'] = (string)($description['since'] ?? '');
            }

            if (Hooks::define((string)$hook, $meta)) {
                self::$provided[$slug][strtolower(trim((string)$hook))] = $meta['description'];
            }
        }
    }

    private static function registerSpecialPages(array $manifest): void
    {
        foreach ((array)($manifest['specialPages'] ?? []) as $slug => $def) {
            if (!is_array($def)) {
                continue;
            }
            SpecialPages::add((string)$slug, $def);
        }
    }

    private static function registerAdminPages(string $slug, array $manifest): void
    {
        foreach ((array)($manifest['adminPages'] ?? []) as $pageSlug => $def) {
            if (!is_array($def)) {
                continue;
            }
            Admin::page((string)$pageSlug, $def);
        }
    }

    private static function registerMounts(string $slug, array $manifest): void
    {
        foreach ((array)($manifest['mounts'] ?? []) as $id => $def) {
            if (!is_array($def)) {
                continue;
            }
            self::mount($slug, ['id' => (string)$id] + $def);
        }
    }
}
