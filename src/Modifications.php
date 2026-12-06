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
 * 站点本地修改入口：加载 config/NomenModification.php。
 *
 * 这个文件是站长自己的，升级不覆盖；它在插件加载完之后执行，
 * 可以直接调 Hooks::add()、Nav::add()，不用写插件。
 */
final class Modifications
{
    private static bool $loaded = false;

    public static function load(): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;

        $file = dirname(__DIR__) . '/config/NomenModification.php';
        if (is_file($file)) {
            require $file;
        }
    }
}
