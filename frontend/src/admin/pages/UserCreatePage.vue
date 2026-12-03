<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { apiPost } from '../../app/api'
import { useT } from '../../composables/useT.js'
import AdminPage from '../components/AdminPage.vue'
import AdminCard from '../components/AdminCard.vue'
import AdminField from '../components/AdminField.vue'
import AdminAlert from '../components/AdminAlert.vue'
import { copyText } from '../clipboard'
import { generatePassword } from '../passwords'

const { t } = useT()
const router = useRouter()
const saving = ref(false)
const error = ref('')
const created = ref(null)

const form = reactive({
  username: '',
  email: '',
  display_name: '',
  password: '',
  never_send: true,
})

async function submit() {
  error.value = ''
  saving.value = true
  try {
    const result = await apiPost('/admin/users/create', {
      username: form.username,
      email: form.email,
      display_name: form.display_name,
      password: form.password,
      never_send: form.never_send ? 1 : 0,
    })
    if (result.success) {
      created.value = result
      window.Nomen.toast(result.message, 'success')
    } else {
      error.value = result.message || t('Operation failed')
    }
  } catch (err) {
    error.value = t('Operation failed')
  } finally {
    saving.value = false
  }
}

function createAnother() {
  created.value = null
  error.value = ''
  form.username = ''
  form.email = ''
  form.display_name = ''
  form.password = ''
  form.never_send = true
}

async function copy(value) {
  const ok = await copyText(value)
  window.Nomen.toast(
    ok ? t('{:label} copied', { label: t('Password') }) : t('Copy failed, select it manually'),
    ok ? 'success' : 'error',
  )
}
</script>

<template>
  <AdminPage :title="t('New user')" :description="t('Create an account directly; it can sign in without email verification.')">
    <template #actions>
      <router-link class="a-btn a-btn--ghost" to="/admin/users">{{ t('Back to list') }}</router-link>
    </template>

    <AdminCard v-if="created" :title="t('User created')">
      <AdminAlert type="warning" :message="t('The password is shown only once. Copy it now.')" />
      <dl class="a-kv">
        <dt>{{ t('Username') }}</dt>
        <dd>{{ created.user.username }}</dd>
        <dt>{{ t('Password') }}</dt>
        <dd class="pw-value">
          <code>{{ created.password }}</code>
          <button class="a-btn a-btn--ghost a-btn--sm" type="button" @click="copy(created.password)">{{ t('Copy') }}</button>
        </dd>
      </dl>
      <div class="a-form__actions">
        <button class="a-btn a-btn--primary" type="button" @click="router.push(`/admin/users/${created.user.unid}`)">
          {{ t('Details') }}
        </button>
        <button class="a-btn a-btn--ghost" type="button" @click="createAnother">{{ t('Create another') }}</button>
      </div>
    </AdminCard>

    <AdminCard v-else :title="t('Account')">
      <AdminAlert v-if="error" type="danger" :message="error" />
      <form class="a-form" @submit.prevent="submit">
        <AdminField :label="t('Username')" :hint="t('Lowercase letters, digits and underscore; 3-32 characters.')">
          <input v-model="form.username" class="a-input" type="text" autocomplete="off" required>
        </AdminField>
        <AdminField :label="t('Email')">
          <input v-model="form.email" class="a-input" type="email" autocomplete="off" required>
        </AdminField>
        <AdminField :label="t('Display name')" :hint="t('Defaults to the username.')">
          <input v-model="form.display_name" class="a-input" type="text" autocomplete="off">
        </AdminField>
        <AdminField :label="t('Password')" :hint="t('Leave blank to generate a random password.')">
          <div class="pw-row">
            <input v-model="form.password" class="a-input" type="text" autocomplete="off">
            <button class="a-btn a-btn--ghost" type="button" @click="form.password = generatePassword()">{{ t('Generate') }}</button>
          </div>
        </AdminField>
        <label class="a-check">
          <input v-model="form.never_send" type="checkbox">
          <span>{{ t('This email is considered verified, but the site will never send mail to it.') }}</span>
        </label>
        <div class="a-form__actions">
          <button class="a-btn a-btn--primary" type="submit" :disabled="saving">{{ saving ? t('Creating…') : t('Create user') }}</button>
          <router-link class="a-btn a-btn--ghost" to="/admin/users">{{ t('Cancel') }}</router-link>
        </div>
      </form>
    </AdminCard>
  </AdminPage>
</template>

<style scoped>
.pw-row {
  display: flex;
  gap: 8px;
}
.pw-row .a-input {
  flex: 1;
}
.pw-value {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
</style>
