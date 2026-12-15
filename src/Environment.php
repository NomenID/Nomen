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
 * 运行环境要求与诊断：PHP 版本、必需扩展、disable_functions 禁用函数。
 * bootstrap 预检和报错页共用；不依赖语言包、数据库、会话和其他扩展。
 */
final class Environment
{
    public const MIN_PHP = '8.1.0';
    public const MAX_PHP = '8.6.0';
    public const PHP_RANGE = 'PHP 8.1.X~PHP 8.5.X';
    public const DOCS_URL = 'https://nomenid.org/w/install';
    public const LIFECYCLE_URL = 'https://nomenid.org/w/version-lifecycle';

    /** @var string[] */
    public const REQUIRED_EXTENSIONS = ['pdo', 'openssl', 'mbstring', 'json'];

    /** @var string[] */
    public const RECOMMENDED_EXTENSIONS = ['fileinfo', 'gd', 'curl', 'redis', 'zip'];

    /** 每次请求都会用到、被 disable_functions 禁掉就整站打不开的函数 */
    private const REQUIRED_FUNCTIONS = [
        'random_bytes',
        'password_hash',
        'password_verify',
        'hash_hmac',
        'hash_equals',
        'mb_strlen',
        'mb_substr',
        'json_encode',
        'json_decode',
        'filter_var',
        'session_start',
    ];

    private const FUNCTION_EXTENSION_EXACT = [
        'mime_content_type' => 'fileinfo',
        'gd_info' => 'gd',
    ];

    private const FUNCTION_EXTENSION_PREFIX = [
        'mb_' => 'mbstring',
        'openssl_' => 'openssl',
        'curl_' => 'curl',
        'finfo_' => 'fileinfo',
        'image' => 'gd',
        'sodium_' => 'sodium',
        'xml_' => 'xml',
        'mysqli_' => 'mysqli',
        'zip_' => 'zip',
    ];

    private const CLASS_EXTENSIONS = [
        'ziparchive' => 'zip',
        'finfo' => 'fileinfo',
        'pdo' => 'pdo',
        'redis' => 'redis',
        'domdocument' => 'dom',
        'simplexmlelement' => 'simplexml',
        'sqlite3' => 'sqlite3',
        'intldateformatter' => 'intl',
        'collator' => 'intl',
        'normalizer' => 'intl',
    ];

    public static function supportedPhp(?string $version = null): bool
    {
        $version ??= PHP_VERSION;

        return version_compare($version, self::MIN_PHP, '>=')
            && version_compare($version, self::MAX_PHP, '<');
    }

    /** @return string[] */
    public static function disabledFunctions(?string $raw = null): array
    {
        $raw ??= (string)ini_get('disable_functions');
        $out = [];
        foreach (explode(',', $raw) as $name) {
            $name = strtolower(trim($name));
            if ($name !== '' && !in_array($name, $out, true)) {
                $out[] = $name;
            }
        }

        return $out;
    }

    /**
     * 当前运行环境的问题清单。
     *
     * @return array<int, array<string, string>>
     */
    public static function check(string $root): array
    {
        $issues = [];

        if (!self::supportedPhp()) {
            $issues[] = ['type' => 'php', 'current' => PHP_VERSION, 'required' => self::PHP_RANGE];
        }

        foreach (self::REQUIRED_EXTENSIONS as $ext) {
            if (!extension_loaded($ext)) {
                $issues[] = ['type' => 'extension', 'name' => $ext];
            }
        }

        if (extension_loaded('pdo')) {
            $driver = self::configuredDriver($root);
            if ($driver === 'sqlite') {
                if (!extension_loaded('pdo_sqlite')) {
                    $issues[] = ['type' => 'extension', 'name' => 'pdo_sqlite'];
                }
            } elseif ($driver === 'mysql' || $driver === 'mariadb') {
                if (!extension_loaded('pdo_mysql')) {
                    $issues[] = ['type' => 'extension', 'name' => 'pdo_mysql'];
                }
            } elseif ($driver === '' && !extension_loaded('pdo_mysql') && !extension_loaded('pdo_sqlite')) {
                $issues[] = ['type' => 'extension', 'name' => 'pdo_mysql / pdo_sqlite'];
            }
        }

        $disabled = self::disabledFunctions();
        foreach (self::REQUIRED_FUNCTIONS as $fn) {
            if (in_array(strtolower($fn), $disabled, true)) {
                $issues[] = ['type' => 'disabled_function', 'name' => $fn];
            }
        }

        return self::uniqueIssues($issues);
    }

    /** @return array<int, array<string, string>> */
    public static function diagnose(\Throwable $e): array
    {
        $issues = [];
        $depth = 0;
        for ($cur = $e; $cur !== null && $depth < 5; $cur = $cur->getPrevious(), $depth++) {
            $issues = array_merge($issues, self::diagnoseMessage($cur->getMessage()));
        }

        return self::uniqueIssues($issues);
    }

    /**
     * 从异常 / 致命错误文案里认出环境问题。
     *
     * @param string[]|null $disabled 测试可传；null = 读 ini_get('disable_functions')
     * @param string[]|null $loaded 测试可传；null = extension_loaded()
     * @return array<int, array<string, string>>
     */
    public static function diagnoseMessage(string $message, ?array $disabled = null, ?array $loaded = null): array
    {
        $issues = [];
        $disabled = array_map(static fn($v): string => strtolower((string)$v), $disabled ?? self::disabledFunctions());
        $hasExt = static fn(string $ext): bool => $loaded === null
            ? extension_loaded($ext)
            : in_array($ext, $loaded, true);

        if (preg_match_all('/Call to undefined function ([A-Za-z_\\\\][A-Za-z0-9_\\\\]*)\s*\(\)/i', $message, $m)) {
            foreach (array_unique($m[1]) as $raw) {
                $name = self::shortName($raw);
                $lower = strtolower($name);
                if (in_array($lower, $disabled, true)) {
                    $issues[] = ['type' => 'disabled_function', 'name' => $name];
                    continue;
                }
                $ext = self::extensionForFunction($lower);
                if ($ext !== null && !$hasExt($ext)) {
                    $issues[] = ['type' => 'extension', 'name' => $ext, 'function' => $name];
                    continue;
                }
                if ($loaded === null ? !function_exists($name) : true) {
                    $issues[] = ['type' => 'missing_function', 'name' => $name];
                }
            }
        }

        if (preg_match_all('/Class ["\']([A-Za-z_\\\\][A-Za-z0-9_\\\\]*)["\'] not found/i', $message, $m)) {
            foreach (array_unique($m[1]) as $raw) {
                $name = self::shortName($raw);
                $ext = self::CLASS_EXTENSIONS[strtolower($name)] ?? null;
                if ($ext !== null && !$hasExt($ext)) {
                    $issues[] = ['type' => 'extension', 'name' => $ext, 'class' => $name];
                }
            }
        }

        if (stripos($message, 'could not find driver') !== false) {
            if (!$hasExt('pdo_mysql') && !$hasExt('pdo_sqlite')) {
                $issues[] = ['type' => 'extension', 'name' => 'pdo_mysql / pdo_sqlite'];
            } else {
                $issues[] = ['type' => 'database_driver'];
            }
        }

        return self::uniqueIssues($issues);
    }

    private static function configuredDriver(string $root): string
    {
        $driver = strtolower(trim((string)\Nomen\Src\Env::get('DB_DRIVER')));
        if ($driver !== '') {
            return $driver;
        }

        $file = rtrim($root, '/\\') . '/config/installed.php';
        if (is_file($file)) {
            try {
                $data = require $file;
                if (is_array($data)) {
                    return strtolower(trim((string)($data['db']['driver'] ?? '')));
                }
            } catch (\Throwable) {
            }
        }

        return '';
    }

    private static function extensionForFunction(string $lower): ?string
    {
        if (isset(self::FUNCTION_EXTENSION_EXACT[$lower])) {
            return self::FUNCTION_EXTENSION_EXACT[$lower];
        }
        foreach (self::FUNCTION_EXTENSION_PREFIX as $prefix => $ext) {
            if (str_starts_with($lower, $prefix)) {
                return $ext;
            }
        }

        return null;
    }

    private static function shortName(string $name): string
    {
        $pos = strrpos($name, '\\');

        return $pos === false ? $name : substr($name, $pos + 1);
    }

    /**
     * @param array<int, array<string, string>> $issues
     * @return array<int, array<string, string>>
     */
    private static function uniqueIssues(array $issues): array
    {
        $seen = [];
        $out = [];
        foreach ($issues as $issue) {
            $key = json_encode($issue);
            if ($key === false || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $out[] = $issue;
        }

        return $out;
    }
}
