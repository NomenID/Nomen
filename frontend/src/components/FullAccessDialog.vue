<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue'
import { useT } from '../composables/useT.js'

const props = defineProps({
  open: { type: Boolean, default: false },
  seconds: { type: Number, default: 5 },
  platforms: { type: Array, default: () => [] },
})

const emit = defineEmits(['confirm', 'cancel'])
const { t } = useT()

const remaining = ref(0)
const panel = ref(null)
let timer = null

function stop() {
  if (timer !== null) {
    clearInterval(timer)
    timer = null
  }
}

function start() {
  stop()
  remaining.value = Math.max(0, Number(props.seconds) || 0)
  if (remaining.value === 0) return

  timer = setInterval(() => {
    remaining.value = Math.max(0, remaining.value - 1)
    if (remaining.value === 0) stop()
  }, 1000)
}

watch(
  () => props.open,
  async (open) => {
    if (!open) {
      stop()
      return
    }

    start()
    await nextTick()
    panel.value?.focus()
  },
  { immediate: true },
)

onBeforeUnmount(stop)

const ready = computed(() => remaining.value === 0)
</script>

<template>
  <div
    v-if="open"
    class="fullaccess"
    role="dialog"
    aria-modal="true"
    aria-labelledby="fullaccess-title"
    tabindex="-1"
    @click.self="emit('cancel')"
    @keydown.esc="emit('cancel')"
  >
    <div ref="panel" class="fullaccess__panel" tabindex="-1">
      <h2 id="fullaccess-title">{{ t('Full access') }}</h2>
      <p>{{ t('Write actions from this key will run without asking you.') }}</p>
      <p v-if="platforms.length" class="fullaccess__platforms">{{ platforms.join(' · ') }}</p>
      <p class="fullaccess__count">
        {{ ready ? t('You can confirm now.') : t('Read for {:n}s', { n: remaining }) }}
      </p>
      <div class="fullaccess__actions">
        <button type="button" class="btn btn-secondary" @click="emit('cancel')">{{ t('Cancel') }}</button>
        <button type="button" class="btn btn-danger" :disabled="!ready" @click="emit('confirm')">
          {{ t('Confirm full access') }}
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.fullaccess {
  position: fixed;
  inset: 0;
  z-index: 90;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: var(--space-4);
  background: rgba(0, 0, 0, 0.48);
}

.fullaccess__panel {
  width: min(440px, 100%);
  outline: none;
  padding: var(--space-5);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-lg);
  background: var(--color-bg);
  box-shadow: 0 18px 48px rgba(0, 0, 0, 0.24);
}

.fullaccess__panel h2 {
  margin: 0 0 var(--space-2);
  font-size: var(--text-lg);
}

.fullaccess__panel p {
  margin: 0 0 var(--space-3);
  color: var(--color-text-muted);
  line-height: 1.6;
}

.fullaccess__platforms {
  font-size: var(--text-xs);
  color: var(--color-text-subtle);
}

.fullaccess__count {
  color: var(--color-text);
  font-size: var(--text-sm);
  font-variant-numeric: tabular-nums;
}

.fullaccess__actions {
  display: flex;
  justify-content: flex-end;
  gap: var(--space-2);
  margin-top: var(--space-4);
}
</style>
