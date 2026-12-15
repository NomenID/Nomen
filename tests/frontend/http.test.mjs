/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

import { test } from 'node:test'
import assert from 'node:assert/strict'
import { parseJsonResponse } from '../../frontend/src/lib/http.js'

test('parseJsonResponse：正常 JSON 直接返回', async () => {
  const data = await parseJsonResponse({ status: 200, text: async () => '{"ok":true}' })
  assert.deepEqual(data, { ok: true })
})

test('parseJsonResponse：非 JSON 响应抛出带状态码的错误', async () => {
  await assert.rejects(
    () => parseJsonResponse({ status: 502, text: async () => '<html>bad gateway</html>' }),
    /Server returned 502/
  )
})
