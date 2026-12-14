<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { ref } from 'vue'
import { useT } from '../../composables/useT.js'

const props = defineProps({
  cardId: { type: String, required: true },
  canUp: { type: Boolean, default: false },
  canDown: { type: Boolean, default: false },
  disabledOrder: { type: Boolean, default: false },
  disabledHidden: { type: Boolean, default: false },
})
const emit = defineEmits(['move', 'remove'])
const { t } = useT()
const menu = ref(null)

function close() {
  if (menu.value) menu.value.open = false
}

function move(delta) {
  emit('move', props.cardId, delta)
  close()
}

function removeCard() {
  emit('remove', props.cardId)
  close()
}
</script>

<template>
  <details ref="menu" class="a-card-menu">
    <summary class="a-card-menu__trigger" :title="t('Actions')" :aria-label="t('Actions')">
      <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" aria-hidden="true">
        <circle cx="5" cy="12" r="1.6" />
        <circle cx="12" cy="12" r="1.6" />
        <circle cx="19" cy="12" r="1.6" />
      </svg>
    </summary>
    <div class="a-card-menu__panel">
      <button class="a-card-menu__item" type="button" :disabled="disabledOrder || !canUp" @click="move(-1)">
        <span class="icon icon-chevron-up" aria-hidden="true"></span>
        <span>{{ t('Move up') }}</span>
      </button>
      <button class="a-card-menu__item" type="button" :disabled="disabledOrder || !canDown" @click="move(1)">
        <span class="icon icon-chevron-down" aria-hidden="true"></span>
        <span>{{ t('Move down') }}</span>
      </button>
      <button class="a-card-menu__item a-card-menu__item--danger" type="button" :disabled="disabledHidden" @click="removeCard">
        <span class="icon icon-trash" aria-hidden="true"></span>
        <span>{{ t('Remove Nomen overview card') }}</span>
      </button>
    </div>
  </details>
</template>

<style scoped>
.a-card-menu {
  position: relative;
}

.a-card-menu > summary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 32px;
  height: 32px;
  border-radius: var(--radius-md);
  color: var(--color-text);
  list-style: none;
  cursor: pointer;
}

.a-card-menu > summary::-webkit-details-marker {
  display: none;
}

.a-card-menu > summary:hover,
.a-card-menu[open] > summary {
  background: var(--color-bg-tertiary);
}

.a-card-menu__panel {
  position: absolute;
  top: calc(100% + 4px);
  inset-inline-end: 0;
  z-index: 30;
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 200px;
  padding: 6px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-bg);
  box-shadow: var(--shadow-lg);
}

.a-card-menu__item {
  display: flex;
  align-items: center;
  gap: 8px;
  width: 100%;
  min-height: 32px;
  padding: 4px 10px;
  border: 0;
  border-radius: var(--radius-sm);
  background: none;
  color: var(--color-text);
  font: inherit;
  font-size: var(--text-sm);
  text-align: start;
  cursor: pointer;
}

.a-card-menu__item:hover:not(:disabled) {
  background: var(--color-bg-secondary);
}

.a-card-menu__item:disabled {
  opacity: 0.35;
  cursor: not-allowed;
}

.a-card-menu__item--danger {
  color: var(--color-danger);
}
</style>
