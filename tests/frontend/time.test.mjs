/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { formatTimestamp } from '../../frontend/src/lib/time.js'

test('formatTimestamp：空值返回空串', () => {
  assert.equal(formatTimestamp(0, { name: 'UTC' }), '')
  assert.equal(formatTimestamp(null, { name: 'UTC' }), '')
})

test('formatTimestamp：按 IANA 时区格式化', () => {
  const ts = 1700000000
  const expected = new Intl.DateTimeFormat(undefined, { timeZone: 'America/New_York' }).format(new Date(ts * 1000))
  assert.equal(formatTimestamp(ts, { name: 'America/New_York' }), expected)
})

test('formatTimestamp：无效时区名时退回固定偏移', () => {
  const ts = 1700000000
  const expected = new Date((ts + 8 * 60 * 60) * 1000).toLocaleString(undefined, { timeZone: 'UTC' })
  assert.equal(formatTimestamp(ts, { name: 'Not/AZone', offsetMinutes: 480 }), expected)
})
