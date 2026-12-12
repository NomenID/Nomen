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
 * 出站上报。安装完成和升级完成各报一次站点主机名、当前版本和事件类型。
 * 上报放在响应之后执行，Web 请求不会等它；本机、内网和保留地址不发。
 */
final class Report
{
    private const DEFAULT_ENDPOINT = 'https://nomenid.org/official-api/install';

    private static ?array $config = null;

    /** 安装完成：地址由安装器传入。 */
    public static function install(string $baseUrl): void
    {
        self::send('install', $baseUrl);
    }

    /** 升级完成：地址取站点的 base_url。 */
    public static function upgrade(): void
    {
        self::send('upgrade', (string)Brand::get('base_url', ''));
    }

    private static function send(string $event, string $baseUrl): void
    {
        try {
            $config = self::config();
            if (!$config['enabled'] || $config['endpoint'] === '' || !function_exists('curl_init')) {
                return;
            }

            $host = self::siteHost($baseUrl);
            $version = self::version();
            if ($host === null || $version === '') {
                return;
            }

            $payload = json_encode([
                'site'    => $host,
                'version' => $version,
                'event'   => $event,
            ], JSON_UNESCAPED_SLASHES);
            if ($payload === false) {
                return;
            }

            self::afterResponse(static function () use ($config, $payload, $version): void {
                self::post($config['endpoint'], $payload, $version);
            });
        } catch (\Throwable $e) {
            // 上报失败不影响安装
        }
    }

    /** 从 base_url 取主机名；本机、内网和保留地址返回 null。 */
    public static function siteHost(string $baseUrl): ?string
    {
        $host = parse_url($baseUrl, PHP_URL_HOST);
        if (!is_string($host) || $host === '') {
            return null;
        }

        $host = mb_strtolower(trim($host), 'UTF-8');
        $host = rtrim(trim($host, '[]'), '.');

        return self::publicHost($host);
    }

    /** 响应发完之后再跑；FPM 下用 fastcgi_finish_request 先断开客户端。 */
    private static function afterResponse(callable $task): void
    {
        register_shutdown_function(static function () use ($task): void {
            @ignore_user_abort(true);

            if (function_exists('fastcgi_finish_request')) {
                @fastcgi_finish_request();
            }

            try {
                $task();
            } catch (\Throwable $e) {
                // 出站上报失败不影响任何请求
            }
        });
    }

    private static function post(string $endpoint, string $payload, string $version): void
    {
        $ch = curl_init($endpoint);
        if ($ch === false) {
            return;
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Expect:'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_NOSIGNAL       => true,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_USERAGENT      => 'Nomen-Report/' . $version,
        ]);
        @curl_exec($ch);
        curl_close($ch);
    }

    private static function publicHost(string $host): ?string
    {
        if ($host === '' || mb_strlen($host, 'UTF-8') > 253) {
            return null;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return self::publicIp($host) ? $host : null;
        }

        if (!str_contains($host, '.')
            || preg_match('/^[\p{L}\p{N}]([\p{L}\p{N}-]*[\p{L}\p{N}])?(\.[\p{L}\p{N}]([\p{L}\p{N}-]*[\p{L}\p{N}])?)+$/u', $host) !== 1) {
            return null;
        }

        foreach (explode('.', $host) as $label) {
            if (mb_strlen($label, 'UTF-8') > 63) {
                return null;
            }
        }

        foreach (['localhost', 'local', 'localdomain', 'internal', 'intranet', 'lan', 'home', 'test', 'example', 'invalid'] as $suffix) {
            if ($host === $suffix || str_ends_with($host, '.' . $suffix)) {
                return null;
            }
        }

        return $host;
    }

    private static function publicIp(string $ip): bool
    {
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            return false;
        }

        $packed = @inet_pton($ip);
        if ($packed === false) {
            return false;
        }

        if (strlen($packed) === 4) {
            // PHP 的保留段判断没盖住 100.64/10、192.0.0/24、198.18/15 和三个文档地址段
            if ((ord($packed[0]) === 100 && (ord($packed[1]) & 0xc0) === 64)
                || str_starts_with($packed, "\xc0\x00\x00")
                || (ord($packed[0]) === 198 && (ord($packed[1]) & 0xfe) === 18)
                || str_starts_with($packed, "\xc0\x00\x02")
                || str_starts_with($packed, "\xc6\x33\x64")
                || str_starts_with($packed, "\xcb\x00\x71")) {
                return false;
            }
        } elseif (str_starts_with($packed, "\x20\x01\x0d\xb8")) {
            // 2001:db8::/32
            return false;
        }

        return true;
    }

    /** @return array{enabled: bool, endpoint: string} */
    private static function config(): array
    {
        if (self::$config !== null) {
            return self::$config;
        }

        $file = dirname(__DIR__) . '/config/report.php';
        $loaded = [];
        if (is_file($file)) {
            try {
                $value = require $file;
                $loaded = is_array($value) ? $value : [];
            } catch (\Throwable $e) {
                $loaded = [];
            }
        }

        // 配置里不写 enabled 就是开；要关显式写 false
        $enabled = !array_key_exists('enabled', $loaded) || (bool)$loaded['enabled'];
        $endpoint = trim((string)($loaded['endpoint'] ?? self::DEFAULT_ENDPOINT));
        $scheme = strtolower((string)parse_url($endpoint, PHP_URL_SCHEME));
        if (!in_array($scheme, ['http', 'https'], true) || parse_url($endpoint, PHP_URL_HOST) === null) {
            $endpoint = '';
        }

        return self::$config = [
            'enabled'  => $enabled,
            'endpoint' => $endpoint,
        ];
    }

    private static function version(): string
    {
        $file = dirname(__DIR__) . '/config/app.php';
        if (!is_file($file)) {
            return '';
        }

        try {
            $config = require $file;
        } catch (\Throwable $e) {
            return '';
        }

        return is_array($config) ? trim((string)($config['version'] ?? '')) : '';
    }
}
