<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

/*
 * 账号恢复完成后对账号安全的要求。站点私有文件，升级和自动更新都不会覆盖。
 *
 * extra_methods 支持这些写法：
 *   'off'      不要求，也不拦（默认）
 *   'advise'   只显示建议，不拦
 *   'require'  必须达到 min_methods
 *   3          数字：等同 require + min_methods = 3；0 / false 关闭
 *   ['mode' => 'require', 'min' => 3]
 *   function (array $user, array $context): mixed { ... }
 *              $user 是账号基本信息；$context 带 methods、count、request（恢复工单，可能为 null）
 */
return [
    // 恢复完成后必须改密码，或新增并验证一个邮箱；改成 false 就完全不拦。
    'require_reset' => true,
    // 额外登录方式的要求，可写 off / advise / require / 数字 / 数组 / 闭包，详见上方说明。
    'extra_methods' => 'off',
    // require 模式下的最少登录方式数（密码 / 邮箱 / 恢复码 / 验证器 APP）。
    'min_methods' => 3,
];
