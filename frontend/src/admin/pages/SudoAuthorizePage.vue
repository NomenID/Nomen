<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { nextTick, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { apiGet, apiPost } from '../../app/api'
import { useT } from '../../composables/useT.js'
import AdminPage from '../components/AdminPage.vue'
import AdminCard from '../components/AdminCard.vue'
import AdminField from '../components/AdminField.vue'
import AdminAlert from '../components/AdminAlert.vue'

const { t } = useT()
const route = useRoute()

const token = String(route.query.t || '')
const loading = ref(true)
const busy = ref(false)
const error = ref('')
const data = ref(null)
const active = ref(false)
const done = ref(false)
const method = ref('')
const secret = ref('')
const secretEl = ref(null)

async function load() {
  if (token === '') {
    error.value = t('The link expired. Run sudo again.')
    loading.value = false
    return
  }

  try {
    const result = await apiGet(`/api/admin/sudo/authorize?t=${encodeURIComponent(token)}`)
    if (!result.success) {
      error.value = result.message || t('The link expired. Run sudo again.')
      return
    }
    active.value = !!result.active
    data.value = result
    method.value = String((result.methods || [])[0] || 'password')
  } catch (err) {
    error.value = t('Could not reach the server.')
  } finally {
    loading.value = false
    await nextTick()
    secretEl.value?.focus()
  }
}

function toggleMethod() {
  method.value = method.value === 'totp' ? 'password' : 'totp'
  secret.value = ''
  error.value = ''
  nextTick(() => secretEl.value?.focus())
}

async function submit() {
  if (busy.value || secret.value === '') return

  busy.value = true
  error.value = ''
  try {
    const result = await apiPost('/admin/sudo/authorize', {
      t: token,
      method: method.value,
      secret: secret.value,
    })
    if (!result.success) {
      error.value = result.message || t('Sorry, try again.')
      secret.value = ''
      secretEl.value?.focus()
      return
    }
    done.value = true
  } catch (err) {
    error.value = t('Could not reach the server.')
  } finally {
    busy.value = false
  }
}

onMounted(load)
</script>

<template>
  <AdminPage
    title="Nomen Sudo Mode"
    :description="data && !active && !done ? t('A terminal is requesting Nomen Sudo Mode.') : ''"
  >
    <AdminAlert v-if="error" type="danger" :message="error" />

    <AdminCard v-if="loading" title="Nomen Sudo Mode">
      <div class="a-loading">{{ t('Loading…') }}</div>
    </AdminCard>

    <AdminCard v-else-if="active" :title="t('Nomen Sudo Mode is already active.')">
      <router-link class="a-btn" to="/admin/terminal">{{ t('Back to terminal') }}</router-link>
    </AdminCard>

    <AdminCard v-else-if="done" :title="t('Approved.')">
      <router-link class="a-btn" to="/admin/terminal">{{ t('Back to terminal') }}</router-link>
    </AdminCard>

    <AdminCard v-else-if="data" :title="`${data.user}@${data.host}`">
      <form class="a-form" @submit.prevent="submit">
        <AdminField :label="method === 'totp' ? t('Verification code') : t('Password')">
          <input
            ref="secretEl"
            v-model="secret"
            class="a-input sudo-secret"
            :type="method === 'totp' ? 'text' : 'password'"
            :inputmode="method === 'totp' ? 'numeric' : undefined"
            :autocomplete="method === 'totp' ? 'one-time-code' : 'current-password'"
            :maxlength="method === 'totp' ? 6 : undefined"
            required
          >
        </AdminField>
        <div class="a-form__actions">
          <button class="a-btn a-btn--primary" type="submit" :disabled="busy || secret === ''">
            {{ t('Verify') }}
          </button>
          <button
            v-if="data.methods.length > 1"
            class="a-btn a-btn--ghost"
            type="button"
            @click="toggleMethod"
          >
            {{ method === 'totp' ? t('Use your password') : t('Use the authenticator code') }}
          </button>
        </div>
      </form>
    </AdminCard>

    <AdminCard v-else title="Nomen Sudo Mode">
      <router-link class="a-btn" to="/admin/terminal">{{ t('Back to terminal') }}</router-link>
    </AdminCard>
  </AdminPage>
</template>

<style scoped>
.sudo-secret {
  max-width: 220px;
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, 'Liberation Mono', monospace;
  letter-spacing: 0.14em;
}
</style>
