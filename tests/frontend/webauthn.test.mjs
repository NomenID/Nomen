/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { base64urlToBytes, bytesToBase64url } from '../../frontend/src/lib/webauthn.js'

test('webauthn：base64url 编解码往返一致且不带 URL 不安全字符', () => {
  const source = Uint8Array.from([0, 1, 2, 250, 251, 252, 253, 254, 255])
  const encoded = bytesToBase64url(source.buffer)
  assert.doesNotMatch(encoded, /[+/=]/)
  assert.deepEqual(Array.from(base64urlToBytes(encoded)), Array.from(source))
})
