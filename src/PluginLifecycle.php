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
 * 插件的启用 / 停用 / 卸载 / 升级。
 *
 * 以前只有「config/plugins.php 里加一行」，没有地方放「装的时候建初始数据、卸的时候清配置」，
 * 插件只能在每次请求里自己判断。
 *
 * 状态存在 config/plugins/state.json，跟着站点走、不进插件目录，升级插件不会丢。
 * 这个文件只在 CLI / 后台操作时读写，正常请求不碰它。
 */
final class PluginLifecycle
{
    /**
     * 启用：先跑迁移，再调 install（第一次）和 enable，最后写 enabled 列表。
     *
     * @return array{ok: bool, message: string, details: string[]}
     */
    public static function enable(string $slug): array
    {
        $manifest = Plugins::all()[$slug] ?? null;
        if ($manifest === null) {
            return self::fail('找不到插件：' . $slug);
        }

        if (in_array($slug, Plugins::enabled(), true)) {
            return ['ok' => true, 'message' => $slug . ' 已经是启用状态', 'details' => []];
        }

        $blocked = self::requirements($slug, $manifest);
        if ($blocked !== '') {
            return self::fail($slug . ' 不能启用：' . $blocked);
        }

        if (!self::configWritable()) {
            return self::fail('config/plugins.php 不可写，先用 web 用户或 root 改权限');
        }

        Plugins::autoloadFor($slug);

        $details = [];
        $state = self::state();
        $firstTime = !isset($state[$slug]['installed_version']);

        try {
            $migrated = PluginMigrator::run($slug);
        } catch (\Throwable $e) {
            return self::fail('迁移失败：' . $e->getMessage());
        }

        if ($migrated['errors'] !== []) {
            return self::fail('迁移失败：' . implode('；', $migrated['errors']));
        }
        if ($migrated['applied'] > 0) {
            $details[] = '应用了 ' . $migrated['applied'] . ' 个迁移';
        }

        if ($firstTime) {
            $result = self::call($slug, 'install', [false]);
            if ($result !== null) {
                return self::fail('install 回调失败：' . $result);
            }

            Hooks::run('plugin.installed', [$slug, $manifest]);
        }

        $result = self::call($slug, 'enable', [$firstTime]);
        if ($result !== null) {
            return self::fail('enable 回调失败：' . $result);
        }

        $enabled = Plugins::enabled();
        if (!in_array($slug, $enabled, true)) {
            $enabled[] = $slug;
        }

        $written = Plugins::setEnabled($enabled);
        if (!$written['ok']) {
            return self::fail($written['message']);
        }

        $state[$slug] = array_replace($state[$slug] ?? [], [
            'installed_version' => (string)($manifest['version'] ?? ''),
            'installed_at'      => $state[$slug]['installed_at'] ?? Time::now(),
            'enabled_at'        => Time::now(),
        ]);
        self::saveState($state);

        Hooks::run('plugin.enabled', [$slug, $manifest, $firstTime]);

        return [
            'ok'      => true,
            'message' => $slug . ' 已启用',
            'details' => $details,
        ];
    }

    /** 停用：调 disable 回调、从 enabled 列表里摘掉；数据与设置都留着。 */
    public static function disable(string $slug): array
    {
        if (!isset(Plugins::all()[$slug])) {
            return self::fail('找不到插件：' . $slug);
        }
        if (!in_array($slug, Plugins::enabled(), true)) {
            return ['ok' => true, 'message' => $slug . ' 本来就没启用', 'details' => []];
        }

        if (!self::configWritable()) {
            return self::fail('config/plugins.php 不可写，先用 web 用户或 root 改权限');
        }

        Plugins::autoloadFor($slug);

        $result = self::call($slug, 'disable', []);
        if ($result !== null) {
            return self::fail('disable 回调失败：' . $result);
        }

        $enabled = array_values(array_filter(
            Plugins::enabled(),
            static fn(string $one): bool => $one !== $slug
        ));

        $written = Plugins::setEnabled($enabled);
        if (!$written['ok']) {
            return self::fail($written['message']);
        }

        $state = self::state();
        if (isset($state[$slug])) {
            $state[$slug]['disabled_at'] = Time::now();
            self::saveState($state);
        }

        Hooks::run('plugin.disabled', [$slug, Plugins::all()[$slug]]);

        return ['ok' => true, 'message' => $slug . ' 已停用', 'details' => []];
    }

    /**
     * 卸载：必须先停用。默认只删代码、保留设置和数据；$purge 才清本站配置文件。
     * 数据表一律不自动删 —— 误点一次不该把几年的数据带走。
     *
     * @return array{ok: bool, message: string, details: string[]}
     */
    public static function uninstall(string $slug, bool $purge = false): array
    {
        if (!isset(Plugins::all()[$slug])) {
            return self::fail('找不到插件：' . $slug);
        }
        if (in_array($slug, Plugins::enabled(), true)) {
            return self::fail('先停用再卸载：php bin/nomen plugins disable ' . $slug);
        }

        Plugins::autoloadFor($slug);

        $result = self::call($slug, 'uninstall', [$purge]);
        if ($result !== null) {
            return self::fail('uninstall 回调失败：' . $result);
        }

        $details = [];

        if ($purge) {
            foreach (['config/plugins/' . $slug . '.json', PluginSettings::storageFile($slug)] as $relative) {
                $file = dirname(__DIR__) . '/' . $relative;
                if (is_file($file) && @unlink($file)) {
                    $details[] = '删除 ' . $relative;
                }
            }

            $state = self::state();
            unset($state[$slug]);
            self::saveState($state);
        }

        Hooks::run('plugin.uninstalled', [$slug, $purge]);

        return [
            'ok'      => true,
            'message' => $slug . ' 已卸载' . ($purge ? '（配置已清）' : '（设置和数据保留）'),
            'details' => $details,
        ];
    }

    /**
     * 升级：版本号变了就跑迁移、调 upgrade($from, $to)。可以只升一个，也可以全升。
     *
     * @return array{ok: bool, message: string, details: string[]}
     */
    public static function upgrade(?string $only = null): array
    {
        $slugs = $only !== null ? [$only] : Plugins::enabled();
        $details = [];
        $failed = [];

        foreach ($slugs as $slug) {
            $slug = (string)$slug;
            $manifest = Plugins::all()[$slug] ?? null;
            if ($manifest === null) {
                $failed[] = $slug . '：找不到插件';
                continue;
            }

            $from = (string)(self::state()[$slug]['installed_version'] ?? '');
            $to = (string)($manifest['version'] ?? '');

            if ($from !== '' && version_compare($from, $to, '>=')) {
                continue;
            }

            Plugins::autoloadFor($slug);

            try {
                $migrated = PluginMigrator::run($slug);
            } catch (\Throwable $e) {
                $failed[] = $slug . '：迁移失败 ' . $e->getMessage();
                continue;
            }

            if ($migrated['errors'] !== []) {
                $failed[] = $slug . '：迁移失败 ' . implode('；', $migrated['errors']);
                continue;
            }

            $result = self::call($slug, 'upgrade', [$from, $to]);
            if ($result !== null) {
                $failed[] = $slug . '：upgrade 回调失败 ' . $result;
                continue;
            }

            $state = self::state();
            $state[$slug] = array_replace($state[$slug] ?? [], [
                'installed_version' => $to,
                'upgraded_at'       => Time::now(),
            ]);
            self::saveState($state);

            Hooks::run('plugin.upgraded', [$slug, $from, $to, $manifest]);
            $details[] = $slug . '：' . ($from === '' ? '记录版本 ' : $from . ' → ') . $to;
        }

        if ($failed !== []) {
            return ['ok' => false, 'message' => '部分插件升级失败', 'details' => array_merge($details, $failed)];
        }

        return [
            'ok'      => true,
            'message' => $details === [] ? '没有需要升级的插件' : '升级完成',
            'details' => $details,
        ];
    }

    /** @return array{installed_version: string, installed_at?: string, enabled_at?: string}|null */
    public static function info(string $slug): ?array
    {
        $state = self::state();

        return $state[$slug] ?? null;
    }

    /** @return array<string, array> */
    public static function state(): array
    {
        $file = self::stateFile();
        if (!is_file($file)) {
            return [];
        }

        $data = json_decode((string)file_get_contents($file), true);

        return is_array($data) ? $data : [];
    }

    // =============== 内部 ===============

    private static function stateFile(): string
    {
        return dirname(__DIR__) . '/config/plugins/state.json';
    }

    /** @param array<string, array> $state */
    private static function saveState(array $state): void
    {
        $file = self::stateFile();
        $dir = dirname($file);
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            return;
        }

        $json = json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return;
        }

        file_put_contents($file, $json . "\n");
        @chmod($file, 0600);
    }

    /**
     * 调清单里的生命周期回调；成功返回 null，失败返回错误文字。
     */
    private static function call(string $slug, string $event, array $args): ?string
    {
        $handler = Plugins::lifecycleHandler($slug, $event);
        if ($handler === null) {
            return null;
        }

        try {
            $handler(...$args);
        } catch (\Throwable $e) {
            error_log('[Plugins] ' . $slug . ' 的 ' . $event . ' 回调出错：' . $e->getMessage());

            return $e->getMessage();
        }

        return null;
    }

    private static function configWritable(): bool
    {
        $file = Plugins::configFile();

        return is_file($file) && is_writable($file);
    }

    /** 启用前的硬性检查；返回空字符串表示通过。 */
    private static function requirements(string $slug, array $manifest): string
    {
        $coreVersion = (string)((require dirname(__DIR__) . '/config/app.php')['version'] ?? '0');
        $need = (string)($manifest['requires']['Nomen'] ?? '');

        if ($need !== '' && !Plugins::satisfies($coreVersion, $need)) {
            return '要求 Nomen ' . $need . '，当前 ' . $coreVersion;
        }

        $missing = array_filter(
            (array)($manifest['requires']['php'] ?? []),
            static fn(string $ext): bool => !extension_loaded($ext)
        );
        if ($missing !== []) {
            return '缺 PHP 扩展 ' . implode(', ', $missing);
        }

        foreach (Plugins::pluginRequirements($slug) as $dep => $constraint) {
            $depManifest = Plugins::all()[$dep] ?? null;
            if ($depManifest === null) {
                return '依赖的插件 ' . $dep . ' 没安装';
            }
            if (!in_array($dep, Plugins::enabled(), true)) {
                return '依赖的插件 ' . $dep . ' 没启用';
            }
            if (!Plugins::satisfiesVersion((string)($depManifest['version'] ?? '0'), $constraint)) {
                return '依赖的插件 ' . $dep . ' 版本不满足 ' . $constraint;
            }
        }

        return '';
    }

    /** @return array{ok: false, message: string, details: string[]} */
    private static function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message, 'details' => []];
    }
}
