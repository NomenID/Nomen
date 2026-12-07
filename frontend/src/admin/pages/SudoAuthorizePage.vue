<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { nextTick, onBeforeUnmount, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import { apiGet, apiPost, getCsrf } from '../../app/api'
import { useT } from '../../composables/useT.js'
import { url } from '../../lib/url.js'
import { base64urlToBytes, bytesToBase64url } from '../../lib/webauthn.js'
import AdminPage from '../components/AdminPage.vue'
import AdminCard from '../components/AdminCard.vue'
import AdminField from '../components/AdminField.vue'
import AdminAlert from '../components/AdminAlert.vue'

const { t } = useT()
const route = useRoute()

const token = String(route.query.t || '')
const loading = ref(true)
const busy = ref(false)
const sending = ref(false)
const error = ref('')
const data = ref(null)
const active = ref(false)
const done = ref(false)
const methods = ref([])
const method = ref('')
const secret = ref('')
const secretEl = ref(null)
const sent = ref(false)
const cooldown = ref(0)
let cooldownTimer = 0

const LABELS = {
  webauthn: 'Biometric',
  totp: 'Authenticator app',
  email_code: 'Email code',
  password: 'Password',
}

function methodLabel(key) {
  return t(LABELS[key] || key)
}

function focusSecret() {
  if (method.value !== 'webauthn') secretEl.value?.focus()
}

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
    methods.value = Array.isArray(result.methods) ? result.methods : []
    method.value = methods.value[0] || ''
  } catch (err) {
    error.value = t('Could not reach the server.')
  } finally {
    loading.value = false
    await nextTick()
    focusSecret()
  }
}

function select(next) {
  method.value = next
  secret.value = ''
  error.value = ''
  nextTick(focusSecret)
}

async function submit() {
  if (method.value === 'webauthn') {
    await webauthnLogin()
    return
  }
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
      focusSecret()
      return
    }
    done.value = true
  } catch (err) {
    error.value = t('Could not reach the server.')
  } finally {
    busy.value = false
  }
}

async function sendCode() {
  if (sending.value || cooldown.value > 0) return

  sending.value = true
  error.value = ''
  try {
    const result = await apiPost('/admin/sudo/authorize/email', { t: token })
    if (!result.success) {
      error.value = result.message || t('Email failed to send')
      return
    }
    sent.value = true
    cooldown.value = 60
    window.clearInterval(cooldownTimer)
    cooldownTimer = window.setInterval(() => {
      cooldown.value -= 1
      if (cooldown.value <= 0) window.clearInterval(cooldownTimer)
    }, 1000)
    nextTick(focusSecret)
  } catch (err) {
    error.value = t('Could not reach the server.')
  } finally {
    sending.value = false
  }
}

async function webauthnLogin() {
  if (busy.value) return
  if (!(window.PublicKeyCredential && navigator.credentials?.get)) {
    error.value = t('Biometric sign-in failed, try again')
    return
  }

  busy.value = true
  error.value = ''
  try {
    const result = await apiGet(`/api/admin/sudo/authorize/webauthn?t=${encodeURIComponent(token)}`)
    if (!result.success) {
      error.value = result.message || t('Biometric sign-in failed, try again')
      return
    }

    const options = result.options
    options.publicKey.challenge = base64urlToBytes(options.publicKey.challenge)
    if (options.publicKey.allowCredentials) {
      options.publicKey.allowCredentials.forEach((credential) => {
        credential.id = base64urlToBytes(credential.id)
      })
    }

    const credential = await navigator.credentials.get({ publicKey: options.publicKey })
    if (!credential) return
    const response = credential.response

    const verifyResponse = await fetch(url('/admin/sudo/authorize/webauthn'), {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': getCsrf(),
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
      },
      body: JSON.stringify({
        credential: {
          id: credential.id,
          type: credential.type,
          rawId: bytesToBase64url(credential.rawId),
          authenticatorData: bytesToBase64url(response.authenticatorData),
          clientDataJSON: bytesToBase64url(response.clientDataJSON),
          signature: bytesToBase64url(response.signature),
          userHandle: response.userHandle ? bytesToBase64url(response.userHandle) : null,
        },
      }),
    })
    const verified = await verifyResponse.json()

    if (!verified.success) {
      error.value = verified.message || t('Biometric sign-in failed, try again')
      return
    }
    done.value = true
  } catch (err) {
    if (err && err.name === 'NotAllowedError') return
    error.value = t('Biometric sign-in failed, try again')
  } finally {
    busy.value = false
  }
}

onMounted(load)
onBeforeUnmount(() => window.clearInterval(cooldownTimer))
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
      <div v-if="methods.length > 1" class="sudo-methods">
        <button
          v-for="item in methods"
          :key="item"
          type="button"
          class="sudo-method"
          :class="{ 'is-active': item === method }"
          @click="select(item)"
        >{{ methodLabel(item) }}</button>
      </div>

      <form class="a-form" @submit.prevent="submit">
        <template v-if="method === 'webauthn'">
          <div class="a-form__actions">
            <button class="a-btn a-btn--primary" type="button" :disabled="busy" @click="webauthnLogin">
              {{ t('Biometric') }}
            </button>
          </div>
        </template>

        <template v-else-if="method === 'email_code'">
          <AdminField :label="t('Verification code')">
            <div class="sudo-code-row">
              <input
                ref="secretEl"
                v-model="secret"
                class="a-input"
                type="text"
                inputmode="numeric"
                autocomplete="one-time-code"
                maxlength="6"
                required
              >
              <button
                class="a-btn a-btn--ghost"
                type="button"
                :disabled="sending || cooldown > 0"
                @click="sendCode"
              >{{ cooldown > 0 ? `${cooldown}s` : t('Send code') }}</button>
            </div>
          </AdminField>
          <p v-if="sent" class="sudo-note">{{ t('Code sent (valid for 10 minutes)') }}</p>
          <div class="a-form__actions">
            <button class="a-btn a-btn--primary" type="submit" :disabled="busy || secret === ''">
              {{ t('Verify') }}
            </button>
          </div>
        </template>

        <template v-else>
          <AdminField :label="method === 'totp' ? t('Verification code') : t('Password')">
            <input
              ref="secretEl"
              v-model="secret"
              class="a-input"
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
          </div>
        </template>
      </form>
    </AdminCard>

    <AdminCard v-else title="Nomen Sudo Mode">
      <router-link class="a-btn" to="/admin/terminal">{{ t('Back to terminal') }}</router-link>
    </AdminCard>
  </AdminPage>
</template>

<style scoped>
.sudo-methods {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
  margin-bottom: 16px;
}

.sudo-method {
  padding: 5px 12px;
  border: 1px solid var(--color-border);
  border-radius: 999px;
  background: transparent;
  color: var(--color-text-muted);
  font: inherit;
  font-size: 12.5px;
  cursor: pointer;
}

.sudo-method:hover {
  border-color: var(--color-border-hover);
  color: var(--color-text);
}

.sudo-method.is-active {
  border-color: var(--color-primary);
  background: var(--color-primary-light);
  color: var(--color-primary);
}

.sudo-code-row {
  display: flex;
  align-items: center;
  gap: 8px;
  max-width: 320px;
}

.sudo-code-row .a-input {
  min-width: 120px;
  font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, 'Liberation Mono', monospace;
  letter-spacing: 0.14em;
}

.sudo-note {
  margin: -4px 0 0;
  font-size: 12px;
  color: var(--color-text-subtle);
}
</style>
