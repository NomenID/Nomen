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
 * 注册策略：注册时允许哪些方式、新账号至少要有几种主登录方式、邮箱是否必填、
 * 跳过邮箱前是否确认、特权账号是否必须绑定已验证邮箱、第三方给的邮箱信到什么程度。
 *
 * 默认值在 config/registration.php（站点私有，升级保留）；后台「设置」页保存的值
 * 存在 site_settings 的 registration.*，优先于文件默认值。
 */
final class Registration
{
    /** 主登录方式：算 min_methods 的只有这几项；TOTP 和恢复码不算。 */
    public const PRIMARY_METHODS = ['password', 'email', 'oauth'];

    /** 第三方邮箱信任级别 */
    public const TRUST_EMAIL = ['never', 'verified', 'full'];

    /** 注册表单里现在最多能同时准备好的主方式：密码 + 邮箱。 */
    public const MIN_METHODS_MAX = 2;

    /** @return array{email_required:bool,email_optional_confirm:bool,email_required_for_privileged:bool,min_methods:int,methods:array<string,bool>,trust_oauth_email:string} */
    public static function defaults(): array
    {
        return [
            'email_required'                  => true,
            'email_optional_confirm'          => true,
            'email_required_for_privileged'   => true,
            'min_methods'                     => 1,
            'methods'                         => ['password' => true, 'email' => true, 'oauth' => true],
            'trust_oauth_email'               => 'never',
        ];
    }

    /** @return array{email_required:bool,email_optional_confirm:bool,email_required_for_privileged:bool,min_methods:int,methods:array<string,bool>,trust_oauth_email:string} */
    public static function config(): array
    {
        $config = self::defaults();

        $file = dirname(__DIR__) . '/config/registration.php';
        if (is_file($file)) {
            $raw = require $file;
            if (is_array($raw)) {
                $config = self::merge($config, $raw);
            }
        }

        // 后台保存过的值优先；没有保存就沿用文件 / 内置默认
        try {
            $overrides = [
                'email_required'                => Settings::get('registration.email_required'),
                'email_optional_confirm'        => Settings::get('registration.email_optional_confirm'),
                'email_required_for_privileged' => Settings::get('registration.email_required_for_privileged'),
                'min_methods'                   => Settings::get('registration.min_methods'),
                'trust_oauth_email'             => Settings::get('registration.trust_oauth_email'),
                'method_password'               => Settings::get('registration.method_password'),
                'method_email'                  => Settings::get('registration.method_email'),
                'method_oauth'                  => Settings::get('registration.method_oauth'),
            ];
            $config = self::applyOverrides($config, $overrides);
        } catch (\Throwable $e) {
            // 测试环境 / 还没安装：读不到站点设置就按文件默认来
        }

        return $config;
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed> $raw
     * @return array{email_required:bool,email_optional_confirm:bool,email_required_for_privileged:bool,min_methods:int,methods:array<string,bool>,trust_oauth_email:string}
     */
    private static function merge(array $config, array $raw): array
    {
        if (array_key_exists('email_required', $raw)) {
            $config['email_required'] = (bool)$raw['email_required'];
        }
        if (array_key_exists('email_optional_confirm', $raw)) {
            $config['email_optional_confirm'] = (bool)$raw['email_optional_confirm'];
        }
        if (array_key_exists('email_required_for_privileged', $raw)) {
            $config['email_required_for_privileged'] = (bool)$raw['email_required_for_privileged'];
        }
        if (array_key_exists('min_methods', $raw)) {
            $config['min_methods'] = self::normalizeMin($raw['min_methods']);
        }
        if (is_array($raw['methods'] ?? null)) {
            foreach (self::PRIMARY_METHODS as $method) {
                if (array_key_exists($method, $raw['methods'])) {
                    $config['methods'][$method] = (bool)$raw['methods'][$method];
                }
            }
        }
        if (array_key_exists('trust_oauth_email', $raw)) {
            $config['trust_oauth_email'] = self::normalizeTrust($raw['trust_oauth_email']);
        }

        return $config;
    }

    /**
     * @param array<string, mixed> $overrides
     * @return array{email_required:bool,email_optional_confirm:bool,email_required_for_privileged:bool,min_methods:int,methods:array<string,bool>,trust_oauth_email:string}
     */
    private static function applyOverrides(array $config, array $overrides): array
    {
        if (($overrides['email_required'] ?? null) !== null) {
            $config['email_required'] = (string)$overrides['email_required'] === '1';
        }
        if (($overrides['email_optional_confirm'] ?? null) !== null) {
            $config['email_optional_confirm'] = (string)$overrides['email_optional_confirm'] === '1';
        }
        if (($overrides['email_required_for_privileged'] ?? null) !== null) {
            $config['email_required_for_privileged'] = (string)$overrides['email_required_for_privileged'] === '1';
        }
        if (($overrides['min_methods'] ?? null) !== null) {
            $config['min_methods'] = self::normalizeMin($overrides['min_methods']);
        }
        if (($overrides['trust_oauth_email'] ?? null) !== null) {
            $config['trust_oauth_email'] = self::normalizeTrust($overrides['trust_oauth_email']);
        }
        foreach (self::PRIMARY_METHODS as $method) {
            $value = $overrides['method_' . $method] ?? null;
            if ($value !== null) {
                $config['methods'][$method] = (string)$value === '1';
            }
        }

        return $config;
    }

    public static function normalizeMin(mixed $value): int
    {
        if (!is_numeric($value)) {
            return 1;
        }

        return max(1, min(self::MIN_METHODS_MAX, (int)$value));
    }

    public static function normalizeTrust(mixed $value): string
    {
        $value = (string)$value;

        return in_array($value, self::TRUST_EMAIL, true) ? $value : 'never';
    }

    /** 按站点的信任级别，决定要不要把第三方报来的邮箱当已验证（也用于按邮箱自动关联） */
    public static function trustsProviderEmail(string $trust, bool $providerVerified, bool $hasEmail): bool
    {
        if (!$hasEmail) {
            return false;
        }

        return match ($trust) {
            'full'     => true,
            'verified' => $providerVerified,
            default    => false,
        };
    }

    public static function emailRequired(): bool
    {
        return (bool)self::config()['email_required'];
    }

    public static function emailOptionalConfirm(): bool
    {
        return (bool)self::config()['email_optional_confirm'];
    }

    public static function emailRequiredForPrivileged(): bool
    {
        return (bool)self::config()['email_required_for_privileged'];
    }

    public static function minMethods(): int
    {
        return (int)self::config()['min_methods'];
    }

    public static function trustOauthEmail(): string
    {
        return (string)self::config()['trust_oauth_email'];
    }

    /** 后台勾选的注册方式（是否允许在注册时用这种方式） */
    public static function methodConfigured(string $method): bool
    {
        if (!in_array($method, self::PRIMARY_METHODS, true)) {
            return false;
        }

        return !empty(self::config()['methods'][$method]);
    }

    /**
     * 站点当前具备这种登录方式的能力：对应的登录总开关开着，
     * 邮箱要能发信，第三方要至少有一个启用的提供方。
     */
    public static function capable(string $method): bool
    {
        return match ($method) {
            'password' => LoginMethods::on('password'),
            // 邮箱只有在验证码真能发出去时才算一种主登录方式
            'email'    => LoginMethods::on('email_code') && Email::isConfigured(),
            'oauth'    => LoginMethods::on('oauth') && IdentityProviders::all(true) !== [],
            default    => false,
        };
    }

    /** 注册时实际可用的方式 = 后台允许 且 站点具备 */
    public static function allowed(string $method): bool
    {
        return self::methodConfigured($method) && self::capable($method);
    }

    /** @return array<string, bool> */
    public static function methods(): array
    {
        $out = [];
        foreach (self::PRIMARY_METHODS as $method) {
            $out[$method] = self::allowed($method);
        }

        return $out;
    }

    /** 当前还有没有任何一条路可以注册 */
    public static function anyWay(): bool
    {
        foreach (self::PRIMARY_METHODS as $method) {
            if (self::allowed($method)) {
                return true;
            }
        }

        return false;
    }

    /**
     * 主登录方式数量（调用方传 ['password' => bool, 'email' => bool, 'oauth' => bool]）。
     * 只数 PRIMARY_METHODS 里的键，TOTP / 恢复码等不计。
     *
     * @param array<string, mixed> $chosen
     */
    public static function primaryCount(array $chosen): int
    {
        $count = 0;
        foreach (self::PRIMARY_METHODS as $method) {
            if (!empty($chosen[$method])) {
                $count++;
            }
        }

        return $count;
    }

    /** 至少要有一种主登录方式，且达到站长设的下限 */
    public static function meetsMinimum(int $count, ?int $min = null): bool
    {
        return $count >= max(1, $min ?? self::minMethods());
    }
}
