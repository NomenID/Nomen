/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

import { test } from 'node:test'
import assert from 'node:assert/strict'
import {
  consumeHandoff,
  pickLoginMethod,
  recommendMethod,
  rememberedAccount,
} from '../../frontend/src/composables/useLoginMemory.js'

function memoryStorage() {
  const map = new Map()
  return {
    getItem: (key) => (map.has(key) ? map.get(key) : null),
    setItem: (key, value) => map.set(key, String(value)),
    clear: () => map.clear(),
  }
}

function withGlobals(storage, fn) {
  const prevStorage = globalThis.localStorage
  const prevDocument = globalThis.document
  let cookie = ''
  const documentStub = {
    get cookie() { return cookie },
    set cookie(value) { cookie = value },
  }
  globalThis.localStorage = storage
  globalThis.document = documentStub
  try {
    return fn({ getCookie: () => cookie, setCookie: (v) => { cookie = v } })
  } finally {
    if (prevStorage === undefined) delete globalThis.localStorage
    else globalThis.localStorage = prevStorage
    if (prevDocument === undefined) delete globalThis.document
    else globalThis.document = prevDocument
  }
}

test('pickLoginMethod：优先上次方式，再按默认顺序挑未试过的', () => {
  const available = (method) => ['password', 'email_code'].includes(method)
  assert.equal(pickLoginMethod({}, 'email_code', available), 'email_code')
  assert.equal(pickLoginMethod({ email_code: true }, 'email_code', available), 'password')
  assert.equal(pickLoginMethod({ password: true, email_code: true }, '', available), 'password')
  assert.equal(pickLoginMethod({ password: true }, '', () => false), null)
})

test('recommendMethod：账号记录不够时回落到站点默认', () => {
  const storage = memoryStorage()
  withGlobals(storage, () => {
    const available = (method) => method === 'password' || method === 'email_code'
    assert.equal(recommendMethod(available, 'email_code'), 'email_code')
    assert.equal(recommendMethod(available, ''), 'password')
    assert.equal(recommendMethod(() => false, 'password'), null)
  })
})

test('consumeHandoff：读取一次性 cookie，写入账号记录并清掉 cookie', () => {
  const storage = memoryStorage()
  const payload = Buffer.from(JSON.stringify({ u: 'alice', e: 'a@example.com', m: 'password' })).toString('base64url')
  withGlobals(storage, (cookie) => {
    cookie.setCookie('nomen_login_ok=' + payload)
    consumeHandoff()
    assert.deepEqual(rememberedAccount(), { u: 'alice', e: 'a@example.com' })
    assert.match(cookie.getCookie(), /nomen_login_ok=; Max-Age=0/)
  })
})
