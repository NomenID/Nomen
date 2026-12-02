/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

// 样式以 preload 发出（不挡首屏），这里把它们换成真正的 stylesheet。
// 之前用一个内联 onload 做这件事，CSP 收紧后内联事件会被拦掉。
document.querySelectorAll('link[data-nomen-style]').forEach(function (link) {
    link.removeAttribute('data-nomen-style');
    link.rel = 'stylesheet';
});
