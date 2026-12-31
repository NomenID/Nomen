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
 * 登录安全策略：预设、站点 config、后台设置三层。
 *
 * 优先级从低到高：内置预设 → config/security.php → site_settings。
 * config 里 locked=true 时跳过 site_settings，后台页面也不能改两步验证。
 */
final class SecurityPolicy
{
    public const MODES = ['off', 'new_device', 'every_login'];

    public const PRESETS = [
        'baseline' => [
            'login_2fa'          => 'off',
            'trust_device_days'  => 90,
            'methods'            => [
                'password'   => true,
                'email_code' => true,
                'totp'       => true,
                'oauth'      => true,
            ],
        ],
        'standard' => [
            'login_2fa'          => 'new_device',
            'trust_device_days'  => 30,
            'methods'            => [
                'password'   => true,
                'email_code' => true,
                'totp'       => true,
                'oauth'      => true,
            ],
        ],
        'strict' => [
            'login_2fa'          => 'every_login',
            'trust_device_days'  => 7,
            'methods'            => [
                'password'   => true,
                'email_code' => true,
                'totp'       => true,
                'oauth'      => true,
            ],
        ],
    ];

    public const DEFAULT_PRESET = 'baseline';

    private const TRUST_DAYS_MIN = 1;
    private const TRUST_DAYS_MAX = 365;

    private static ?array $effective = null;

    /** @return array{login_2fa:string,trust_device_days:int,methods:array<string,bool>} */
    public static function defaults(): array
    {
        return self::PRESETS[self::DEFAULT_PRESET];
    }

    /** @return array<string, mixed> */
    public static function siteConfig(): array
    {
        $file = dirname(__DIR__) . '/config/security.php';
        if (!is_file($file)) {
            return [];
        }

        $raw = require $file;

        return is_array($raw) ? $raw : [];
    }

    /**
     * 把一份站点 config 和 site_settings 解析成最终策略。测试直接调这个，
     * 不依赖数据库和真实配置文件。
     *
     * @param array<string, mixed> $site
     * @param array<string, string> $settings
     * @return array{preset:string,locked:bool,login_2fa:string,trust_device_days:int,methods:array<string,bool>}
     */
    public static function resolve(array $site, array $settings = []): array
    {
        $preset = (string)($site['preset'] ?? self::DEFAULT_PRESET);
        if (!isset(self::PRESETS[$preset])) {
            $preset = self::DEFAULT_PRESET;
        }

        $out = self::PRESETS[$preset];
        $locked = !empty($site['locked']);

        if (isset($site['login_2fa']) && in_array($site['login_2fa'], self::MODES, true)) {
            $out['login_2fa'] = (string)$site['login_2fa'];
        }
        if (isset($site['trust_device_days']) && is_numeric($site['trust_device_days'])) {
            $out['trust_device_days'] = self::clampTrustDays((int)$site['trust_device_days']);
        }

        if (is_array($site['methods'] ?? null)) {
            foreach ($site['methods'] as $key => $value) {
                if (!is_string($key) || (!is_bool($value) && !is_int($value))) {
                    continue;
                }
                if (self::isMethodKey($key)) {
                    $out['methods'][$key] = (bool)$value;
                }
            }
        }

        if (!$locked) {
            $mode = $settings['security.login_2fa'] ?? null;
            if (is_string($mode) && in_array($mode, self::MODES, true)) {
                $out['login_2fa'] = $mode;
            }

            foreach (['password', 'email_code', 'totp'] as $method) {
                $value = $settings['security.2fa_method_' . $method] ?? null;
                if ($value === '0' || $value === '1') {
                    $out['methods'][$method] = $value === '1';
                }
            }
        }

        return [
            'preset'            => $preset,
            'locked'            => $locked,
            'login_2fa'         => (string)$out['login_2fa'],
            'trust_device_days' => (int)$out['trust_device_days'],
            'methods'           => $out['methods'],
        ];
    }

    /** @return array{preset:string,locked:bool,login_2fa:string,trust_device_days:int,methods:array<string,bool>} */
    public static function effective(): array
    {
        if (self::$effective !== null) {
            return self::$effective;
        }

        $settings = [];
        try {
            $settings = Settings::all();
        } catch (\Throwable $e) {
            // 测试环境 / 还没安装：读不到站点设置就按文件默认来
        }

        return self::$effective = self::resolve(self::siteConfig(), $settings);
    }

    public static function mode(): string
    {
        return self::effective()['login_2fa'];
    }

    public static function locked(): bool
    {
        return self::effective()['locked'];
    }

    public static function trustDeviceDays(): int
    {
        return self::effective()['trust_device_days'];
    }

    private static function isMethodKey(string $key): bool
    {
        return in_array($key, ['password', 'email_code', 'totp', 'oauth'], true)
            || str_starts_with($key, 'oauth:');
    }

    public static function clampTrustDays(int $days): int
    {
        return max(self::TRUST_DAYS_MIN, min(self::TRUST_DAYS_MAX, $days));
    }
}
