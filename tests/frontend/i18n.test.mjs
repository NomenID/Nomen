/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { useT } from '../../frontend/src/composables/useT.js'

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

test('useT：命中词典、替换占位符、缺词回落原文', () => {
  const windowStub = {
    NOMEN_I18N: {
      'Hello': '你好',
      'Welcome, {:name}': '欢迎，{:name}',
      '{:n} items': '{:n} 项',
      '{:n} items#one': '{:n} 项（单数）',
    },
  }
  withWindow(windowStub, () => {
    const { t } = useT()
    assert.equal(t('Hello'), '你好')
    assert.equal(t('Welcome, {:name}', { name: 'Alice' }), '欢迎，Alice')
    assert.equal(t('Missing key'), 'Missing key')
    assert.equal(t('{:n} items', { n: 1 }), '1 项（单数）')
    assert.equal(t('{:n} items', { n: 3 }), '3 项')
  })
})

test('useT：替换 {:sitename} 时使用站点名兜底', () => {
  withWindow({ NOMEN_SITENAME: 'Demo', NOMEN_I18N: { 'Site: {:sitename}': '站点：{:sitename}' } }, () => {
    assert.equal(useT().t('Site: {:sitename}'), '站点：Demo')
  })
})
