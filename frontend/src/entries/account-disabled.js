/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

import { createApp } from 'vue'
import AccountDisabledApp from '../pages/account-disabled/AccountDisabledApp.vue'

const mountEl = document.getElementById('account-disabled-app')
const propsEl = document.getElementById('account-disabled-props')

if (mountEl && propsEl) {
  let props = {}
  try {
    props = JSON.parse(propsEl.textContent || '{}')
  } catch (err) {
    console.error('停用页 props 解析失败', err)
  }
  createApp(AccountDisabledApp, props).mount(mountEl)
  window.__nomenAppReady = true
  window.dispatchEvent(new Event('nomen:app-ready'))
}
