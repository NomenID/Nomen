<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\Cli;

use Nomen\Src\PluginLifecycle;
use Nomen\Src\PluginMigrator;
use Nomen\Src\PluginSettings;
use Nomen\Src\Plugins;

class Plugin
{
    public static function run(array $args): int
    {
        Plugins::boot();

        $sub = $args[0] ?? 'list';

        if ($sub === 'run') {
            return self::runCommand((string)($args[1] ?? ''));
        }

        // 生命周期命令优先于插件自己的命令：名字撞了以核心为准，避免插件把 enable 抢走
        switch ($sub) {
            case 'enable':
            case 'install':
                return self::lifecycle(PluginLifecycle::enable((string)($args[1] ?? '')));

            case 'disable':
                return self::lifecycle(PluginLifecycle::disable((string)($args[1] ?? '')));

            case 'uninstall':
                return self::lifecycle(PluginLifecycle::uninstall(
                    (string)($args[1] ?? ''),
                    in_array('--purge', $args, true)
                ));

            case 'upgrade':
                return self::lifecycle(PluginLifecycle::upgrade(isset($args[1]) ? (string)$args[1] : null));

            case 'settings':
                return self::settings((string)($args[1] ?? ''), array_slice($args, 2));
        }

        if (isset(Plugins::commands()[$sub])) {
            return self::runCommand($sub);
        }

        return match ($sub) {
            'list'    => self::list(),
            'migrate' => self::migrate($args[1] ?? null),
            default   => self::unknown($sub),
        };
    }

    /** @param array{ok: bool, message: string, details: string[]} $result */
    private static function lifecycle(array $result): int
    {
        foreach ($result['details'] as $line) {
            echo '  ', $line, PHP_EOL;
        }

        if (!$result['ok']) {
            fwrite(STDERR, $result['message'] . PHP_EOL);
            return 1;
        }

        echo $result['message'], PHP_EOL;

        return 0;
    }

    /**
     * php bin/nomen plugins settings <slug>                看 schema + 当前值
     * php bin/nomen plugins settings <slug> key=value ...  写值
     * php bin/nomen plugins settings <slug> --json         机读输出
     */
    private static function settings(string $slug, array $args): int
    {
        if ($slug === '' || !isset(Plugins::all()[$slug])) {
            fwrite(STDERR, '用法：php bin/nomen plugins settings <slug> [key=value ...]' . PHP_EOL);
            return 1;
        }

        if (in_array('--json', $args, true)) {
            echo json_encode(PluginSettings::export($slug), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), PHP_EOL;
            return 0;
        }

        $input = [];
        foreach ($args as $arg) {
            if (!str_contains($arg, '=')) {
                continue;
            }
            [$key, $value] = explode('=', $arg, 2);
            $input[trim($key)] = $value;
        }

        if ($input !== []) {
            $result = PluginSettings::save($slug, $input);
            foreach ($result['errors'] as $error) {
                fwrite(STDERR, '  ' . $error . PHP_EOL);
            }
            if (!$result['ok']) {
                return 1;
            }
            echo '已保存：', implode(', ', $result['saved']), PHP_EOL;
        }

        $export = PluginSettings::export($slug);
        if ($export['schema'] === []) {
            echo $slug . ' 没有在清单里声明 settings。', PHP_EOL;
            return 0;
        }

        echo $slug . ' 的设置（写进 ' . PluginSettings::storageFile($slug) . '）：', PHP_EOL;
        foreach ($export['schema'] as $key => $field) {
            $value = $export['values'][$key] ?? '';
            $shown = is_array($value) ? implode(', ', $value) : (is_bool($value) ? ($value ? 'true' : 'false') : (string)$value);
            printf(
                '  %-20s %-8s %s%s%s',
                $key,
                $field['type'],
                $shown === '' ? '—' : $shown,
                $field['secret'] ? '（secret）' : '',
                PHP_EOL
            );
        }

        return 0;
    }

    private static function list(): int
    {
        $all = Plugins::all();
        $enabled = Plugins::enabled();
        $loaded = Plugins::loaded();

        if ($all === []) {
            echo 'plugins/ 下没有插件。', PHP_EOL;
            return 0;
        }

        foreach ($all as $slug => $manifest) {
            $state = in_array($slug, $enabled, true)
                ? (isset($loaded[$slug]) ? '启用' : '启用但加载失败')
                : '未启用';
            echo sprintf('  %-16s %-8s %s', $slug, (string)($manifest['version'] ?? ''), $state), PHP_EOL;
            if (!empty($manifest['description'])) {
                echo '      ', $manifest['description'], PHP_EOL;
            }
        }

        $commands = Plugins::commands();
        if ($commands !== []) {
            echo PHP_EOL, '插件命令：', PHP_EOL;
            foreach ($commands as $name => $command) {
                echo '  ', $name, '  ', $command['description'], PHP_EOL;
            }
        }

        $provided = Plugins::providedHooks();
        if ($provided !== []) {
            echo PHP_EOL, '插件自己触发的钩子：', PHP_EOL;
            foreach ($provided as $slug => $hooks) {
                foreach ($hooks as $hook => $description) {
                    echo '  ', $hook, $description !== '' ? '  ' . $description : '', PHP_EOL;
                }
            }
        }

        return 0;
    }

    private static function runCommand(string $name): int
    {
        $command = Plugins::commands()[$name] ?? null;
        if ($command === null) {
            fwrite(STDERR, '找不到插件命令：' . $name . PHP_EOL);
            return 1;
        }

        $result = ($command['handler'])();
        if (is_string($result) && $result !== '') {
            echo $result, PHP_EOL;
        } elseif (is_int($result)) {
            echo '完成（' . $result . '）', PHP_EOL;
        }

        return 0;
    }

    private static function migrate(?string $slug): int
    {
        if ($slug !== null && !isset(Plugins::all()[$slug])) {
            fwrite(STDERR, '找不到插件：' . $slug . PHP_EOL);
            return 1;
        }

        $result = PluginMigrator::run($slug);

        if ($result['errors'] !== []) {
            foreach ($result['errors'] as $error) {
                fwrite(STDERR, '  ' . $error . PHP_EOL);
            }
            return 1;
        }

        echo $result['applied'] === 0
            ? '没有待应用的插件迁移。' . PHP_EOL
            : '应用了 ' . $result['applied'] . ' 个插件迁移。' . PHP_EOL;

        return 0;
    }

    private static function unknown(string $sub): int
    {
        fwrite(STDERR, '未知的 plugins 子命令：' . $sub . PHP_EOL);

        return 1;
    }
}
