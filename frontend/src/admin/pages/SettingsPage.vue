<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { inject, onMounted, reactive, ref } from 'vue'
import { apiGet, apiPost } from '../../app/api'
import { url } from '../../lib/url.js'
import { useT } from '../../composables/useT.js'
import { formatTimestamp } from '../../lib/time.js'
import AdminPage from '../components/AdminPage.vue'
import AdminCard from '../components/AdminCard.vue'
import UpdateLogPanel from '../components/UpdateLogPanel.vue'
import AdminBadge from '../components/AdminBadge.vue'
import AdminAlert from '../components/AdminAlert.vue'

const { t } = useT()
const adminViewer = inject('adminViewer', {})
const loading = ref(true)
const saving = ref(false)
const clearing = ref(false)
const checking = ref(false)
const updating = ref(false)
const browserChecking = ref(false)
const browserResult = ref(null)
const restoring = ref(false)
const error = ref('')
const data = ref(null)
const form = reactive({
  login_2fa: 'off',
  cache_backend: 'auto',
  api_nomen: '1',
  update_auto: '1',
  update_notify_email: '',
  policies: [],
  additional_terms: [],
  registration_email_required: '1',
  registration_email_optional_confirm: '1',
  registration_email_required_for_privileged: '1',
  registration_min_methods: '1',
  registration_method_password: '1',
  registration_method_email: '1',
  registration_method_oauth: '1',
  registration_trust_oauth_email: 'never',
  account_show_disable_reason: '1',
  account_appeal_enabled: '0',
  account_appeal_user_replies: '1',
  account_appeal_message_limit: '10',
})

function registrationMethodLabel(method) {
  switch (method) {
    case 'password': return t('Password sign-in')
    case 'email': return t('Email code')
    case 'oauth': return t('Third-party sign-in')
    default: return method
  }
}

function emptyPolicy(index = 0) {
  return { role: index === 0 ? 'privacy' : (index === 1 ? 'terms' : 'other'), label: '', url: '' }
}

function emptyTerm() {
  return { label: '', url: '' }
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    data.value = await apiGet('/api/admin/settings')
    form.login_2fa = data.value.policy
    form.cache_backend = data.value.backend
    form.api_nomen = data.value.apiEnabled ? '1' : '0'
    form.update_auto = data.value.autoUpdate?.autoSetting ? '1' : '0'
    form.update_notify_email = data.value.autoUpdate?.notifyEmail || ''
    form.policies = [0, 1, 2].map((i) => {
      const policy = data.value.policies?.[i] || {}
      return { role: policy.role || emptyPolicy(i).role, label: policy.label || '', url: policy.url || '' }
    })
    form.additional_terms = (data.value.additionalTerms || []).map((term) => ({ label: term.label, url: term.url }))
    const reg = data.value.registration || {}
    form.registration_email_required = reg.email_required ? '1' : '0'
    form.registration_email_optional_confirm = reg.email_optional_confirm !== false ? '1' : '0'
    form.registration_email_required_for_privileged = reg.email_required_for_privileged !== false ? '1' : '0'
    form.registration_min_methods = String(reg.min_methods || 1)
    form.registration_method_password = reg.methods?.password?.allowed ? '1' : '0'
    form.registration_method_email = reg.methods?.email?.allowed ? '1' : '0'
    form.registration_method_oauth = reg.methods?.oauth?.allowed ? '1' : '0'
    form.registration_trust_oauth_email = reg.trust_oauth_email || 'never'
    const account = data.value.account || {}
    form.account_show_disable_reason = account.show_disable_reason !== false ? '1' : '0'
    form.account_appeal_enabled = account.appeal_enabled === true ? '1' : '0'
    form.account_appeal_user_replies = account.appeal_user_replies !== false ? '1' : '0'
    form.account_appeal_message_limit = String(account.appeal_message_limit ?? 10)
  } catch (err) {
    error.value = t('Could not load the settings')
  } finally {
    loading.value = false
  }
}

async function restoreCard(card) {
  if (restoring.value || !data.value) return
  const previous = data.value.removedDashboardCards || []
  const nextCards = previous.filter((item) => item.id !== card.id)
  data.value.removedDashboardCards = nextCards
  restoring.value = true
  try {
    const result = await apiPost('/admin/dashboard/hidden', {
      hidden: JSON.stringify(nextCards.map((item) => item.id)),
    })
    if (!result.success) {
      data.value.removedDashboardCards = previous
      window.Nomen.toast(result.message || t('Save failed'), 'error')
    }
  } catch {
    data.value.removedDashboardCards = previous
    window.Nomen.toast(t('Save failed'), 'error')
  } finally {
    restoring.value = false
  }
}

async function save() {
  saving.value = true
  try {
    const result = await apiPost('/admin/settings', {
      login_2fa: form.login_2fa,
      cache_backend: form.cache_backend,
      api_nomen: form.api_nomen,
      update_auto: form.update_auto,
      update_notify_email: form.update_notify_email,
      policies: JSON.stringify(form.policies.filter((policy) => policy.url.trim())),
      additional_terms: JSON.stringify(form.additional_terms.filter((term) => term.label.trim() && term.url.trim())),
      registration_email_required: form.registration_email_required,
      registration_email_optional_confirm: form.registration_email_optional_confirm,
      registration_email_required_for_privileged: form.registration_email_required_for_privileged,
      registration_min_methods: form.registration_min_methods,
      registration_method_password: form.registration_method_password,
      registration_method_email: form.registration_method_email,
      registration_method_oauth: form.registration_method_oauth,
      registration_trust_oauth_email: form.registration_trust_oauth_email,
      account_show_disable_reason: form.account_show_disable_reason,
      account_appeal_enabled: form.account_appeal_enabled,
      account_appeal_user_replies: form.account_appeal_user_replies,
      account_appeal_message_limit: form.account_appeal_message_limit,
    })
    if (result.success) {
      window.Nomen.toast(result.message, 'success')
      await load()
    } else {
      window.Nomen.toast(result.message || t('Save failed'), 'error')
    }
  } finally {
    saving.value = false
  }
}

async function clearCache() {
  const ok = await window.Nomen.confirm(
    t('Clear cache'),
    t('Clear this site\'s cache? It is rebuilt on the next request.'),
    { confirmText: t('Clear'), cancelText: t('Cancel') },
  )
  if (!ok) return

  clearing.value = true
  try {
    const result = await apiPost('/admin/settings/cache/clear')
    if (result.success) {
      window.Nomen.toast(t('Cleared {:count} entries', { count: result.deleted }), 'success')
    } else {
      window.Nomen.toast(result.message || t('This backend does not support clearing'), 'error')
    }
  } catch (err) {
    window.Nomen.toast(t('This backend does not support clearing'), 'error')
  } finally {
    clearing.value = false
  }
}

function formatted(ts) {
  return ts ? formatTimestamp(ts, adminViewer.timeZone) : t('Never')
}

function scheduleText(task) {
  if (task.dailyAt) return t('Daily at {:time}', { time: task.dailyAt })
  const minutes = Math.round((task.every || 0) / 60)
  return minutes <= 1 ? t('Every minute') : t('Every {:count} min', { count: minutes })
}

function tickStale(ts) {
  return ts > 0 && Date.now() / 1000 - ts > 180
}

async function runTask(task) {
  if (!adminViewer.can?.['schedule.run']) {
    window.Nomen.toast(t('Running scheduled tasks requires a super administrator. Use the Nomen Sudo Mode terminal.'), 'error')
    return
  }
  try {
    const result = await apiPost('/admin/settings/schedule/run', { task: task.id })
    if (result.success) {
      window.Nomen.toast(t('Queued. It will run on the next tick (within a minute).'), 'success')
      await load()
    } else {
      window.Nomen.toast(result.message || t('Save failed'), 'error')
    }
  } catch (err) {
    window.Nomen.toast(t('Save failed'), 'error')
  }
}

async function checkUpdates() {
  checking.value = true
  try {
    const result = await apiPost('/admin/settings/update/check')
    if (result.success) {
      window.Nomen.toast(result.result?.message || t('Check complete'), result.result?.status === 'current' ? 'success' : 'info')
      await load()
    } else {
      window.Nomen.toast(result.message || t('Check failed'), 'error')
    }
  } catch (err) {
    window.Nomen.toast(t('Check failed'), 'error')
  } finally {
    checking.value = false
  }
}

function sleep(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms))
}

async function runUpdate() {
  if (!adminViewer.can?.['updates.install']) {
    window.Nomen.toast(t('Installing updates requires a super administrator. Use the Nomen Sudo Mode terminal.'), 'error')
    return
  }
  const version = data.value?.autoUpdate?.pending
  if (!version) return

  const ok = await window.Nomen.confirm(
    t('Update now to {:version}', { version }),
    t('Install version {:version} now? The site will be in maintenance mode for a moment.', { version }),
    { confirmText: t('Update now'), cancelText: t('Cancel') },
  )
  if (!ok) return

  updating.value = true
  try {
    const result = await apiPost('/admin/settings/update/run')
    if (!result.success) {
      window.Nomen.toast(result.message || t('Update failed'), 'error')
      updating.value = false
      return
    }
    window.Nomen.toast(result.message || t('The update is queued. The scheduler will start it within a minute.'), 'success')
    await pollUpdate(version)
  } catch (err) {
    window.Nomen.toast(t('Update failed'), 'error')
    updating.value = false
  }
}

async function pollVersion() {
  const response = await fetch(url('/api/admin/version'), {
    headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
    credentials: 'same-origin',
  })
  const type = response.headers.get('content-type') || ''
  // 维护模式会回 503 HTML；别像 apiGet 那样整页跳过去
  if (!response.ok || !type.includes('application/json')) return null
  return response.json()
}

async function pollUpdate(version) {
  for (let i = 0; i < 40; i++) {
    await sleep(3000)
    let info
    try {
      info = await pollVersion()
    } catch (err) {
      continue
    }
    if (!info) continue
    if (info.running || info.manualQueued) continue
    if (info.failed && info.failed.version === version) {
      window.Nomen.toast(t('The update failed: {:error}', { error: info.failed.reason || info.lastRun?.error || '' }), 'error')
      updating.value = false
      await load()
      return
    }
    if (!info.updateAvailable || info.pending !== version) {
      window.Nomen.toast(t('Updated to {:version}.', { version }), 'success')
      window.location.reload()
      return
    }
    if (i >= 25) {
      const message = info.lastCheckError
        ? t('The update failed: {:error}', { error: info.lastCheckError })
        : t('The update did not start. Check that the scheduler is running.')
      window.Nomen.toast(message, 'error')
      updating.value = false
      await load()
      return
    }
  }
  window.Nomen.toast(t('Still updating. Reload this page in a moment.'), 'info')
  updating.value = false
  await load()
}

// 只读的浏览器检查：结果只放在当前页面内存里，不 POST 回服务器、不改变任何状态。
// 服务器没有 CA / 连不上更新源时用，永远不能用来触发安装。
async function checkInBrowser() {
  const feed = data.value?.autoUpdate?.feed
  if (!feed) return

  browserChecking.value = true
  browserResult.value = null
  try {
    const response = await fetch(feed, {
      headers: { Accept: 'application/json' },
      cache: 'no-store',
      credentials: 'omit',
    })
    if (!response.ok) throw new Error('HTTP ' + response.status)
    const info = await response.json()
    const latest = String(info.version || '').trim()
    if (!/^\d+\.\d+\.\d+([.+-][0-9A-Za-z.-]+)?$/.test(latest)) throw new Error('bad version')

    const current = String(data.value?.autoUpdate?.currentVersion || '')
    browserResult.value = compareVersion(latest, current) > 0
      ? { status: 'newer', version: latest }
      : { status: 'current', version: latest }
  } catch (err) {
    browserResult.value = { status: 'error' }
  } finally {
    browserChecking.value = false
  }
}

function versionParts(value) {
  return String(value || '').replace(/\+.*$/, '').split('.').map((part) => parseInt(part, 10) || 0)
}

function compareVersion(a, b) {
  const left = versionParts(a)
  const right = versionParts(b)
  for (let i = 0; i < Math.max(left.length, right.length); i++) {
    const diff = (left[i] || 0) - (right[i] || 0)
    if (diff !== 0) return diff
  }
  const aStable = /^\d+\.\d+\.\d+$/.test(String(a || '').trim())
  const bStable = /^\d+\.\d+\.\d+$/.test(String(b || '').trim())
  if (aStable !== bStable) return aStable ? 1 : -1
  return 0
}

async function resetUpdate() {
  if (!adminViewer.can?.['updates.install']) {
    window.Nomen.toast(t('Resetting updates requires a super administrator. Use the Nomen Sudo Mode terminal.'), 'error')
    return
  }
  const ok = await window.Nomen.confirm(
    t('Reset the failed update state'),
    t('The updater will try the same version again on the next check.'),
    { confirmText: t('Reset'), cancelText: t('Cancel') },
  )
  if (!ok) return

  try {
    const result = await apiPost('/admin/settings/update/reset')
    if (result.success) {
      window.Nomen.toast(result.message, 'success')
      await load()
    } else {
      window.Nomen.toast(result.message || t('Save failed'), 'error')
    }
  } catch (err) {
    window.Nomen.toast(t('Save failed'), 'error')
  }
}

function priorityText(priority) {
  const labels = {
    security: t('Security update'),
    critical: t('Critical update'),
    normal: t('Normal update'),
    feature: t('Feature update'),
  }
  return labels[priority] || priority
}

function scopeText(scope) {
  if (scope === 'patch') return t('Patch releases only')
  if (scope === 'minor') return t('Same major version')
  return t('All releases')
}

function kindText(kind) {
  if (kind === 'patch') return t('patch update')
  if (kind === 'minor') return t('minor update')
  if (kind === 'major') return t('major update')
  return kind
}

function updateSchedule(au) {
  const check = au.checkAt ? t('Daily at {:time}', { time: au.checkAt }) : t('Every {:count} hours', { count: Math.max(1, Math.round((au.interval || 0) / 3600)) })
  let window = t('Any time')
  if (au.window) {
    window = au.windowMode === 'deny'
      ? t('Except {:window}', { window: au.window })
      : au.window
  }
  return `${check} · ${t('Install window:')} ${window}`
}

onMounted(load)
</script>

<template>
  <AdminPage :title="t('Settings')" :description="t('Site-level security and caching policy.')">
    <AdminAlert v-if="error" type="danger" :message="error" />
    <div v-else-if="loading" class="a-loading">{{ t('Loading…') }}</div>

    <template v-else-if="data">
      <AdminAlert v-if="!data.settingsReady" type="warning">
        {{ t('The database has not been upgraded yet (the site_settings table is missing). Run {:cmd} first.', { cmd: 'php bin/nomen upgrade' }) }}
      </AdminAlert>

      <form @submit.prevent="save">
        <AdminCard :title="t('Two-step verification at sign-in')">
          <p class="a-card__desc">
            {{ t('Ask users for a second step after the password. This is the site default; each user can override it.') }}
            <AdminBadge v-if="data.securityPolicy && data.securityPolicy.locked" tone="muted">{{ t('Locked') }}</AdminBadge>
          </p>
          <div class="a-radios">
            <label v-for="(label, value) in data.login2faOptions" :key="value" class="a-radio" :class="{ 'is-active': form.login_2fa === value }">
              <input v-model="form.login_2fa" type="radio" :value="value" :disabled="data.securityPolicy && data.securityPolicy.locked">
              <span>{{ label }}</span>
            </label>
          </div>
        </AdminCard>

        <AdminCard :title="t('Registration')">
          <p class="a-card__desc">{{ t('Applies to new accounts only.') }}</p>

          <label class="a-check">
            <input v-model="form.registration_email_required" type="checkbox" true-value="1" false-value="0">
            <span>{{ t('Require an email address at sign-up') }}</span>
          </label>
          <label v-if="form.registration_email_required === '0'" class="a-check">
            <input v-model="form.registration_email_optional_confirm" type="checkbox" true-value="1" false-value="0">
            <span>{{ t('Ask for confirmation before skipping the email') }}</span>
          </label>

          <div class="a-field">
            <span class="a-field__label">{{ t('Allowed sign-up methods') }}</span>
            <div class="a-checkgrid">
              <label v-for="(entry, method) in data.registration.methods" :key="method" class="a-check">
                <input
                  v-model="form['registration_method_' + method]"
                  type="checkbox"
                  true-value="1"
                  false-value="0"
                >
                <span>
                  {{ registrationMethodLabel(method) }}
                  <span v-if="!entry.capable" class="a-text--muted">({{ t('not available') }})</span>
                </span>
              </label>
            </div>
            <span class="a-field__hint">{{ t('Turn on the method\'s sign-in switch first.') }}</span>
          </div>

          <div class="a-field">
            <label class="a-field__label" for="registration-min-methods">{{ t('Minimum sign-in methods at sign-up') }}</label>
            <select id="registration-min-methods" v-model="form.registration_min_methods" class="a-input a-input--narrow">
              <option v-for="n in data.registration.min_options" :key="n" :value="String(n)">{{ n }}</option>
            </select>
            <span class="a-field__hint">{{ t('Only password, email code and third-party sign-in count. TOTP and recovery codes do not.') }}</span>
          </div>

          <div class="a-field">
            <label class="a-field__label" for="registration-trust-email">{{ t('Third-party emails') }}</label>
            <select id="registration-trust-email" v-model="form.registration_trust_oauth_email" class="a-input">
              <option value="never">{{ t('Always verify; never link an existing account by email') }}</option>
              <option value="verified">{{ t('Trust it when the provider says it is verified') }}</option>
              <option value="full">{{ t('Trust the provider\'s email as-is') }}</option>
            </select>
            <span class="a-field__hint">{{ t('Automatic linking by email is off unless you trust the provider.') }}</span>
          </div>
        </AdminCard>

        <AdminCard :title="t('Privileged accounts')">
          <p class="a-card__desc">{{ t('Applies to existing accounts. Accounts in any permission group must verify their own email before group permissions apply.') }}</p>
          <label class="a-check">
            <input v-model="form.registration_email_required_for_privileged" type="checkbox" true-value="1" false-value="0">
            <span>{{ t('Require a verified email for administrators and privileged accounts') }}</span>
          </label>
        </AdminCard>

        <AdminCard :title="t('Disabled accounts')">
          <label class="a-check">
            <input v-model="form.account_show_disable_reason" type="checkbox" true-value="1" false-value="0">
            <span>{{ t('Show the reason to the user') }}</span>
          </label>
          <label class="a-check">
            <input v-model="form.account_appeal_enabled" type="checkbox" true-value="1" false-value="0">
            <span>{{ t('Allow appeals') }}</span>
          </label>
          <label class="a-check">
            <input v-model="form.account_appeal_user_replies" type="checkbox" true-value="1" false-value="0">
            <span>{{ t('Allow users to reply to their appeals') }}</span>
          </label>
          <div class="a-field">
            <label class="a-field__label" for="account-appeal-message-limit">{{ t('Messages before an administrator replies (0 = unlimited)') }}</label>
            <input
              id="account-appeal-message-limit"
              v-model="form.account_appeal_message_limit"
              class="a-input a-input--narrow"
              type="number"
              min="0"
              max="1000"
              step="1"
            >
          </div>
        </AdminCard>

        <AdminCard :title="t('Cache')">
          <p class="a-card__desc">
            {{ t('Currently in use:') }} <AdminBadge tone="primary">{{ data.effectiveBackend }}</AdminBadge>
            <span v-if="data.backend === 'auto'" class="a-text--muted">{{ t('(Auto mode prefers Redis and falls back to files when Redis is unavailable.)') }}</span>
          </p>
          <select v-model="form.cache_backend" class="a-input a-input--narrow">
            <option v-for="(label, value) in data.cacheOptions" :key="value" :value="value">{{ label }}</option>
          </select>
          <p class="a-card__desc">
            {{ t('Only this site\'s keys are removed; other applications sharing the same Redis are untouched.') }}
          </p>
          <button class="a-btn" type="button" :disabled="clearing" @click="clearCache">
            {{ clearing ? t('Clearing…') : t('Clear cache') }}
          </button>
        </AdminCard>

        <AdminCard :title="t('Automatic updates')">
          <p class="a-card__desc">
            {{ t('Checks the release feed in the background, verifies the SHA-256, keeps a backup, and rolls back if anything goes wrong.') }}
          </p>
          <p class="a-card__desc a-text--muted">
            {{ t('Before changing config/autoupdate.php for special needs, turn automatic updates off first.') }}
          </p>

          <p class="a-card__desc">
            {{ t('Update feed:') }}
            <code class="a-mono">{{ data.autoUpdate.feed || t('Off') }}</code>
          </p>

          <AdminAlert v-if="!data.autoUpdate.feedConfigured" type="warning">
            {{ t('Update checks are turned off. Set feed in config/autoupdate.php to the official release source to turn them back on.') }}
          </AdminAlert>
          <AdminAlert v-else-if="!data.autoUpdate.zipAvailable || !data.autoUpdate.curlAvailable" type="warning">
            {{ t('Automatic updates need the PHP zip and curl extensions.') }}
          </AdminAlert>
          <AdminAlert v-else-if="!data.autoUpdate.writable" type="warning">
            {{ t('The web server user cannot write to the site directory. Updates started by this user will fail; if the scheduler runs as root (for example a root crontab), they still work.') }}
          </AdminAlert>
          <AdminAlert v-else-if="!data.autoUpdate.phpOk" type="warning">
            {{ t('This release needs a newer PHP version.') }}
          </AdminAlert>

          <AdminAlert v-if="data.autoUpdate.eol" type="warning">
            {{ t('This version is no longer supported. Update to at least {:version}.', { version: data.autoUpdate.eol.min_supported }) }}
          </AdminAlert>

          <AdminAlert v-if="data.autoUpdate.branchStatus === 'eol'" type="warning">
            {{ t('Branch {:branch} is no longer maintained.', { branch: data.autoUpdate.branch }) }}
            <template v-if="data.autoUpdate.upgradePath && data.autoUpdate.upgradePath.length">
              {{ t('Upgrade in order: {:path}.', { path: data.autoUpdate.upgradePath.join(' → ') }) }}
            </template>
          </AdminAlert>

          <label class="a-check">
            <input v-model="form.update_auto" type="checkbox" true-value="1" false-value="0" :disabled="!data.autoUpdate.feedConfigured">
            <span>{{ t('Enable automatic updates') }}</span>
          </label>

          <p class="a-card__desc">
            {{ t('Only patch releases are installed automatically by default. To allow the second or first digit, set scope to minor or major in config/autoupdate.php.') }}
          </p>

          <p class="a-card__desc">{{ t('Notification email') }}</p>
          <input v-model="form.update_notify_email" class="a-input" type="email" :placeholder="data.autoUpdate.effectiveNotifyEmail || t('Administrator address')">
          <p class="a-card__desc">{{ t('Leave empty to use the administrator address.') }}</p>

          <p class="a-text">
            {{ t('Current version:') }} <code class="a-mono">{{ data.autoUpdate.currentVersion }}</code>
            <template v-if="data.autoUpdate.latest">
              · {{ t('Latest:') }} <code class="a-mono">{{ data.autoUpdate.latest }}</code>
              <AdminBadge v-if="data.autoUpdate.pendingPriority" tone="muted">{{ priorityText(data.autoUpdate.pendingPriority) }}</AdminBadge>
            </template>
          </p>
          <p class="a-text a-text--muted">
            {{ t('Last check:') }} {{ formatted(data.autoUpdate.lastCheckAt) }}
            <template v-if="data.autoUpdate.lastCheckError"> — {{ data.autoUpdate.lastCheckError }}</template>
          </p>
          <p class="a-text a-text--muted">{{ updateSchedule(data.autoUpdate) }}</p>
          <p class="a-text a-text--muted">
            {{ t('Automatic scope:') }} {{ scopeText(data.autoUpdate.scope) }} ·
            {{ t('Minimum priority:') }} {{ priorityText(data.autoUpdate.minPriority) }}
          </p>

          <AdminAlert v-if="data.autoUpdate.failed" type="warning">
            {{ t('The last attempt for {:version} failed: {:error}', { version: data.autoUpdate.failed.version, error: data.autoUpdate.failed.reason }) }}
          </AdminAlert>
          <p v-else-if="data.autoUpdate.pending && data.autoUpdate.currentStable === false" class="a-text">
            {{ t('This is a pre-release version. It will not be updated automatically; update to {:version} manually.', { version: data.autoUpdate.pending }) }}
          </p>
          <p v-else-if="data.autoUpdate.pending && !data.autoUpdate.pendingAuto" class="a-text">
            {{ t('Version {:version} is a {:kind}; it will not be installed automatically. Update it manually.', { version: data.autoUpdate.pending, kind: kindText(data.autoUpdate.pendingKind) }) }}
          </p>
          <p v-else-if="data.autoUpdate.pending && !data.autoUpdate.enabled" class="a-text">
            {{ t('Version {:version} is available. Turn on automatic updates to install it in the background.', { version: data.autoUpdate.pending }) }}
          </p>
          <p v-else-if="data.autoUpdate.pending && !data.autoUpdate.inWindow" class="a-text">
            {{ t('Version {:version} is waiting for the maintenance window.', { version: data.autoUpdate.pending }) }}
          </p>
          <p v-else-if="data.autoUpdate.pending" class="a-text">
            {{ t('Version {:version} will be installed by the next scheduled check.', { version: data.autoUpdate.pending }) }}
          </p>

          <div class="a-form__actions">
            <button
              v-if="data.autoUpdate.pending && adminViewer.can?.['updates.install']"
              class="a-btn"
              type="button"
              :disabled="updating || data.autoUpdate.running || data.autoUpdate.manualQueued"
              @click="runUpdate"
            >
              {{ updating || data.autoUpdate.running || data.autoUpdate.manualQueued
                ? t('Updating…')
                : t('Update now to {:version}', { version: data.autoUpdate.pending }) }}
            </button>
            <button class="a-btn" type="button" :disabled="checking || !data.autoUpdate.feedConfigured" @click="checkUpdates">
              {{ checking ? t('Checking…') : t('Check now') }}
            </button>
            <button
              v-if="data.autoUpdate.feed"
              class="a-btn a-btn--ghost"
              type="button"
              :disabled="browserChecking"
              @click="checkInBrowser"
            >
              {{ browserChecking ? t('Checking…') : t('Check in the browser') }}
            </button>
            <button
              v-if="data.autoUpdate.failed && adminViewer.can?.['updates.install']"
              class="a-btn a-btn--ghost"
              type="button"
              @click="resetUpdate"
            >
              {{ t('Reset the failed update state') }}
            </button>
          </div>

          <p v-if="data.autoUpdate.pending && !adminViewer.can?.['updates.install']" class="a-text a-text--muted">
            {{ t('Installing updates requires a super administrator. Open Terminal from the sidebar and run update run.') }}
          </p>

          <AdminAlert v-if="browserResult?.status === 'newer'" type="warning">
            {{ t('Your browser found version {:version}. The server could not check by itself; this notice is informational only and cannot install anything.', { version: browserResult.version }) }}
          </AdminAlert>
          <p v-else-if="browserResult?.status === 'current'" class="a-text a-text--muted">
            {{ t('Your browser confirms this is the latest version.') }}
          </p>
          <p v-else-if="browserResult?.status === 'error'" class="a-text a-text--muted">
            {{ t('The browser could not reach the update source either.') }}
          </p>
          <p v-if="data.autoUpdate.feed" class="a-text a-text--muted">
            {{ t('Browser checks only read the public release feed; they never write anything back to this site.') }}
          </p>

          <p class="a-text">
            {{ t('Mail is configured:') }}
            <AdminBadge :tone="data.autoUpdate.mailConfigured ? 'success' : 'danger'">
              {{ data.autoUpdate.mailConfigured ? t('Configured') : t('Not configured') }}
            </AdminBadge>
          </p>

        </AdminCard>

        <AdminCard :title="t('Update log')">
          <UpdateLogPanel :running="!!data.autoUpdate.running" />
        </AdminCard>

        <AdminCard :title="t('Scheduled tasks')">
          <p class="a-card__desc">{{ t('Background tasks registered by the core and plugins. Without the cron entry everything still works; tasks just wait until you run them by hand.') }}</p>

          <AdminAlert v-if="!data.schedule.ready" type="warning">
            {{ t('The scheduled_tasks table is missing. Run {:cmd} first.', { cmd: 'php bin/nomen upgrade' }) }}
          </AdminAlert>
          <AdminAlert v-else-if="data.schedule.lastTick === 0" type="warning">
            {{ t('The scheduler has not run yet. Add the cron entry below.') }}
          </AdminAlert>
          <AdminAlert v-else-if="tickStale(data.schedule.lastTick)" type="warning">
            {{ t('Cron is not running (last tick: {:time}).', { time: formatted(data.schedule.lastTick) }) }}
          </AdminAlert>
          <p v-else class="a-text--muted">{{ t('Last tick: {:time}', { time: formatted(data.schedule.lastTick) }) }}</p>

          <p class="a-text">{{ t('Add this line to the server\'s crontab:') }}</p>
          <code class="a-code">{{ data.schedule.crontab }}</code>

          <div v-if="data.schedule.tasks.length" class="a-table-wrap">
            <table class="a-table a-table--cards">
              <thead>
                <tr>
                  <th>{{ t('Task') }}</th>
                  <th>{{ t('Schedule') }}</th>
                  <th>{{ t('Last run') }}</th>
                  <th>{{ t('Next run') }}</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="task in data.schedule.tasks" :key="task.id">
                  <td :data-label="t('Task')">
                    <strong>{{ task.label }}</strong>
                    <div class="a-mono a-text--muted">{{ task.id }}</div>
                  </td>
                  <td :data-label="t('Schedule')">{{ scheduleText(task) }}</td>
                  <td :data-label="t('Last run')">{{ formatted(task.lastRun) }}</td>
                  <td :data-label="t('Next run')">{{ formatted(task.nextRun) }}</td>
                  <td :data-label="t('Actions')">
                    <AdminBadge v-if="task.status === 'error'" tone="danger">{{ t('Failed') }}</AdminBadge>
                    <AdminBadge v-else-if="task.status === 'running'" tone="primary">{{ t('Running') }}</AdminBadge>
                    <AdminBadge v-else-if="task.status === 'ok'" tone="success">{{ t('OK') }}</AdminBadge>
                    <button
                      v-if="adminViewer.can?.['schedule.run']"
                      class="a-btn a-btn--sm"
                      type="button"
                      @click="runTask(task)"
                    >{{ t('Run now') }}</button>
                    <span v-else class="a-text--muted">{{ t('Requires Nomen Sudo Mode') }}</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </AdminCard>

        <AdminCard :title="t('Site API')">
          <p class="a-card__desc">
            {{ t('Read-only API at {:endpoint}. Actions go in the query string, for example {:example}. Site info and documentation pages are public; modules a plugin marks as sensitive require an administrator.', { endpoint: data.apiEndpoint, example: 'action=query&meta=siteinfo' }) }}
          </p>
          <label class="a-check">
            <input v-model="form.api_nomen" type="checkbox" true-value="1" false-value="0">
            <span>{{ t('Turn on the site API') }}</span>
          </label>
        </AdminCard>

        <AdminCard :title="t('Policies')">
          <div v-for="(policy, i) in form.policies" :key="'policy-' + i" class="a-link-row">
            <select v-model="policy.role" class="a-input">
              <option value="privacy">{{ t('Privacy Policy') }}</option>
              <option value="terms">{{ t('Terms of Service') }}</option>
              <option value="other">{{ t('Other') }}</option>
            </select>
            <input v-model="policy.label" class="a-input" type="text" :placeholder="t('Label')">
            <input v-model="policy.url" class="a-input" type="url" :placeholder="t('URL')">
          </div>
          <p class="a-card__desc">{{ t('Additional terms') }}</p>
          <div v-for="(term, i) in form.additional_terms" :key="'term-' + i" class="a-link-row a-link-row--terms">
            <input v-model="term.label" class="a-input" type="text" :placeholder="t('Label')">
            <input v-model="term.url" class="a-input" type="url" :placeholder="t('URL')">
            <button class="a-btn a-btn--ghost" type="button" @click="form.additional_terms.splice(i, 1)">{{ t('Remove') }}</button>
          </div>
          <button class="a-btn" type="button" @click="form.additional_terms.push(emptyTerm())">{{ t('Add') }}</button>
        </AdminCard>

        <AdminCard :title="t('Removed overview cards')">
          <p v-if="!data.removedDashboardCards?.length" class="a-text a-text--muted">{{ t('No removed overview cards.') }}</p>
          <div v-else>
            <div
              v-for="card in data.removedDashboardCards"
              :key="card.id"
              style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 0;"
            >
              <span>{{ card.label }}</span>
              <button class="a-btn a-btn--sm" type="button" :disabled="restoring" @click="restoreCard(card)">{{ t('Restore') }}</button>
            </div>
          </div>
        </AdminCard>

        <AdminCard :title="t('Email')">
          <p class="a-text">
            {{ t('Mail is configured:') }} <AdminBadge :tone="data.mailConfigured ? 'success' : 'danger'">{{ data.mailConfigured ? t('Configured') : t('Not configured') }}</AdminBadge>
          </p>
          <p class="a-text a-text--muted">{{ t('Mail settings live in config/email.php and .env. Changes apply immediately; there is nothing to save here.') }}</p>
        </AdminCard>

        <div class="a-form__actions">
          <button class="a-btn a-btn--primary" type="submit" :disabled="saving">{{ saving ? t('Saving…') : t('Save settings') }}</button>
        </div>
      </form>
    </template>
  </AdminPage>
</template>
