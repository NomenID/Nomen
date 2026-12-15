<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src\Cli;

use Nomen\Src\Brand;
use Nomen\Src\Database;
use Nomen\Src\Password;
use Nomen\Src\UpdateConfig;
use Nomen\Src\UpdateTrust;

/**
 * 装完 / 搬家 / 升完级之后跑一遍：把「网站打不开但日志里看不出所以然」的那些前提逐条查掉。
 * 只读，不改任何东西。
 */
class Doctor
{
    private static int $warnings = 0;
    private static int $failures = 0;

    public static function run(array $args): int
    {
        $root = dirname(__DIR__, 2);

        echo 'Nomen 自检', PHP_EOL, PHP_EOL;

        self::check('PHP 版本', \Nomen\Src\Environment::supportedPhp(), PHP_VERSION . '（支持 ' . \Nomen\Src\Environment::PHP_RANGE . '）', true);

        foreach (\Nomen\Src\Environment::REQUIRED_EXTENSIONS as $ext) {
            self::check('扩展 ' . $ext, extension_loaded($ext), extension_loaded($ext) ? '已加载' : '缺失');
        }

        $driver = strtolower((string)\Nomen\Src\Env::get('DB_DRIVER'));
        $installed = is_file($root . '/config/installed.php') ? require $root . '/config/installed.php' : [];
        $driver = $driver !== '' ? $driver : strtolower((string)($installed['db']['driver'] ?? 'mysql'));
        $pdoExt = $driver === 'sqlite' ? 'pdo_sqlite' : 'pdo_mysql';
        self::check('扩展 ' . $pdoExt, extension_loaded($pdoExt), extension_loaded($pdoExt) ? '已加载' : '缺失（数据库要用）');

        self::check('扩展 gd', extension_loaded('gd'), extension_loaded('gd') ? '已加载' : '没装（头像上传会降级成链接）', false);
        self::check('扩展 fileinfo', extension_loaded('fileinfo'), extension_loaded('fileinfo') ? '已加载' : '没装（上传按扩展名判断）', false);
        self::check('扩展 redis', extension_loaded('redis'), extension_loaded('redis') ? '已加载' : '没装（限流与会话清理会降级）', false);

        $configReady = is_file($root . '/config/installed.php') || is_file($root . '/.env');
        self::check('安装状态', $configReady, $configReady ? '已安装' : '还没装：先跑 php bin/nomen install');

        $writable = [
            'data/' => $root . '/data',
            'public/assets/avatars/' => $root . '/public/assets/avatars',
            'public/assets/recovery/' => $root . '/public/assets/recovery',
            'public/assets/develops/' => $root . '/public/assets/develops',
        ];
        foreach ($writable as $label => $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            self::check('可写 ' . $label, is_dir($dir) && is_writable($dir), is_dir($dir) ? (is_writable($dir) ? '可写' : '不可写') : '目录不存在');
        }

        $pepper = (string)(\Nomen\Src\Env::get('APP_PEPPER') ?: ($installed['pepper'] ?? ''));
        self::check('APP_PEPPER', $pepper !== '' && !str_starts_with($pepper, 'change-me-to'), $pepper === '' ? '没配置' : '已配置');

        try {
            $password = Password::describe();
            $detail = $password['algorithm'];
            if ($password['degraded'] === 'no-argon2') {
                $detail .= '（PHP 没有 Argon2，已自动降级）';
            } elseif ($password['degraded'] === 'low-memory') {
                $detail .= '（memory_limit 放不下 Argon2，已自动降级）';
            } elseif ($password['degraded'] === 'invalid-config') {
                $detail .= '（config/passwords.php 有无效值，已用默认）';
            }

            $problem = Password::problem();
            if ($problem !== null) {
                self::check('密码哈希', false, $problem);
            } elseif ($password['degraded'] !== null) {
                self::check('密码哈希', false, $detail, false);
            } else {
                self::check('密码哈希', true, $detail);
            }
        } catch (\Throwable $e) {
            self::check('密码哈希', false, $e->getMessage());
        }

        $baseUrl = (string)Brand::get('base_url', '');
        $looksLocal = $baseUrl === '' || str_contains($baseUrl, 'localhost') || str_contains($baseUrl, '127.0.0.1');
        self::check('站点地址', $baseUrl !== '' && !$looksLocal, $baseUrl === '' ? '没配置' : $baseUrl, false);

        // 签名和数据库无关，没装好也该看得到
        self::checkUpdateTrust();

        if ($configReady) {
            self::database($root, $installed);
        }

        echo PHP_EOL;
        if (self::$failures > 0) {
            echo self::$failures, ' 项没通过', self::$warnings > 0 ? '，' . self::$warnings . ' 项提醒' : '', '。', PHP_EOL;
            return 1;
        }
        echo '全部通过', self::$warnings > 0 ? '（' . self::$warnings . ' 项提醒）' : '', '。', PHP_EOL;
        return 0;
    }

    private static function database(string $root, array $installed): void
    {
        $config = require $root . '/config/app.php';

        try {
            $pdo = Database::connect($config['db']);
            $pdo->query('SELECT 1');
        } catch (\Throwable $e) {
            self::check('数据库连接', false, $e->getMessage());
            return;
        }

        $driver = $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
        $version = $pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);
        self::check('数据库连接', true, $driver . ' ' . $version);

        try {
            $done = $pdo->query('SELECT filename FROM schema_migrations')->fetchAll(\PDO::FETCH_COLUMN);
        } catch (\Throwable $e) {
            self::check('迁移记录', false, 'schema_migrations 表不存在，跑 php bin/nomen upgrade');
            return;
        }

        $files = glob($root . '/database/migrations/*.sql') ?: [];
        $pending = [];
        foreach ($files as $file) {
            $name = basename($file);
            $legacy = (string)preg_replace('/\.(mysql|sqlite)\.sql$/', '.sql', $name);
            if (!in_array($name, $done, true) && !in_array($legacy, $done, true)) {
                $pending[] = $name;
            }
        }

        $pendingCount = count(array_filter($pending, static function (string $name) use ($driver): bool {
            return str_ends_with($name, '.' . ($driver === 'sqlite' ? 'sqlite' : 'mysql') . '.sql');
        }));

        self::check('待应用迁移', $pendingCount === 0, $pendingCount === 0 ? '没有' : $pendingCount . ' 个：php bin/nomen upgrade');
    }

    /** 更新包签名：扩展在不在、有没有配公钥、验签是不是开着 */
    private static function checkUpdateTrust(): void
    {
        $required = (bool)UpdateConfig::get('verify_signature', true);
        $keys = UpdateTrust::keys();

        if (!UpdateTrust::available()) {
            self::check('更新包签名', false, 'PHP 没有 sodium 扩展，配了公钥也验不了', false);

            return;
        }

        if (!$required) {
            self::check('更新包签名', true, '已在 config/autoupdate.php 关掉，只看 SHA-256', false);

            return;
        }

        if ($keys === []) {
            self::check('更新包签名', false, '没配公钥，更新时会跳过验签（见 config/autoupdate.php 的 trusted_keys）', false);

            return;
        }

        self::check('更新包签名', true, '公钥 ' . implode(', ', array_keys($keys)));
    }

    private static function check(string $label, bool $ok, string $detail, bool $fatal = true): void
    {
        if ($ok) {
            echo '  [ OK ] ', $label, $detail !== '' ? ' — ' . $detail : '', PHP_EOL;
            return;
        }

        if ($fatal) {
            self::$failures++;
            echo '  [FAIL] ', $label, ' — ', $detail, PHP_EOL;
        } else {
            self::$warnings++;
            echo '  [WARN] ', $label, ' — ', $detail, PHP_EOL;
        }
    }
}