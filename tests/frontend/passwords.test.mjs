/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { generatePassword } from '../../frontend/src/admin/passwords.js'

test('generatePassword：默认 16 位，同时包含字母和数字', () => {
  const password = generatePassword()
  assert.equal(password.length, 16)
  assert.match(password, /[A-Za-z]/)
  assert.match(password, /\d/)
})

test('generatePassword：避开易混字符，短于 8 位时补到 8 位', () => {
  for (let i = 0; i < 50; i++) {
    const password = generatePassword(4)
    assert.equal(password.length, 8)
    assert.doesNotMatch(password, /[il1o0IO]/)
  }
})
