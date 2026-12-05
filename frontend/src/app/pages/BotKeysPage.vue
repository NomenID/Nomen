<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed, reactive, ref, watch } from 'vue'
import { apiPost } from '../api'
import { toast } from '../../lib/toast.js'
import { usePageData } from '../usePageData.js'
import { useT } from '../../composables/useT.js'
import BotScopeEditor from './BotScopeEditor.vue'
import FullAccessDialog from '../../components/FullAccessDialog.vue'

const { t } = useT()
const { data, reload } = usePageData('bot')

const audiences = computed(() => data.value?.audiences || [])
const keys = computed(() => data.value?.keys || [])
const pending = computed(() => data.value?.pending || [])
const events = computed(() => data.value?.events || [])
const ttl = computed(() => data.value?.ttl || { default: 30, max: 90, options: [], allow_never: false, max_date: '' })

const today = new Date().toISOString().slice(0, 10)

const form = reactive({ name: '', expiry: 'd:30', date: '', platforms: {}, full_access: false })
const saving = ref(false)
const newKey = ref(null)
const copied = ref(false)

const editingUid = ref('')
const editName = ref('')
const editState = ref({})
const editFullAccess = ref(false)
const editSaving = ref(false)

const fullDialog = reactive({ open: false, target: 'create' })

const fullPlatforms = computed(() => {
  const state = fullDialog.target === 'create' ? form.platforms : editState.value
  return audiences.value.filter((audience) => state[audience.id]?.enabled).map((audience) => audience.label)
})

const initials = ref(false)

watch(
  data,
  (value) => {
    if (!value || initials.value) return
    initials.value = true
    form.expiry = 'd:' + (Number(ttl.value.default) || 30)
    form.platforms = emptyState()
    const first = audiences.value[0]
    if (first) form.platforms[first.id].enabled = true
  },
  { immediate: true },
)

function emptyState() {
  const out = {}
  for (const audience of audiences.value) {
    out[audience.id] = { enabled: false, scopes: [], sites: [], allSites: false }
  }
  return out
}

function stateFromKey(key) {
  const out = emptyState()
  for (const platform of key.platforms) {
    // 站点后来把某个平台从配置里撤掉了：编辑时不再提交它，免得服务端报未知平台
    if (!out[platform.id]) continue
    const sites = Array.isArray(platform.sites) ? platform.sites : []
    out[platform.id] = {
      enabled: true,
      scopes: [...(platform.scopes || [])],
      sites: sites.filter((site) => site !== '*'),
      allSites: sites.includes('*'),
    }
  }
  return out
}

function buildPlatforms(state) {
  const platforms = {}
  for (const [id, row] of Object.entries(state)) {
    if (!row.enabled) continue
    platforms[id] = {
      scopes: row.scopes.filter((scope) => scope !== 'own'),
      sites: row.allSites ? ['*'] : row.sites,
    }
  }
  return platforms
}

function expiryInput() {
  if (form.expiry === 'never') return { mode: 'never' }
  if (form.expiry === 'custom') return { mode: 'date', date: form.date }
  return { mode: 'days', days: Number(String(form.expiry).replace('d:', '')) || ttl.value.default }
}

function onFullToggle(event, target) {
  const next = !!event.target.checked
  if (!next) {
    if (target === 'create') form.full_access = false
    else editFullAccess.value = false
    return
  }

  // 勾选框先退回去，读满 5 秒再真正打开
  event.target.checked = false
  fullDialog.target = target
  fullDialog.open = true
}

function confirmFullAccess() {
  if (fullDialog.target === 'create') form.full_access = true
  else editFullAccess.value = true
  fullDialog.open = false
}

function cancelFullAccess() {
  if (fullDialog.target === 'create') form.full_access = false
  else editFullAccess.value = false
  fullDialog.open = false
}

async function create() {
  if (saving.value) return
  const platforms = buildPlatforms(form.platforms)
  if (!Object.keys(platforms).length) {
    toast(t('Pick at least one platform'), 'warning')
    return
  }
  if (form.expiry === 'custom' && !form.date) {
    toast(t('Pick an end date'), 'warning')
    return
  }

  saving.value = true
  try {
    const result = await apiPost('/bot/keys', {
      payload: JSON.stringify({
        name: form.name,
        platforms,
        expiry: expiryInput(),
        full_access: form.full_access,
      }),
    })
    if (!result.success) {
      toast(result.message || t('Create failed'), 'error')
      return
    }
    newKey.value = { token: result.data.token, name: result.data.key.name }
    copied.value = false
    form.name = ''
    form.full_access = false
    form.platforms = emptyState()
    const first = audiences.value[0]
    if (first) form.platforms[first.id].enabled = true
    toast(result.message, 'success')
    await reload()
  } catch (err) {
    toast(err.message || t('Network error'), 'error')
  } finally {
    saving.value = false
  }
}

async function copyToken() {
  if (!newKey.value) return
  try {
    await navigator.clipboard.writeText(newKey.value.token)
    copied.value = true
    setTimeout(() => { copied.value = false }, 1500)
  } catch (err) {
    toast(t('Copy failed — select the key and copy it manually'), 'warning')
  }
}

function startEdit(key) {
  editingUid.value = key.uid
  editName.value = key.name
  editState.value = stateFromKey(key)
  editFullAccess.value = !!key.full_access
}

function cancelEdit() {
  editingUid.value = ''
}

async function saveEdit(key) {
  if (editSaving.value) return
  const platforms = buildPlatforms(editState.value)
  if (!Object.keys(platforms).length) {
    toast(t('Pick at least one platform'), 'warning')
    return
  }

  editSaving.value = true
  try {
    const result = await apiPost(`/bot/keys/${key.uid}`, {
      payload: JSON.stringify({
        name: editName.value,
        platforms,
        full_access: editFullAccess.value,
      }),
    })
    if (!result.success) {
      toast(result.message || t('Save failed'), 'error')
      return
    }
    toast(result.message, 'success')
    editingUid.value = ''
    await reload()
  } catch (err) {
    toast(err.message || t('Network error'), 'error')
  } finally {
    editSaving.value = false
  }
}

async function revoke(key) {
  if (!window.Nomen || typeof window.Nomen.confirm !== 'function') return
  const ok = await window.Nomen.confirm(
    t('Revoke key'),
    t('Requests with “{:name}” stop working immediately. This cannot be undone.', { name: key.name }),
    { danger: true, confirmText: t('Revoke'), cancelText: t('Cancel') },
  )
  if (!ok) return

  const result = await apiPost(`/bot/keys/${key.uid}/revoke`)
  toast(result.message, result.success ? 'success' : 'error')
  if (result.success) await reload()
}

async function remove(key) {
  if (!window.Nomen || typeof window.Nomen.confirm !== 'function') return
  const ok = await window.Nomen.confirm(
    t('Delete key'),
    t('“{:name}” will be removed from this list. Activity records stay.', { name: key.name }),
    { danger: true, confirmText: t('Delete'), cancelText: t('Cancel') },
  )
  if (!ok) return

  const result = await apiPost(`/bot/keys/${key.uid}/delete`)
  toast(result.message, result.success ? 'success' : 'error')
  if (result.success) await reload()
}
</script>

<template>
  <div class="botk">
    <header class="botk-head">
      <h2>{{ t('Bot keys') }}</h2>
      <p class="form-hint">{{ t('Keys let a script, CI job or AI tool act for you. Writes on this site still need your approval.') }}</p>
    </header>

    <section v-if="newKey" class="botk-once">
      <h3>{{ t('Copy this key now') }}</h3>
      <p class="form-hint">{{ t('It is shown once. Store it in the tool, not in a repository.') }}</p>
      <div class="botk-once__line">
        <code>{{ newKey.token }}</code>
        <button type="button" class="btn btn-secondary btn-sm" @click="copyToken">{{ copied ? t('Copied') : t('Copy') }}</button>
      </div>
      <p class="form-hint">{{ newKey.name }}</p>
    </section>

    <section v-if="data" class="botk-section">
      <h3>{{ t('Create a key') }}</h3>
      <form class="botk-form" @submit.prevent="create">
        <div class="form-group">
          <label for="botk-name">{{ t('Name') }}</label>
          <input id="botk-name" v-model="form.name" type="text" maxlength="80" required
                 :placeholder="t('e.g. Cursor on my laptop')">
        </div>

        <div class="form-group">
          <span class="botk-label">{{ t('Platforms') }}</span>
          <BotScopeEditor :audiences="audiences" :model="form.platforms" id-prefix="new" />
        </div>

        <div class="form-group botk-full">
          <label class="botk-check">
            <input type="checkbox" :checked="form.full_access" @change="onFullToggle($event, 'create')">
            <span>{{ t('Allow full access') }}</span>
          </label>
          <p class="form-hint">{{ t('Write actions from this key will run without asking you.') }}</p>
        </div>

        <div class="botk-expiry">
          <div class="form-group">
            <label for="botk-expiry">{{ t('Expires') }}</label>
            <select id="botk-expiry" v-model="form.expiry">
              <option v-for="days in ttl.options" :key="days" :value="'d:' + days">{{ t('{:n} days', { n: days }) }}</option>
              <option value="custom">{{ t('Pick a date') }}</option>
              <option v-if="ttl.allow_never" value="never">{{ t('Never expires') }}</option>
            </select>
          </div>
          <div v-if="form.expiry === 'custom'" class="form-group">
            <label for="botk-date">{{ t('End date') }}</label>
            <input id="botk-date" v-model="form.date" type="date" :min="today" :max="ttl.max_date">
          </div>
          <p class="form-hint botk-expiry__hint">{{ t('Fixed when the key is created — it cannot be changed later.') }}</p>
        </div>

        <div>
          <button type="submit" class="btn btn-primary" :disabled="saving">
            {{ saving ? t('Creating...') : t('Create key') }}
          </button>
        </div>
      </form>
    </section>

    <section class="botk-section">
      <h3>{{ t('Your keys') }}</h3>
      <p v-if="!keys.length" class="form-hint">{{ t('No keys yet.') }}</p>

      <article v-for="key in keys" :key="key.uid" class="botk-key">
        <div class="botk-key__main">
          <div class="botk-key__title">
            <strong>{{ key.name }}</strong>
            <span class="botk-badge" :class="'botk-badge--' + key.status">{{ key.status_label }}</span>
            <span v-if="key.full_access" class="botk-badge botk-badge--full">{{ t('Full access') }}</span>
          </div>
          <div class="botk-key__meta">
            <code>{{ key.prefix }}…</code>
            <span v-for="platform in key.platforms" :key="platform.id">{{ platform.label }}</span>
            <span>{{ t('Created') }} {{ key.created_label }}</span>
            <span>{{ key.never_expires ? t('Never expires') : t('Expires') + ' ' + key.expires_label }}</span>
            <span v-if="key.full_access">{{ t('Writes run without approval') }}</span>
            <span v-if="key.last_used_label">{{ t('Last used') }} {{ key.last_used_label }}</span>
          </div>
          <div class="botk-key__perms">
            <span v-for="platform in key.platforms" :key="platform.id + '-perm'" class="botk-perm">
              <b>{{ platform.label }}</b>
              <span v-for="perm in platform.permissions" :key="perm.label">{{ perm.label }} · {{ perm.level_label }}</span>
              <span v-if="platform.sites && platform.sites.length">
                {{ platform.sites.includes('*') ? t('All sites') : t('Sites') + ': ' + platform.sites.join(', ') }}
              </span>
            </span>
          </div>
        </div>

        <div class="botk-key__actions">
          <template v-if="key.status === 'active'">
            <button type="button" class="btn btn-sm btn-secondary" @click="startEdit(key)">{{ t('Edit') }}</button>
            <button type="button" class="btn btn-sm btn-danger-outline" @click="revoke(key)">{{ t('Revoke') }}</button>
          </template>
          <button v-else type="button" class="btn btn-sm btn-danger-outline" @click="remove(key)">{{ t('Delete') }}</button>
        </div>

        <div v-if="editingUid === key.uid" class="botk-edit">
          <div class="form-group">
            <label :for="'botk-rename-' + key.uid">{{ t('Name') }}</label>
            <input :id="'botk-rename-' + key.uid" v-model="editName" type="text" maxlength="80">
          </div>

          <div class="form-group">
            <span class="botk-label">{{ t('Platforms') }}</span>
            <BotScopeEditor
              :audiences="audiences"
              :model="editState"
              :locked="key.audience_limit"
              :id-prefix="key.uid"
            />
          </div>

          <div class="form-group botk-full">
            <label class="botk-check">
              <input type="checkbox" :checked="editFullAccess" @change="onFullToggle($event, 'edit')">
              <span>{{ t('Allow full access') }}</span>
            </label>
            <p class="form-hint">{{ t('Write actions from this key will run without asking you.') }}</p>
          </div>

          <p class="form-hint">
            {{ key.never_expires ? t('Never expires') : t('Expires') + ' ' + key.expires_label }}
            · {{ t('Expiry is fixed at creation.') }}
          </p>

          <div class="botk-edit__actions">
            <button type="button" class="btn btn-primary btn-sm" :disabled="editSaving" @click="saveEdit(key)">
              {{ editSaving ? t('Saving...') : t('Save') }}
            </button>
            <button type="button" class="btn btn-secondary btn-sm" @click="cancelEdit">{{ t('Cancel') }}</button>
          </div>
        </div>
      </article>
    </section>

    <section class="botk-section">
      <h3>{{ t('Waiting for you') }}</h3>
      <p v-if="!pending.length" class="form-hint">{{ t('Nothing to approve.') }}</p>
      <div v-for="item in pending" :key="item.uid" class="botk-row">
        <div>
          <strong>{{ item.action }}</strong>
          <small>{{ item.key_name }} · {{ t('Expires') }} {{ item.expires_label }}</small>
        </div>
        <a class="btn btn-secondary btn-sm" :href="item.url">{{ t('Review') }}</a>
      </div>
    </section>

    <section class="botk-section">
      <h3>{{ t('Recent activity') }}</h3>
      <p v-if="!events.length" class="form-hint">{{ t('No activity yet.') }}</p>
      <div v-else class="botk-table-wrap">
        <table class="botk-table">
          <thead>
            <tr>
              <th>{{ t('Time') }}</th>
              <th>{{ t('Action') }}</th>
              <th>{{ t('Status') }}</th>
              <th>{{ t('IP') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(event, index) in events" :key="index">
              <td>{{ event.time }}</td>
              <td><code>{{ event.action }}</code></td>
              <td>{{ event.status }}</td>
              <td>{{ event.ip }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <FullAccessDialog
      :open="fullDialog.open"
      :platforms="fullPlatforms"
      :seconds="5"
      @confirm="confirmFullAccess"
      @cancel="cancelFullAccess"
    />
  </div>
</template>

<style scoped>
.botk {
  display: flex;
  flex-direction: column;
  gap: var(--space-6);
}

.botk-head h2 {
  margin: 0 0 var(--space-1);
}

.botk-section {
  padding-top: var(--space-4);
  border-top: 1px solid var(--color-border);
}

.botk-section h3 {
  margin: 0 0 var(--space-3);
  font-size: var(--text-lg);
}

.botk-label {
  display: block;
  margin-bottom: var(--space-2);
  font-size: var(--text-sm);
  font-weight: 600;
}

.botk-form {
  display: flex;
  flex-direction: column;
  gap: var(--space-4);
}

.botk-full {
  padding: var(--space-3);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-bg-secondary);
}

.botk-full .form-hint {
  margin: var(--space-2) 0 0;
}

.botk-expiry {
  display: flex;
  flex-wrap: wrap;
  gap: var(--space-3);
  align-items: flex-end;
}

.botk-expiry .form-group {
  min-width: 150px;
}

.botk-expiry__hint {
  flex-basis: 100%;
  margin: 0;
}

.botk-once {
  padding: var(--space-4);
  border: 1px solid var(--color-primary);
  border-radius: var(--radius-md);
  background: var(--color-primary-light);
}

.botk-once h3 {
  margin: 0 0 var(--space-1);
  font-size: var(--text-md);
}

.botk-once__line {
  display: flex;
  gap: var(--space-2);
  align-items: center;
  margin: var(--space-3) 0;
}

.botk-once__line code {
  flex: 1;
  min-width: 0;
  padding: var(--space-2) var(--space-3);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  background: var(--color-bg);
  font-family: var(--font-mono);
  font-size: var(--text-xs);
  overflow-wrap: anywhere;
  user-select: all;
}

.botk-key {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: var(--space-3);
  padding: var(--space-4);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-bg-secondary);
}

.botk-key + .botk-key {
  margin-top: var(--space-3);
}

.botk-key__title {
  display: flex;
  align-items: center;
  gap: var(--space-2);
  flex-wrap: wrap;
}

.botk-key__meta {
  display: flex;
  flex-wrap: wrap;
  gap: var(--space-1) var(--space-3);
  margin-top: var(--space-1);
  font-size: var(--text-xs);
  color: var(--color-text-muted);
}

.botk-key__meta code {
  font-family: var(--font-mono);
}

.botk-key__perms {
  display: flex;
  flex-direction: column;
  gap: var(--space-1);
  margin-top: var(--space-2);
}

.botk-perm {
  display: flex;
  flex-wrap: wrap;
  gap: var(--space-2);
  font-size: var(--text-xs);
  color: var(--color-text-muted);
}

.botk-perm b {
  color: var(--color-text);
  font-weight: 600;
}

.botk-key__actions {
  display: flex;
  gap: var(--space-2);
  align-items: flex-start;
}

.botk-edit {
  grid-column: 1 / -1;
  padding-top: var(--space-3);
  border-top: 1px solid var(--color-border);
  display: flex;
  flex-direction: column;
  gap: var(--space-3);
}

.botk-edit__actions {
  display: flex;
  gap: var(--space-2);
}

.botk-badge {
  padding: 1px 8px;
  border: 1px solid var(--color-border);
  border-radius: 999px;
  font-size: var(--text-2xs);
  color: var(--color-text-muted);
}

.botk-badge--active {
  border-color: var(--color-success);
  color: var(--color-success);
}

.botk-badge--expired {
  border-color: var(--color-warning);
  color: var(--color-warning);
}

.botk-badge--revoked,
.botk-badge--full {
  border-color: var(--color-danger);
  color: var(--color-danger);
}

.botk-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--space-3);
  padding: var(--space-3) 0;
  border-bottom: 1px solid var(--color-border);
}

.botk-row small {
  display: block;
  color: var(--color-text-muted);
  font-size: var(--text-xs);
}

.botk-table-wrap {
  overflow-x: auto;
}

.botk-table {
  width: 100%;
  border-collapse: collapse;
  font-size: var(--text-xs);
}

.botk-table th,
.botk-table td {
  padding: var(--space-2) var(--space-3);
  border-bottom: 1px solid var(--color-border);
  text-align: left;
}

.botk-table th {
  color: var(--color-text-muted);
  font-weight: 600;
  white-space: nowrap;
}

@media (max-width: 640px) {
  .botk-key {
    grid-template-columns: 1fr;
  }

  .botk-key__actions {
    justify-content: flex-start;
  }
}
</style>
