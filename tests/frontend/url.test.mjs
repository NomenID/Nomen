/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { currentPagePath, installQueryNavigation, url } from '../../frontend/src/lib/url.js'

function withWindow(value, fn) {
  const previous = globalThis.window
  globalThis.window = value
  try {
    return fn()
  } finally {
    if (previous === undefined) delete globalThis.window
    else globalThis.window = previous
  }
}

test('url：没有 window.Nomen.url 时原样返回', () => {
  withWindow({}, () => assert.equal(url('/login'), '/login'))
})

test('url：交给服务端注入的转换函数', () => {
  const windowStub = { Nomen: { url: (path) => '/index.php?page=' + path.replace(/^\//, '') } }
  withWindow(windowStub, () => assert.equal(url('/settings/access'), '/index.php?page=settings/access'))
})

test('currentPagePath：只在查询串模式下读取 ?page=', () => {
  withWindow({ NOMEN_URL_MODE: 'query', location: { search: '?page=settings%2Faccess' } }, () => {
    assert.equal(currentPagePath(), '/settings/access')
  })
  withWindow({ location: { search: '?page=settings' } }, () => {
    assert.equal(currentPagePath(), null)
  })
})

test('installQueryNavigation：查询串模式下 push / replace 走整页跳转', async () => {
  const assigned = []
  const replaced = []
  const windowStub = {
    NOMEN_URL_MODE: 'query',
    Nomen: { url: (path) => '/index.php?page=' + path.replace(/^\//, '') },
    location: {
      assign: (target) => assigned.push(target),
      replace: (target) => replaced.push(target),
    },
  }
  const previous = globalThis.window
  globalThis.window = windowStub
  try {
    const router = { resolve: (to) => ({ fullPath: to }) }
    installQueryNavigation(router)
    await router.push('/dashboard')
    await router.replace('/login')
  } finally {
    if (previous === undefined) delete globalThis.window
    else globalThis.window = previous
  }
  assert.deepEqual(assigned, ['/index.php?page=dashboard'])
  assert.deepEqual(replaced, ['/index.php?page=login'])
})
