/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

import { createApp } from 'vue'
import FastPassApp from '../pages/fast-pass/FastPassApp.vue'

const mountEl = document.getElementById('fast-pass-app')
const propsEl = document.getElementById('fast-pass-props')

if (mountEl && propsEl) {
  let props = {}
  try {
    props = JSON.parse(propsEl.textContent || '{}')
  } catch (err) {
    console.error('临时密钥页 props 解析失败', err)
  }
  createApp(FastPassApp, props).mount(mountEl)
  window.__nomenAppReady = true
  window.dispatchEvent(new Event('nomen:app-ready'))
}
