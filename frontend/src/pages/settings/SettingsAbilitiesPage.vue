<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { onMounted, ref } from 'vue'
import { apiGet } from '../../app/api'
import { useT } from '../../composables/useT.js'

const { t } = useT()
const loading = ref(true)
const error = ref('')
const abilities = ref([])

onMounted(async () => {
  try {
    const result = await apiGet('/api/me/abilities')
    abilities.value = result.abilities || []
  } catch (err) {
    error.value = t('Could not load your abilities')
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div class="settings-section" id="sec-abilities">
    <h2>{{ t('What you can do') }}</h2>
    <p class="form-hint" style="margin-bottom:16px;">
      {{ t('These are the actions your account can take on this site. Some only apply to content you created.') }}
    </p>

    <div v-if="loading" class="form-hint">{{ t('Loading…') }}</div>
    <div v-else-if="error" class="form-error">{{ error }}</div>
    <div v-else-if="!abilities.length" class="form-hint">{{ t('You have no special permissions.') }}</div>
    <ul v-else class="ability-list">
      <li v-for="item in abilities" :key="item.name" class="ability-row">
        <span class="ability-label">{{ item.label }}</span>
        <span v-if="item.conditional" class="ability-tag">{{ t('On your own content') }}</span>
        <span v-if="item.description" class="ability-desc">{{ item.description }}</span>
      </li>
    </ul>
  </div>
</template>

<style scoped>
.ability-list {
  list-style: none;
  margin: 0;
  padding: 0;
  border: 1px solid var(--color-border);
  border-radius: 8px;
  overflow: hidden;
}
.ability-row {
  padding: 12px 14px;
  border-bottom: 1px solid var(--color-border);
}
.ability-row:last-child {
  border-bottom: 0;
}
.ability-label {
  font-weight: 500;
}
.ability-tag {
  display: inline-block;
  margin-left: 8px;
  padding: 1px 7px;
  border-radius: 10px;
  font-size: 11px;
  background: var(--color-bg-secondary);
  color: var(--color-text-muted);
}
.ability-desc {
  display: block;
  margin-top: 3px;
  font-size: 12px;
  color: var(--color-text-muted);
}
</style>
