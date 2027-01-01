<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

namespace Nomen\Src;

final class AccountPolicy
{
    /** 后台允许配置的每轮消息上限 */
    public const MESSAGE_LIMIT_MAX = 1000;

    /**
     * @return array{
     *     show_disable_reason: bool,
     *     appeal_enabled: bool,
     *     appeal_user_replies: bool,
     *     appeal_message_limit: int
     * }
     */
    public static function defaults(): array
    {
        return [
            'show_disable_reason'   => true,
            'appeal_enabled'        => false,
            'appeal_user_replies'   => true,
            'appeal_message_limit'  => 10,
        ];
    }

    /**
     * @return array{
     *     show_disable_reason: bool,
     *     appeal_enabled: bool,
     *     appeal_user_replies: bool,
     *     appeal_message_limit: int
     * }
     */
    public static function config(): array
    {
        $config = self::defaults();

        $file = dirname(__DIR__) . '/config/account.php';
        if (is_file($file)) {
            $raw = require $file;
            if (is_array($raw)) {
                foreach (array_keys($config) as $key) {
                    if (array_key_exists($key, $raw)) {
                        $config[$key] = self::cast($key, $raw[$key]);
                    }
                }
            }
        }

        try {
            foreach (array_keys($config) as $key) {
                $setting = Settings::get('account.' . $key);
                if ($setting !== null) {
                    $config[$key] = self::cast($key, $setting);
                }
            }
        } catch (\Throwable) {
        }

        return $config;
    }

    private static function cast(string $key, mixed $value): mixed
    {
        if ($key === 'appeal_message_limit') {
            return max(0, min(self::MESSAGE_LIMIT_MAX, (int)$value));
        }

        return (bool)$value;
    }

    public static function showDisableReason(): bool
    {
        return self::config()['show_disable_reason'];
    }

    public static function appealEnabled(): bool
    {
        return self::config()['appeal_enabled'];
    }

    public static function appealUserReplies(): bool
    {
        return self::config()['appeal_user_replies'];
    }

    public static function appealMessageLimit(): int
    {
        return self::config()['appeal_message_limit'];
    }
}
