/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

// 后台列表分页的纯计算：地址栏 page 参数解析、越界钳制、页码条序列。

export function parsePage(value) {
  const raw = Array.isArray(value) ? value[0] : value
  const parsed = Number.parseInt(raw, 10)
  return Number.isFinite(parsed) && parsed > 0 ? parsed : 1
}

export function clampPage(page, pages) {
  const max = Math.max(1, Math.trunc(Number(pages) || 1))
  return Math.min(parsePage(page), max)
}

// 返回页码数组，'gap' 表示省略号。首尾页永远在列，当前页左右各留位置；
// 页数多时固定 7 格（1 2 3 4 5 … 末页 / 1 … 4 5 6 … 末页 / 1 … 末-4 末-3 末-2 末-1 末），宽度不跳。
export function paginationItems(current, totalPages) {
  const pages = Math.max(1, Math.trunc(Number(totalPages) || 1))
  const page = clampPage(current, pages)
  if (pages <= 7) {
    return Array.from({ length: pages }, (_, index) => index + 1)
  }
  if (page <= 4) {
    return [1, 2, 3, 4, 5, 'gap', pages]
  }
  if (page >= pages - 3) {
    return [1, 'gap', pages - 4, pages - 3, pages - 2, pages - 1, pages]
  }
  return [1, 'gap', page - 1, page, page + 1, 'gap', pages]
}
