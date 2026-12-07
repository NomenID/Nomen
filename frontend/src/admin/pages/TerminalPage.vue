<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed, inject, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { apiGet, apiPost, getCsrf } from '../../app/api'
import { useT } from '../../composables/useT.js'
import { url } from '../../lib/url.js'
import AdminPage from '../components/AdminPage.vue'

const { t } = useT()
const viewer = inject('adminViewer', {})

const lines = ref([])
const input = ref('')
const inputEl = ref(null)
const scroller = ref(null)
const mode = ref('normal')
const promptLabel = ref('')
const sudoActive = ref(false)
const user = ref(String(viewer.username || ''))
const host = ref('')
const ready = ref(false)
const busy = ref(false)
const closed = ref(false)
const error = ref('')
const history = ref([])
const historyIndex = ref(-1)
const lastLink = ref('')
const waiting = ref(false)

let pollTimer = 0
let polling = false
const POLL_DELAY = 1500

const promptText = computed(() => `${user.value}@${host.value}:~${sudoActive.value ? '#' : '$'}`)

function pushLine(text, cls = 'out', href = '') {
  const line = { text, class: cls }
  if (href) line.href = href
  lines.value.push(line)
}

function pushLines(items) {
  for (const item of items || []) {
    if (typeof item === 'string') {
      pushLine(item)
    } else {
      pushLine(String(item.text ?? ''), String(item.class || 'out'), String(item.href || ''))
    }
  }
}

async function scrollToEnd() {
  await nextTick()
  if (scroller.value) scroller.value.scrollTop = scroller.value.scrollHeight
}

function startPolling() {
  if (polling) return
  polling = true
  pollTimer = window.setTimeout(poll, POLL_DELAY)
}

function stopPolling() {
  polling = false
  window.clearTimeout(pollTimer)
  pollTimer = 0
}

async function poll() {
  pollTimer = 0
  if (!polling) return

  try {
    const data = await apiGet('/api/admin/sudo/state?waiting=1')
    if (data.success && data.sudo?.active) {
      sudoActive.value = true
      stopPolling()
      await resume()
      return
    }
    if (data.success && !data.sudoRequest) {
      stopPolling()
      waiting.value = false
      lastLink.value = ''
      pushLine(t('The link expired. Run sudo again.'), 'warn')
      focus()
      scrollToEnd()
      return
    }
  } catch (err) {
    // 断网就下一轮再试，不等同于链接失效
  }

  if (polling) pollTimer = window.setTimeout(poll, POLL_DELAY)
}

async function resume() {
  try {
    const data = await apiPost('/admin/sudo/resume')
    if (data.success) {
      applyState(data)
    } else {
      pushLine(data.message || t('Command failed.'), 'err')
    }
  } catch (err) {
    pushLine(t('Could not reach the server.'), 'err')
  } finally {
    focus()
    scrollToEnd()
  }
}

async function cancel() {
  if (!waiting.value || sudoActive.value) return

  waiting.value = false
  lastLink.value = ''
  stopPolling()
  pushLine('^C', 'dim')
  pushLine(t('Cancelled.'), 'dim')

  try {
    await apiPost('/admin/sudo/cancel')
  } catch (err) {
    // 本地已经退出等待，服务端下次轮询/超时会清掉
  }

  focus()
  scrollToEnd()
}

function onWindowKeydown(event) {
  if (!waiting.value || sudoActive.value) return
  if (event.ctrlKey && (event.key === 'c' || event.key === 'C')) {
    event.preventDefault()
    cancel()
  }
}

function onPageHide() {
  if (!waiting.value || sudoActive.value) return

  const body = new URLSearchParams()
  body.set('_csrf', getCsrf())
  navigator.sendBeacon?.(url('/admin/sudo/cancel'), body)
}

function applyState(data) {
  if (!data) return
  if (data.user) user.value = String(data.user)
  if (data.host) host.value = String(data.host)
  if (data.sudo) {
    sudoActive.value = !!data.sudo.active
    if (data.sudo.active) waiting.value = false
  }
  if (data.prompt) {
    mode.value = String(data.prompt.kind || 'normal')
    promptLabel.value = String(data.prompt.label || '')
  } else {
    mode.value = 'normal'
    promptLabel.value = ''
  }
  if (Array.isArray(data.lines)) pushLines(data.lines)
  if (data.clear) lines.value = []
  if (data.close) closed.value = true

  if (data.sudoRequest?.url) {
    waiting.value = true
    if (lastLink.value !== data.sudoRequest.url) {
      lastLink.value = data.sudoRequest.url
      pushLine(t('You are requesting Nomen Sudo Mode. Open this link:'), 'out')
      pushLine(data.sudoRequest.url, 'out', data.sudoRequest.url)
    }
    startPolling()
  } else if (!data.sudo?.active) {
    waiting.value = false
    stopPolling()
  }
}

async function load() {
  try {
    const data = await apiGet('/api/admin/sudo/state')
    if (!data.success) {
      error.value = data.message || t('This account cannot use Nomen Sudo Mode.')
      return
    }
    ready.value = true
    applyState(data)
    focus()
    scrollToEnd()
  } catch (err) {
    error.value = t('Could not open the Nomen Sudo Mode terminal.')
  }
}

async function sendRun(command) {
  busy.value = true
  try {
    const data = await apiPost('/admin/sudo/run', { command })
    if (!data.success) {
      pushLine(data.message || t('Command failed.'), 'err')
      return
    }
    applyState(data)
  } catch (err) {
    pushLine(t('Could not reach the server.'), 'err')
  } finally {
    busy.value = false
    focus()
    scrollToEnd()
  }
}

async function submit() {
  if (busy.value || closed.value || !ready.value || waiting.value) return

  const value = input.value
  const secret = mode.value === 'secret'

  if (secret && value === '') return
  if (!secret && value.trim() === '') return

  input.value = ''

  pushLine(
    secret
      ? (promptLabel.value || promptText.value)
      : `${promptLabel.value || promptText.value} ${value}`.trimEnd(),
    'dim'
  )

  if (mode.value === 'normal') {
    history.value.push(value)
    historyIndex.value = history.value.length
  }

  await sendRun(value)
}

function focus() {
  if (!closed.value) inputEl.value?.focus()
}

function navigateHistory(step) {
  if (mode.value !== 'normal' || history.value.length === 0) return
  const next = Math.min(history.value.length, Math.max(0, historyIndex.value + step))
  historyIndex.value = next
  input.value = next === history.value.length ? '' : history.value[next]
}

function onKeydown(event) {
  if (event.isComposing) return

  if (event.key === 'Enter') {
    event.preventDefault()
    submit()
    return
  }
  if (event.key === 'ArrowUp') {
    event.preventDefault()
    navigateHistory(-1)
    return
  }
  if (event.key === 'ArrowDown') {
    event.preventDefault()
    navigateHistory(1)
    return
  }
  if (event.ctrlKey && (event.key === 'l' || event.key === 'L')) {
    event.preventDefault()
    lines.value = []
    return
  }
  if (event.ctrlKey && (event.key === 'c' || event.key === 'C')) {
    event.preventDefault()
    input.value = ''
    pushLine('^C', 'dim')
  }
}

onMounted(() => {
  load()
  window.addEventListener('keydown', onWindowKeydown)
  window.addEventListener('pagehide', onPageHide)
})

onBeforeUnmount(() => {
  stopPolling()
  window.removeEventListener('keydown', onWindowKeydown)
  window.removeEventListener('pagehide', onPageHide)
})
</script>

<template>
  <AdminPage :title="t('Terminal')">
    <div v-if="error" class="a-alert a-alert--danger terminal-error">
      <span>{{ error }}</span>
      <a class="a-btn a-btn--ghost a-btn--sm" href="/admin">{{ t('Back to dashboard') }}</a>
    </div>

    <div v-else class="terminal" @click="focus">
      <div class="terminal__bar">
        <span class="terminal__title">{{ user }}@{{ host || 'nomen' }}</span>
        <span v-if="sudoActive" class="terminal__sudo">Nomen Sudo Mode</span>
      </div>

      <div ref="scroller" class="terminal__body" role="log" aria-live="polite">
        <div v-if="!ready" class="terminal__line is-dim">{{ t('Connecting…') }}</div>

        <div
          v-for="(line, index) in lines"
          :key="index"
          :class="['terminal__line', `is-${line.class || 'out'}`]"
        >
          <a
            v-if="line.href"
            :href="line.href"
            target="_blank"
            rel="noopener noreferrer"
            class="terminal__link"
          >{{ line.text }}</a>
          <template v-else>{{ line.text || '\u00a0' }}</template>
        </div>

        <div v-if="closed" class="terminal__line is-dim">{{ t('Session closed.') }}</div>

        <div v-else-if="waiting" class="terminal__waiting">
          <span>{{ t('Waiting for verification…') }}</span>
          <span class="terminal__hint">{{ t('Press Ctrl+C to cancel.') }}</span>
        </div>

        <div v-else class="terminal__inputline">
          <span :class="['terminal__prompt', { 'is-sudo': sudoActive }]">
            {{ mode === 'normal' ? promptText : (promptLabel || promptText) }}
          </span>
          <input
            ref="inputEl"
            v-model="input"
            :type="mode === 'secret' ? 'password' : 'text'"
            class="terminal__input"
            :aria-label="t('Command')"
            autocomplete="off"
            autocapitalize="off"
            autocorrect="off"
            spellcheck="false"
            :disabled="busy || !ready"
            @keydown="onKeydown"
          >
        </div>
      </div>
    </div>
  </AdminPage>
</template>

<style scoped>
.terminal-error {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
}

/* 终端固定用暗色：和后台的暗色令牌同一套灰阶，浅色主题下也是一块代码面板 */
.terminal {
  overflow: hidden;
  border: 1px solid #30363d;
  border-radius: 12px;
  background: #0d1117;
  color: #e6edf3;
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, 'Liberation Mono', monospace;
  font-size: 13px;
  cursor: text;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.08);
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.terminal:focus-within {
  border-color: #484f58;
  box-shadow: 0 0 0 3px rgba(47, 129, 247, 0.15);
}

.terminal__bar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 10px;
  padding: 9px 14px;
  border-bottom: 1px solid #21262d;
  background: #161b22;
  font-size: 12px;
  color: #8b949e;
}

.terminal__title {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.terminal__sudo {
  flex: none;
  padding: 0 9px;
  border: 1px solid rgba(210, 153, 34, 0.4);
  border-radius: 999px;
  background: rgba(210, 153, 34, 0.12);
  color: #d29922;
  font-size: 11px;
  font-weight: 500;
  line-height: 18px;
}

.terminal__body {
  height: clamp(360px, calc(100vh - 260px), 720px);
  overflow-y: auto;
  padding: 14px 16px;
  line-height: 1.7;
  scrollbar-width: thin;
  scrollbar-color: #30363d transparent;
}

.terminal__body::-webkit-scrollbar {
  width: 10px;
}

.terminal__body::-webkit-scrollbar-thumb {
  border: 3px solid transparent;
  border-radius: 999px;
  background: #30363d;
  background-clip: content-box;
}

.terminal__line {
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

.terminal__line.is-dim { color: #8b949e; }
.terminal__line.is-ok { color: #3fb950; }
.terminal__line.is-err { color: #f85149; }
.terminal__line.is-warn { color: #d29922; }

.terminal__link {
  color: #7aa2f7;
  text-decoration: underline;
  text-underline-offset: 2px;
}

.terminal__link:hover {
  color: #a5c0ff;
}

.terminal ::selection {
  background: rgba(47, 129, 247, 0.35);
}

.terminal__inputline {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  margin-top: 4px;
}

.terminal__prompt {
  flex: none;
  max-width: 70%;
  color: #7aa2f7;
  white-space: pre-wrap;
}

.terminal__prompt.is-sudo {
  color: #d29922;
}

.terminal__waiting {
  display: flex;
  align-items: baseline;
  gap: 10px;
  margin-top: 4px;
  color: #d29922;
}

.terminal__hint {
  color: #8b949e;
  font-size: 12px;
}

.terminal__input {
  flex: 1;
  min-width: 0;
  padding: 0;
  border: 0;
  outline: 0;
  background: transparent;
  color: inherit;
  font: inherit;
  caret-color: #7aa2f7;
}

.terminal__input:disabled {
  opacity: 0.6;
}

@media (max-width: 640px) {
  .terminal__body {
    height: 58vh;
    min-height: 300px;
    font-size: 16px;
  }

  .terminal__bar {
    font-size: 11px;
  }
}
</style>
