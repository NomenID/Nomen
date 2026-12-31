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
 * 两步验证方式总开关：密码、邮箱验证码、验证器 APP，加上每个已启用的第三方登录提供方。
 * 开关存 site_settings（security.2fa_method_*），缺省全开，后台「登录方式」页改。
 *
 * 恢复码不在这里：它永远是兜底，只在该账号有未使用恢复码时出现。
 * 某个账号最终能选哪些，还要看它自己有没有：邮箱验没验、TOTP 绑没绑、第三方账号绑没绑。
 * 第一因素用过的方式由 withoutFirstFactor() 排掉。
 */
final class SecondFactors
{
    public const METHODS = ['password', 'email_code', 'totp'];

    private const OAUTH_PREFIX = 'oauth:';

    /** @return array<string, bool> 方式 => 是否开启；oauth 只列已启用的提供方 */
    public static function all(): array
    {
        $policy = SecurityPolicy::effective();
        $methods = $policy['methods'];

        $out = [];
        foreach (self::METHODS as $method) {
            $out[$method] = (bool)($methods[$method] ?? true);
        }
        foreach (IdentityProviders::all(true) as $provider) {
            $slug = (string)$provider['slug'];
            $key = self::OAUTH_PREFIX . $slug;
            $enabled = (bool)($methods[$key] ?? $methods['oauth'] ?? true);

            // 后台的逐提供方开关只在策略没锁定时覆盖预设 / config。
            if (!$policy['locked']) {
                $enabled = Settings::get(self::settingKey($key), $enabled ? '1' : '0') === '1';
            }

            $out[$key] = $enabled;
        }

        return $out;
    }

    public static function on(string $key): bool
    {
        if (in_array($key, self::METHODS, true)) {
            return self::all()[$key] ?? false;
        }

        if (!str_starts_with($key, self::OAUTH_PREFIX)) {
            return false;
        }

        $slug = substr($key, strlen(self::OAUTH_PREFIX));
        $provider = IdentityProviders::find($slug);

        return $provider !== null
            && (int)$provider['enabled'] === 1
            && (self::all()[$key] ?? false);
    }

    public static function exists(string $key): bool
    {
        if (in_array($key, self::METHODS, true)) {
            return true;
        }

        if (!str_starts_with($key, self::OAUTH_PREFIX)) {
            return false;
        }

        $provider = IdentityProviders::find(substr($key, strlen(self::OAUTH_PREFIX)));

        return $provider !== null && (int)$provider['enabled'] === 1;
    }

    public static function settingKey(string $key): string
    {
        return 'security.2fa_method_' . str_replace(':', '_', $key);
    }

    /** 站点至少留一种可用方式；恢复码不算，它不能当日常方式配置。 */
    public static function hasAnyEnabled(?array $overrides = null): bool
    {
        foreach (self::all() as $key => $on) {
            if ($overrides[$key] ?? $on) {
                return true;
            }
        }

        return false;
    }

    /** 第一因素用过的方式不能再当第二步；social:<slug> 排掉对应的 oauth:<slug>。 */
    public static function withoutFirstFactor(array $factors, string $firstFactor): array
    {
        if (str_starts_with($firstFactor, 'social:')) {
            unset($factors[self::OAUTH_PREFIX . substr($firstFactor, strlen('social:'))]);
        } else {
            unset($factors[$firstFactor]);
        }

        return $factors;
    }

    /** 后台日志用的人类可读名称 */
    public static function label(string $key): string
    {
        $labels = [
            'password'   => '密码',
            'email_code' => '邮箱验证码',
            'totp'       => '验证器 APP',
        ];
        if (isset($labels[$key])) {
            return $labels[$key];
        }

        if (str_starts_with($key, self::OAUTH_PREFIX)) {
            $provider = IdentityProviders::find(substr($key, strlen(self::OAUTH_PREFIX)));
            if ($provider !== null) {
                return (string)$provider['name'];
            }
        }

        return $key;
    }
}
