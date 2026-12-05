/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

import { reactive } from 'vue'

// 只统计「页面还没有数据」的首次加载；页面内刷新不遮内容。
export const pageLoad = reactive({ pending: 0 })
