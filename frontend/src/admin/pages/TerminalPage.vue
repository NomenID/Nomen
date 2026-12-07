<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed, inject, nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { apiGet, apiPost } from '../../app/api'
import { useT } from '../../composables/useT.js'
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
const remaining = ref(0)
const user = ref(String(viewer.username || ''))
const host = ref('')
const ready = ref(false)
const busy = ref(false)
const closed = ref(false)
const error = ref('')
const history = ref([])
const historyIndex = ref(-1)

let timer = null

const promptText = computed(() => `${user.value}@${host.value}:~${sudoActive.value ? '#' : '$'}`)

const remainingLabel = computed(() => {
  const seconds = Math.max(0, remaining.value)
  return `${Math.floor(seconds / 60)}:${String(seconds % 60).padStart(2, '0')}`
})

function pushLine(text, cls = 'out') {
  lines.value.push({ text, class: cls })
}

function pushLines(items) {
  for (const item of items || []) {
    if (typeof item === 'string') {
      pushLine(item)
    } else {
      pushLine(String(item.text ?? ''), String(item.class || 'out'))
    }
  }
}

async function scrollToEnd() {
  await nextTick()
  if (scroller.value) scroller.value.scrollTop = scroller.value.scrollHeight
}

function startTimer() {
  if (timer) clearInterval(timer)
  timer = setInterval(() => {
    if (remaining.value > 0) {
      remaining.value -= 1
    }
    if (remaining.value <= 0) {
      sudoActive.value = false
    }
  }, 1000)
}

function applyState(data) {
  if (!data) return
  if (data.user) user.value = String(data.user)
  if (data.host) host.value = String(data.host)
  if (data.sudo) {
    sudoActive.value = !!data.sudo.active
    remaining.value = Number(data.sudo.remaining || 0)
    startTimer()
  }
  if (data.banner) pushLines(data.banner)
  if (data.lecture && data.lectureLines) pushLines(data.lectureLines)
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
}

async function load() {
  try {
    const data = await apiGet('/api/admin/sudo/state')
    if (!data.success) {
      error.value = data.message || t('This account cannot use sudo.')
      return
    }
    ready.value = true
    applyState(data)
    focus()
    scrollToEnd()
  } catch (err) {
    error.value = t('Could not open the sudo terminal.')
  }
}

async function sendAuth(password) {
  busy.value = true
  try {
    const data = await apiPost('/admin/sudo/auth', { password })
    if (!data.success) {
      pushLines(data.lines)
      if (data.prompt) {
        mode.value = String(data.prompt.kind || 'password')
        promptLabel.value = String(data.prompt.label || '')
      }
      if (data.sudo) {
        sudoActive.value = !!data.sudo.active
        remaining.value = Number(data.sudo.remaining || 0)
      }
      return
    }
    applyState({ ...data, banner: null, lecture: false })
  } catch (err) {
    pushLine(t('Could not reach the server.'), 'err')
  } finally {
    busy.value = false
    focus()
    scrollToEnd()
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
    applyState({ ...data, banner: null, lecture: false })
  } catch (err) {
    pushLine(t('Could not reach the server.'), 'err')
  } finally {
    busy.value = false
    focus()
    scrollToEnd()
  }
}

async function submit() {
  if (busy.value || closed.value || !ready.value) return

  const value = input.value
  const secret = mode.value === 'password' || mode.value === 'secret'

  if (secret && value === '') return
  if (!secret && value.trim() === '') return

  input.value = ''

  pushLine(
    secret
      ? (promptLabel.value || promptText.value)
      : `${promptLabel.value || promptText.value} ${value}`.trimEnd(),
    'dim'
  )

  if (mode.value === 'password') {
    await sendAuth(value)
    return
  }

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

onMounted(load)

onBeforeUnmount(() => {
  if (timer) clearInterval(timer)
})
</script>

<template>
  <AdminPage :title="t('Terminal')" :description="t('Run privileged commands as a super administrator.')">
    <div v-if="error" class="a-alert a-alert--danger terminal-error">
      <span>{{ error }}</span>
      <a class="a-btn a-btn--ghost a-btn--sm" href="/admin">{{ t('Back to dashboard') }}</a>
    </div>

    <div v-else class="terminal" @click="focus">
      <div class="terminal__bar">
        <span class="terminal__dots" aria-hidden="true"><i></i><i></i><i></i></span>
        <span class="terminal__title">{{ user }}@{{ host || 'nomen' }}</span>
        <span v-if="sudoActive" class="terminal__sudo">SUDO · {{ remainingLabel }}</span>
      </div>

      <div ref="scroller" class="terminal__body" role="log" aria-live="polite">
        <div v-if="!ready" class="terminal__line is-dim">{{ t('Connecting…') }}</div>

        <div
          v-for="(line, index) in lines"
          :key="index"
          :class="['terminal__line', `is-${line.class || 'out'}`]"
        >{{ line.text || '\u00a0' }}</div>

        <div v-if="closed" class="terminal__line is-dim">{{ t('Session closed.') }}</div>

        <div v-else class="terminal__inputline">
          <span :class="['terminal__prompt', { 'is-sudo': sudoActive }]">
            {{ mode === 'normal' ? promptText : (promptLabel || promptText) }}
          </span>
          <input
            ref="inputEl"
            v-model="input"
            :type="mode === 'password' || mode === 'secret' ? 'password' : 'text'"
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

.terminal {
  overflow: hidden;
  border: 1px solid var(--color-border);
  border-radius: 8px;
  background: #0b0f14;
  color: #d7dde7;
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, 'Liberation Mono', monospace;
  cursor: text;
}

.terminal__bar {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 12px;
  border-bottom: 1px solid #1e2633;
  background: #121821;
  font-size: 12px;
  color: #8b95a6;
}

.terminal__dots {
  display: inline-flex;
  gap: 5px;
}

.terminal__dots i {
  display: block;
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background: #2a3442;
}

.terminal__title {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.terminal__sudo {
  margin-left: auto;
  color: #e3b341;
  font-weight: 700;
  letter-spacing: 0.04em;
  white-space: nowrap;
}

.terminal__body {
  height: min(62vh, 640px);
  min-height: 360px;
  overflow-y: auto;
  padding: 14px 16px;
  font-size: 13px;
  line-height: 1.65;
}

.terminal__line {
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

.terminal__line.is-dim { color: #8b95a6; }
.terminal__line.is-ok { color: #87d787; }
.terminal__line.is-err { color: #ff7b72; }
.terminal__line.is-warn { color: #e3b341; }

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
  color: #e3b341;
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
