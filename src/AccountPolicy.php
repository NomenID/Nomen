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
    /** @return array{show_disable_reason: bool, appeal_enabled: bool} */
    public static function defaults(): array
    {
        return [
            'show_disable_reason' => true,
            'appeal_enabled'      => false,
        ];
    }

    /** @return array{show_disable_reason: bool, appeal_enabled: bool} */
    public static function config(): array
    {
        $config = self::defaults();

        $file = dirname(__DIR__) . '/config/account.php';
        if (is_file($file)) {
            $raw = require $file;
            if (is_array($raw)) {
                foreach (array_keys($config) as $key) {
                    if (array_key_exists($key, $raw)) {
                        $config[$key] = (bool)$raw[$key];
                    }
                }
            }
        }

        try {
            foreach (array_keys($config) as $key) {
                $setting = Settings::get('account.' . $key);
                if ($setting !== null) {
                    $config[$key] = (string)$setting === '1';
                }
            }
        } catch (\Throwable) {
        }

        return $config;
    }

    public static function showDisableReason(): bool
    {
        return self::config()['show_disable_reason'];
    }

    public static function appealEnabled(): bool
    {
        return self::config()['appeal_enabled'];
    }
}
