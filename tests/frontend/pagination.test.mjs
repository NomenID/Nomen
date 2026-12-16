/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { clampPage, paginationItems, parsePage } from '../../frontend/src/admin/pagination.js'

test('parsePage：合法页码取整，非法 / 越界回落到 1', () => {
  assert.equal(parsePage(undefined), 1)
  assert.equal(parsePage(null), 1)
  assert.equal(parsePage(''), 1)
  assert.equal(parsePage('abc'), 1)
  assert.equal(parsePage('0'), 1)
  assert.equal(parsePage('-3'), 1)
  assert.equal(parsePage('2'), 2)
  assert.equal(parsePage('2.9'), 2)
  assert.equal(parsePage('114514'), 114514)
  assert.equal(parsePage(['3', '4']), 3)
})

test('clampPage：超过最后一页落到最后一页', () => {
  assert.equal(clampPage(114514, 12), 12)
  assert.equal(clampPage(5, 3), 3)
  assert.equal(clampPage(0, 10), 1)
  assert.equal(clampPage('abc', 10), 1)
  assert.equal(clampPage(2, 0), 1)
  assert.equal(clampPage(3, 10), 3)
})

test('paginationItems：页数少时全部列出', () => {
  assert.deepEqual(paginationItems(1, 1), [1])
  assert.deepEqual(paginationItems(3, 7), [1, 2, 3, 4, 5, 6, 7])
})

test('paginationItems：页数多时首页显示 1 2 3 4 5 … 末页', () => {
  assert.deepEqual(paginationItems(1, 114514), [1, 2, 3, 4, 5, 'gap', 114514])
  assert.deepEqual(paginationItems(4, 114514), [1, 2, 3, 4, 5, 'gap', 114514])
  assert.deepEqual(paginationItems(4, 8), [1, 2, 3, 4, 5, 'gap', 8])
})

test('paginationItems：中间页左右各留一页，两侧省略', () => {
  assert.deepEqual(paginationItems(5, 114514), [1, 'gap', 4, 5, 6, 'gap', 114514])
  assert.deepEqual(paginationItems(50, 114514), [1, 'gap', 49, 50, 51, 'gap', 114514])
})

test('paginationItems：末尾显示 1 … 末-4 末-3 末-2 末-1 末', () => {
  assert.deepEqual(paginationItems(114511, 114514), [1, 'gap', 114510, 114511, 114512, 114513, 114514])
  assert.deepEqual(paginationItems(114514, 114514), [1, 'gap', 114510, 114511, 114512, 114513, 114514])
  assert.deepEqual(paginationItems(5, 8), [1, 'gap', 4, 5, 6, 7, 8])
})

test('paginationItems：页数多时始终 7 格、包含当前页和首尾页', () => {
  for (const page of [1, 2, 4, 5, 50, 100, 114510, 114511, 114514]) {
    const items = paginationItems(page, 114514)
    assert.equal(items.length, 7)
    assert.equal(items[0], 1)
    assert.equal(items[items.length - 1], 114514)
    assert.ok(items.includes(Math.min(page, 114514)))
  }
  assert.deepEqual(paginationItems(999, 20), [1, 'gap', 16, 17, 18, 19, 20])
})
