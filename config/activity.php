<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

/**
 * 用户活跃与在线列表。
 *
 * 最后活跃存在 user_activity 表，按会话节流写入；在线列表只读这张表，
 * 不额外增加写入。config/ 是站点私有目录，升级不会覆盖。
 */
return [
    // 已登录用户的最后活跃写入节流（秒）。0 = 每个请求都写；默认 30。
    'active_throttle' => getenv('NOMEN_ACTIVITY_THROTTLE') === false ? 30 : (int)getenv('NOMEN_ACTIVITY_THROTTLE'),

    // 后台概览是否显示「在线用户」卡片
    'online_list' => getenv('NOMEN_ACTIVITY_ONLINE_LIST') === false || getenv('NOMEN_ACTIVITY_ONLINE_LIST') === '' ? '1' : getenv('NOMEN_ACTIVITY_ONLINE_LIST'),

    // 多久内有心跳算在线（秒），默认 900 = 15 分钟
    'online_window' => getenv('NOMEN_ACTIVITY_ONLINE_WINDOW') === false ? 900 : (int)getenv('NOMEN_ACTIVITY_ONLINE_WINDOW'),
];
