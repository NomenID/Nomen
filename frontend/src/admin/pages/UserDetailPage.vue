<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { apiGet, apiPost, apiPostForm } from '../../app/api'
import { useT } from '../../composables/useT.js'
import AdminPage from '../components/AdminPage.vue'
import AdminCard from '../components/AdminCard.vue'
import AdminBadge from '../components/AdminBadge.vue'
import AdminEmpty from '../components/AdminEmpty.vue'
import AdminAlert from '../components/AdminAlert.vue'
import AdminField from '../components/AdminField.vue'
import DisableAccountDialog from '../components/DisableAccountDialog.vue'
import { copyText } from '../clipboard'
import { generatePassword } from '../passwords'

const { t } = useT()
const route = useRoute()
const router = useRouter()
const loading = ref(true)
const error = ref('')
const data = ref(null)
const busy = ref(false)
const disableDialog = reactive({ open: false, user: null, busy: false })

const userId = computed(() => String(route.params.id))

async function load() {
  loading.value = true
  error.value = ''
  try {
    data.value = await apiGet(`/api/admin/users/${userId.value}`)
    syncGroupSelection()
  } catch (err) {
    error.value = t('The user does not exist or could not be loaded')
  } finally {
    loading.value = false
  }
}

function toggleStatus() {
  const user = data.value.user
  if (Number(user.status) === 1) {
    disableDialog.user = user
    disableDialog.open = true
    return
  }
  enableAccount()
}

async function enableAccount() {
  const user = data.value.user
  const ok = await window.Nomen.confirm(
    t('Enable account'),
    t('Allow {:name} to sign in again?', { name: user.username }),
    { confirmText: t('Enable'), cancelText: t('Cancel') },
  )
  if (!ok) return
  busy.value = true
  try {
    const result = await apiPost('/admin/users/toggle-status', { user_unid: user.unid })
    window.Nomen.toast(result.message, result.success ? 'success' : 'error')
    if (result.success) await load()
  } finally {
    busy.value = false
  }
}

async function confirmDisable({ reason, note }) {
  const user = disableDialog.user
  if (!user) return
  disableDialog.busy = true
  try {
    const result = await apiPost('/admin/users/toggle-status', {
      user_unid: user.unid,
      reason,
      note,
    })
    if (result.success) {
      disableDialog.open = false
      window.Nomen.toast(result.message, 'success')
      await load()
    } else {
      window.Nomen.toast(result.message || t('Operation failed'), 'error')
    }
  } catch (err) {
    window.Nomen.toast(t('Operation failed'), 'error')
  } finally {
    disableDialog.busy = false
  }
}

async function toggleAdmin() {
  const user = data.value.user
  const granting = user.role !== 'admin'
  const ok = await window.Nomen.confirm(
    granting ? t('Grant administrator') : t('Revoke administrator'),
    granting
      ? t('Make {:name} an administrator?', { name: user.username })
      : t('Remove {:name} from administrators?', { name: user.username }),
    { confirmText: granting ? t('Grant') : t('Revoke'), cancelText: t('Cancel') },
  )
  if (!ok) return
  busy.value = true
  try {
    const result = await apiPost('/admin/users/toggle-admin', { user_unid: user.unid })
    window.Nomen.toast(result.message, result.success ? 'success' : 'error')
    if (result.success) await load()
  } finally {
    busy.value = false
  }
}

// ============ 权限组 ============

const selectedGroups = ref([])

function syncGroupSelection() {
  selectedGroups.value = [...(data.value?.groups || [])]
}

async function saveGroups() {
  const user = data.value.user
  busy.value = true
  try {
    const form = new FormData()
    form.set('user_unid', user.unid)
    for (const group of selectedGroups.value) form.append('groups[]', group)
    const result = await apiPostForm('/admin/users/groups', form)
    window.Nomen.toast(result.message || t('Groups saved'), result.success ? 'success' : 'error')
    if (result.success) await load()
  } finally {
    busy.value = false
  }
}

const methodEntries = computed(() => Object.entries(data.value?.methods || {}))
const assistEntries = computed(() => Object.entries(data.value?.assistMethods || {}))

// ============ 重置密码 ============

const resetForm = reactive({ password: '', send_email: false })
const resetting = ref(false)
const resetResult = ref(null)

async function resetPassword() {
  const user = data.value.user
  const ok = await window.Nomen.confirm(
    t('Reset password'),
    t('The user will be signed out on all other devices. Continue?'),
    { confirmText: t('Reset password'), cancelText: t('Cancel') },
  )
  if (!ok) return
  resetting.value = true
  resetResult.value = null
  try {
    const result = await apiPost('/admin/users/reset-password', {
      user_unid: user.unid,
      password: resetForm.password,
      send_email: resetForm.send_email ? 1 : 0,
    })
    if (result.success) {
      resetResult.value = result
      resetForm.password = ''
      window.Nomen.toast(result.message, 'success')
    } else {
      window.Nomen.toast(result.message || t('Operation failed'), 'error')
    }
  } finally {
    resetting.value = false
  }
}

function emailResultText(email) {
  if (!email || !email.requested) return ''
  if (email.reason === 'sent') return t('The email was sent.')
  if (email.reason === 'never_send') return t('Nothing was sent: this address is marked as never receiving mail.')
  if (email.reason === 'no_address') return t('This account has no email address.')
  return t('The email could not be sent.')
}

// ============ 邮件投递开关 ============

async function toggleMailPolicy() {
  const user = data.value.user
  const disabling = Number(user.email_send_disabled) !== 1
  const ok = await window.Nomen.confirm(
    disabling ? t('Stop sending mail to this address') : t('Allow mail to this address'),
    disabling
      ? t('The site will not send any mail to {:email}.', { email: user.email || '—' })
      : t('Mail to {:email} will be delivered normally again.', { email: user.email || '—' }),
    { confirmText: disabling ? t('Stop') : t('Allow'), cancelText: t('Cancel') },
  )
  if (!ok) return
  busy.value = true
  try {
    const result = await apiPost('/admin/users/mail-policy', {
      user_unid: user.unid,
      never_send: disabling ? 1 : 0,
    })
    window.Nomen.toast(result.message, result.success ? 'success' : 'error')
    if (result.success) {
      user.email_send_disabled = result.emailSendDisabled
      user.email_verified = result.emailSendDisabled ? 1 : user.email_verified
      resetForm.send_email = false
    }
  } finally {
    busy.value = false
  }
}

async function copyPassword() {
  const ok = await copyText(resetResult.value.password)
  window.Nomen.toast(
    ok ? t('{:label} copied', { label: t('Password') }) : t('Copy failed, select it manually'),
    ok ? 'success' : 'error',
  )
}

// ============ 两步验证策略 ============

const twoFactorValue = computed(() => {
  const user = data.value?.user
  if (!user) return 'new_device'
  return Number(user.two_factor_disabled) === 1 ? 'off' : (user.two_factor_policy || 'new_device')
})

async function changeTwoFactor(event) {
  const value = event.target.value
  const user = data.value.user
  busy.value = true
  try {
    const result = await apiPost('/admin/users/two-factor', {
      user_unid: user.unid,
      policy: value,
    })
    if (result.success) {
      user.two_factor_disabled = result.policy === 'off' ? 1 : 0
      if (result.policy !== 'off') user.two_factor_policy = result.policy
      window.Nomen.toast(result.message, 'success')
    } else {
      event.target.value = twoFactorValue.value
      window.Nomen.toast(result.message || t('Operation failed'), 'error')
    }
  } catch (err) {
    event.target.value = twoFactorValue.value
    window.Nomen.toast(t('Operation failed'), 'error')
  } finally {
    busy.value = false
  }
}

// ============ 删除账户 ============

async function deleteAccount() {
  const user = data.value.user
  const ok = await window.Nomen.confirm(
    t('Delete account'),
    t('Delete {:name}? This cannot be undone.', { name: user.username }),
    { confirmText: t('Delete'), cancelText: t('Cancel') },
  )
  if (!ok) return
  busy.value = true
  try {
    const result = await apiPost('/admin/users/delete', { user_unid: user.unid })
    if (result.success) {
      window.Nomen.toast(result.message, 'success')
      router.push('/admin/users')
    } else {
      window.Nomen.toast(result.message || t('Operation failed'), 'error')
    }
  } finally {
    busy.value = false
  }
}

onMounted(load)
</script>

<template>
  <AdminPage :title="data ? t('User · {:name}', { name: data.user.username }) : t('User details')" :description="t('Account details, sign-in methods, authorizations and recent activity.')">
    <template #actions>
      <router-link class="a-btn a-btn--ghost" to="/admin/users">{{ t('Back to list') }}</router-link>
      <template v-if="data">
        <button v-if="data.canManageUsers" class="a-btn a-btn--ghost" type="button" :disabled="busy" @click="toggleStatus">
          {{ Number(data.user.status) === 1 ? t('Disable account') : t('Enable account') }}
        </button>
        <button v-if="data.canManageGroups" class="a-btn a-btn--ghost" type="button" :disabled="busy || data.isSelf" @click="toggleAdmin">
          {{ data.user.role === 'admin' ? t('Revoke administrator') : t('Grant administrator') }}
        </button>
      </template>
    </template>

    <AdminAlert v-if="error" type="danger" :message="error" />
    <div v-else-if="loading" class="a-loading">{{ t('Loading…') }}</div>

    <template v-else-if="data">
      <div class="a-profile">
        <img v-if="data.user.avatar_url" :src="data.user.avatar_url" alt="" class="a-profile__avatar a-profile__avatar--img">
        <div v-else class="a-profile__avatar">{{ (data.user.username || '?').slice(0, 1).toUpperCase() }}</div>
        <div>
          <h2>{{ data.user.display_name || data.user.username }}</h2>
          <p class="a-text a-text--muted">@{{ data.user.username }} · UNID {{ data.user.unid }}</p>
          <div class="a-badges">
            <AdminBadge v-if="data.isSuperAdmin" tone="warning">{{ t('Super administrator') }}</AdminBadge>
            <AdminBadge :tone="data.user.role === 'admin' ? 'primary' : ''">{{ data.user.role === 'admin' ? t('Administrator') : t('Regular user') }}</AdminBadge>
            <AdminBadge :tone="Number(data.user.status) === 1 ? 'success' : 'danger'">{{ Number(data.user.status) === 1 ? t('Normal') : t('Disabled') }}</AdminBadge>
            <AdminBadge v-if="data.canViewPrivate" :tone="Number(data.user.email_verified) === 1 ? 'success' : 'muted'">
              {{ Number(data.user.email_verified) === 1 ? t('Email verified') : t('Email unverified') }}
            </AdminBadge>
          </div>
        </div>
      </div>

      <div class="a-grid a-grid--2">
        <AdminCard :title="t('Groups')">
          <template v-if="data.groups !== undefined">
            <template v-if="data.canManageGroups">
              <label v-for="group in data.assignableGroups" :key="group" class="perms-group-row">
                <input
                  v-model="selectedGroups"
                  type="checkbox"
                  :value="group"
                  :disabled="busy || data.isSelf"
                >
                <span class="a-mono">{{ group }}</span>
                <AdminBadge v-if="group === 'administrator'" tone="primary">{{ t('Administrators') }}</AdminBadge>
                <AdminBadge v-if="group === 'superadmin'" tone="warning">{{ t('Super administrator') }}</AdminBadge>
              </label>
              <div v-if="data.isSelf" class="a-sub">{{ t('You cannot change your own groups') }}</div>
              <button
                class="a-btn a-btn--sm"
                type="button"
                :disabled="busy || data.isSelf"
                @click="saveGroups"
              >{{ t('Save groups') }}</button>
            </template>
            <template v-else>
              <div v-if="!data.groups.length" class="a-sub">—</div>
              <div v-else class="a-badges">
                <AdminBadge v-for="group in data.groups" :key="group" tone="muted">{{ group }}</AdminBadge>
              </div>
            </template>
          </template>
        </AdminCard>

        <AdminCard :title="t('Account details')">
          <dl class="a-kv">
            <template v-if="data.canViewPrivate">
              <dt>{{ t('Email') }}</dt><dd>{{ data.user.email || '—' }}</dd>
              <dt>{{ t('Mail delivery') }}</dt>
              <dd class="mail-policy">
                <AdminBadge :tone="Number(data.user.email_send_disabled) === 1 ? 'warning' : 'success'">
                  {{ Number(data.user.email_send_disabled) === 1 ? t('Never sends') : t('Allowed') }}
                </AdminBadge>
                <button
                  v-if="data.canManageUsers"
                  class="a-btn a-btn--ghost a-btn--sm"
                  type="button"
                  :disabled="busy || !data.user.email"
                  @click="toggleMailPolicy"
                >
                  {{ Number(data.user.email_send_disabled) === 1 ? t('Allow mail to this address') : t('Stop sending mail to this address') }}
                </button>
              </dd>
              <dt>{{ t('Country / Region') }}</dt><dd>{{ data.user.country || '—' }}</dd>
              <dt>{{ t('Date of birth') }}</dt><dd>{{ data.user.birth_date || '—' }}</dd>
              <dt>{{ t('Gender') }}</dt><dd>{{ data.user.gender || '—' }}</dd>
              <dt>{{ t('Two-step verification') }}</dt>
              <dd>
                <select
                  class="a-input a-input--narrow"
                  :value="twoFactorValue"
                  :disabled="busy || !data.canManageUsers"
                  @change="changeTwoFactor($event)"
                >
                  <option value="off">{{ t('Always off') }}</option>
                  <option value="new_device">{{ t('New devices only') }}</option>
                  <option value="every_login">{{ t('Verify every sign-in') }}</option>
                </select>
              </dd>
            </template>
            <template v-if="Number(data.user.status) !== 1">
              <dt>{{ t('Disabled') }}</dt><dd>{{ data.user.disabled_at || '—' }}</dd>
              <dt>{{ t('Reason') }}</dt><dd>{{ data.user.disabled_reason || '—' }}</dd>
              <template v-if="data.user.disabled_note">
                <dt>{{ t('Administrator note') }}</dt><dd>{{ data.user.disabled_note }}</dd>
              </template>
            </template>
            <dt>{{ t('Registered at') }}</dt><dd>{{ data.user.created_at }}</dd>
            <template v-if="data.canViewPrivate">
              <dt>{{ t('Last sign-in') }}</dt><dd>{{ data.user.last_login_at || t('Never signed in') }}<template v-if="data.user.last_login_ip"> · <span class="a-mono">{{ data.user.last_login_ip }}</span></template></dd>
              <dt>{{ t('Last active') }}</dt><dd>{{ data.user.last_active_at || t('Never active') }}<template v-if="data.user.last_active_ip"> · <span class="a-mono">{{ data.user.last_active_ip }}</span></template></dd>
            </template>
          </dl>
        </AdminCard>

        <AdminCard v-if="data.canViewPrivate" :title="t('Sign-in methods')">
          <dl class="a-kv">
            <template v-for="[key, method] in methodEntries" :key="key">
              <dt>{{ method.label }}</dt>
              <dd>
                <AdminBadge :tone="method.present ? 'success' : 'muted'">{{ method.present ? t('Set up') : t('Not set') }}</AdminBadge>
              </dd>
            </template>
          </dl>
          <template v-if="assistEntries.length">
            <p class="a-text a-text--muted">{{ t('Quick assist verification methods') }}</p>
            <dl class="a-kv">
              <template v-for="[key, method] in assistEntries" :key="key">
                <dt>{{ method.label }}</dt>
                <dd>
                  <AdminBadge :tone="method.present ? 'success' : 'muted'">
                    {{ method.present ? (method.on || t('Bound')) : (method.off || t('Not bound')) }}
                  </AdminBadge>
                </dd>
              </template>
            </dl>
          </template>
        </AdminCard>
      </div>

      <AdminCard v-if="data.canManageUsers" :title="t('Reset password')">
        <AdminAlert
          v-if="resetResult"
          type="success"
          :message="t('Password reset')"
        />
        <AdminAlert
          v-if="resetResult && resetResult.email.requested"
          :type="resetResult.email.sent ? 'success' : 'warning'"
          :message="emailResultText(resetResult.email)"
        />
        <dl v-if="resetResult" class="a-kv">
          <dt>{{ t('New password') }}</dt>
          <dd class="pw-value">
            <code>{{ resetResult.password }}</code>
            <button class="a-btn a-btn--ghost a-btn--sm" type="button" @click="copyPassword">{{ t('Copy') }}</button>
          </dd>
        </dl>
        <form class="a-form" @submit.prevent="resetPassword">
          <AdminField :label="t('New password')" :hint="t('Leave blank to generate a random password.')">
            <div class="pw-row">
              <input v-model="resetForm.password" class="a-input" type="text" autocomplete="off" :placeholder="t('Leave blank to generate a random password.')">
              <button class="a-btn a-btn--ghost" type="button" @click="resetForm.password = generatePassword()">{{ t('Generate') }}</button>
            </div>
          </AdminField>
          <template v-if="data.canViewPrivate">
            <label class="a-check">
              <input v-model="resetForm.send_email" type="checkbox" :disabled="Number(data.user.email_send_disabled) === 1">
              <span>{{ t('Send the new password to the user\'s email') }}</span>
            </label>
            <p v-if="Number(data.user.email_send_disabled) === 1" class="a-sub">
              {{ t('This address is marked as never receiving mail, so nothing will be sent.') }}
            </p>
          </template>
          <div class="a-form__actions">
            <button class="a-btn a-btn--primary" type="submit" :disabled="resetting">
              {{ resetting ? t('Resetting…') : t('Reset password') }}
            </button>
          </div>
        </form>
      </AdminCard>

      <AdminCard v-if="data.canViewPrivate" :title="t('Authorized apps')">
        <AdminEmpty v-if="!data.authorizations.length" :text="t('No app has been authorized.')" />
        <div v-else class="a-table-wrap">
          <table class="a-table">
            <thead><tr><th>{{ t('App') }}</th><th>Client ID</th><th>{{ t('Scopes') }}</th><th>{{ t('Authorized at') }}</th></tr></thead>
            <tbody>
              <tr v-for="auth in data.authorizations" :key="auth.client_id + auth.created_at">
                <td>{{ auth.client_name || t('(deleted app)') }}</td>
                <td class="a-mono">{{ auth.client_id }}</td>
                <td>{{ auth.scopes }}</td>
                <td class="a-nowrap">{{ auth.created_at }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </AdminCard>

      <AdminCard v-if="data.canViewPrivate" :title="t('Account recovery history')">
        <AdminEmpty v-if="!data.recoveryHistory.length" :text="t('No recovery requests.')" />
        <div v-else class="a-table-wrap">
          <table class="a-table">
            <thead><tr><th>#</th><th>{{ t('Status') }}</th><th>{{ t('Contact email') }}</th><th>{{ t('Submitted at') }}</th><th>{{ t('Reviewed at') }}</th></tr></thead>
            <tbody>
              <tr v-for="req in data.recoveryHistory" :key="req.unid">
                <td><router-link class="a-link" :to="`/admin/recovery/${req.unid}`">#{{ req.unid }}</router-link></td>
                <td><AdminBadge>{{ req.status }}</AdminBadge></td>
                <td>{{ req.contact_email }}</td>
                <td class="a-nowrap">{{ req.created_at }}</td>
                <td class="a-nowrap">{{ req.reviewed_at || '—' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </AdminCard>

      <AdminCard v-if="data.canViewPrivate && (data.membership || data.ownedGroups.length)" :title="t('Family / guardianship')">
        <dl v-if="data.membership" class="a-kv">
          <dt>{{ t('Family') }}</dt><dd>#{{ data.membership.group_unid }} ({{ data.membership.status }})</dd>
          <dt>{{ t('Guardian') }}</dt><dd>{{ (data.familyGuardians || []).map(g => g.email || g.username || g.id).join(', ') || '—' }}</dd>
        </dl>
        <div v-if="data.ownedGroups.length">
          <p class="a-text a-text--muted">{{ t('Families where this user is the guardian:') }}</p>
          <ul class="a-list">
            <li v-for="group in data.ownedGroups" :key="group.id">
              #{{ group.unid }} · {{ group.status }}
              <span v-if="data.ownedGroupsChildren[group.id]">
                · {{ t('{:count} children', { count: data.ownedGroupsChildren[group.id].length }) }}
              </span>
            </li>
          </ul>
        </div>
      </AdminCard>

      <AdminCard v-if="data.canViewLogs" :title="t('Recent activity')">
        <AdminEmpty v-if="!data.recentLogs.length" :text="t('No activity was recorded.')" />
        <div v-else class="a-table-wrap">
          <table class="a-table">
            <thead><tr><th>{{ t('Time') }}</th><th>{{ t('Category') }}</th><th>{{ t('Action') }}</th><th>{{ t('Summary') }}</th><th>{{ t('Device') }}</th></tr></thead>
            <tbody>
              <tr v-for="log in data.recentLogs" :key="log.unid">
                <td class="a-nowrap"><router-link class="a-link" :to="`/admin/logs/${log.unid}`">{{ log.created_at }}</router-link></td>
                <td>{{ log.category_label }}</td>
                <td>{{ log.action_label }}</td>
                <td class="a-cell-summary">{{ log.summary }}</td>
                <td>{{ log.device_name || '—' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </AdminCard>

      <AdminCard v-if="data.canDelete" :title="t('Delete account')">
        <button class="a-btn a-btn--danger" type="button" :disabled="busy" @click="deleteAccount">{{ t('Delete account') }}</button>
      </AdminCard>
    </template>

    <DisableAccountDialog
      :open="disableDialog.open"
      :username="disableDialog.user?.username || ''"
      :busy="disableDialog.busy"
      @confirm="confirmDisable"
      @cancel="disableDialog.open = false"
    />
  </AdminPage>
</template>

<style scoped>
/* 两张卡的正文长短差很多，别硬拉成一样高 */
.a-grid--2 {
  align-items: start;
}
.perms-group-row {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 5px 0;
  cursor: pointer;
}
.mail-policy,
.pw-value {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}
.pw-row {
  display: flex;
  gap: 8px;
}
.pw-row .a-input {
  flex: 1;
}
</style>

