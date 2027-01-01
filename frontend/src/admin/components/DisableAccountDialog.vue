<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed, nextTick, ref, watch } from 'vue'
import { useT } from '../../composables/useT.js'

const { t } = useT()

const props = defineProps({
  open: { type: Boolean, default: false },
  username: { type: String, default: '' },
  busy: { type: Boolean, default: false },
})
const emit = defineEmits(['confirm', 'cancel'])

const reason = ref('')
const note = ref('')
const reasonEl = ref(null)
const canSubmit = computed(() => reason.value.trim() !== '' && !props.busy)

watch(
  () => props.open,
  async (open) => {
    if (!open) return
    reason.value = ''
    note.value = ''
    await nextTick()
    reasonEl.value?.focus()
  },
)

function submit() {
  if (!canSubmit.value) return
  emit('confirm', { reason: reason.value.trim(), note: note.value.trim() })
}

function cancel() {
  if (props.busy) return
  emit('cancel')
}
</script>

<template>
  <div v-if="open" class="nomen-modal-overlay" @click.self="cancel">
    <div
      class="nomen-modal-box disable-dialog"
      role="dialog"
      aria-modal="true"
      aria-labelledby="disable-dialog-title"
      @keydown.esc="cancel"
    >
      <h3 id="disable-dialog-title" class="nomen-modal-box__title">{{ t('Disable account') }}</h3>
      <p class="nomen-modal-box__message">{{ t('After disabling, {:name} cannot sign in. Continue?', { name: username }) }}</p>

      <div class="disable-dialog__fields">
        <label for="disable-reason">{{ t('Reason') }}</label>
        <textarea
          id="disable-reason"
          ref="reasonEl"
          v-model="reason"
          class="nomen-modal-input"
          rows="2"
          maxlength="500"
          :disabled="busy"
        ></textarea>

        <label for="disable-note">{{ t('Administrator note') }}</label>
        <textarea
          id="disable-note"
          v-model="note"
          class="nomen-modal-input"
          rows="3"
          maxlength="2000"
          :disabled="busy"
        ></textarea>
      </div>

      <div class="nomen-modal-box__actions">
        <button type="button" class="nomen-modal-btn nomen-modal-btn--ghost" :disabled="busy" @click="cancel">
          {{ t('Cancel') }}
        </button>
        <button type="button" class="nomen-modal-btn nomen-modal-btn--danger" :disabled="!canSubmit" @click="submit">
          {{ t('Disable') }}
        </button>
      </div>
    </div>
  </div>
</template>

<style scoped>
.disable-dialog {
  max-width: 480px;
}

.disable-dialog__fields {
  display: grid;
  gap: 6px;
  margin-bottom: 20px;
  text-align: left;
}

.disable-dialog__fields label {
  margin-top: 8px;
  color: var(--color-text-muted);
  font-size: var(--text-xs);
}

.disable-dialog__fields label:first-child {
  margin-top: 0;
}
</style>
