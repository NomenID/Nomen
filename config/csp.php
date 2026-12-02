<?php
/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

/**
 * CSP。这个是站点自己的文件，自动更新不会覆盖已存在的版本。
 *
 * mode：
 *   off     不发任何 CSP 头
 *   report  发 Content-Security-Policy-Report-Only：只上报、不拦截（默认）
 *   enforce 真拦截
 *
 * 皮肤或插件里还有内联 script / onclick 的话，enforce 会把它们拦掉。
 * 先跑一段 report，看日志里的违规项，改完再切 enforce。
 */
return [
    'mode' => getenv('NOMEN_CSP_MODE') ?: 'report',

    // 违规上报地址；留空就不带 report-uri
    'report_uri' => '/csp-report',
];
