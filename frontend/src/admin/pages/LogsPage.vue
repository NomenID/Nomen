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
import { apiGet } from '../../app/api'
import { useT } from '../../composables/useT.js'
import AdminPage from '../components/AdminPage.vue'
import AdminCard from '../components/AdminCard.vue'
import AdminBadge from '../components/AdminBadge.vue'
import AdminEmpty from '../components/AdminEmpty.vue'
import AdminAlert from '../components/AdminAlert.vue'
import AdminPagination from '../components/AdminPagination.vue'

const MUTE_KEY = 'nomen.admin.log.mutes'
const { t } = useT()
const route = useRoute()
const router = useRouter()
const loading = ref(true)
const error = ref('')
const data = ref(null)
const mutes = ref(loadMutes())
const filters = reactive({
  level: '',
  category: '',
  action: '',
  actor_type: '',
  actor: '',
  target: '',
  q: '',
  from: '',
  to: '',
  dir: '',
})

const actionOptions = computed(() => {
  const all = data.value?.actions || {}
  if (!filters.category) return all
  const out = {}
  for (const [key, label] of Object.entries(all)) {
    if (key.startsWith(filters.category + '.')) out[key] = label
  }
  return out
})

const levelCounts = computed(() => data.value?.level_counts || {})
const allCount = computed(() => {
  return Object.values(levelCounts.value).reduce((sum, value) => sum + Number(value || 0), 0)
})

function loadMutes() {
  try {
    const raw = JSON.parse(localStorage.getItem(MUTE_KEY) || '[]')
    return Array.isArray(raw) ? raw.filter((item) => typeof item === 'string').slice(0, 50) : []
  } catch {
    return []
  }
}

function saveMutes() {
  localStorage.setItem(MUTE_KEY, JSON.stringify(mutes.value))
}

function buildParams(page = 1) {
  const params = new URLSearchParams()
  for (const [key, value] of Object.entries(filters)) {
    if (value) params.set(key === 'q' ? 'q' : key, value)
  }
  if (mutes.value.length) params.set('hide', mutes.value.join(','))
  if (page > 1) params.set('page', String(page))
  return params
}

async function load(page = 1) {
  loading.value = true
  error.value = ''
  const params = buildParams(page)
  try {
    data.value = await apiGet('/api/admin/logs' + (params.toString() ? '?' + params : ''))
    router.replace({ path: '/admin/logs', query: Object.fromEntries(params) })
  } catch (err) {
    error.value = t('Could not load the log')
  } finally {
    loading.value = false
  }
}

function setLevel(level) {
  filters.level = level
  load(1)
}

function reset() {
  for (const key of Object.keys(filters)) filters[key] = ''
  load(1)
}

function mute(action) {
  if (!action || mutes.value.includes(action)) return
  mutes.value = [...mutes.value, action].slice(0, 50)
  saveMutes()
  load(1)
}

function unmute(action) {
  mutes.value = mutes.value.filter((item) => item !== action)
  saveMutes()
  load(1)
}

function actionLabel(action) {
  return data.value?.actions?.[action] || action
}

function exportUrl() {
  const params = buildParams(1)
  return '/admin/logs/export' + (params.toString() ? '?' + params : '')
}

function badgeTone(level) {
  return { white: 'muted', blue: 'primary', amber: 'warning', red: 'danger' }[level] || 'muted'
}

function applyQuery() {
  for (const key of Object.keys(filters)) {
    const value = route.query[key]
    if (typeof value === 'string') filters[key] = value
  }
  const hide = route.query.hide
  if (typeof hide === 'string' && hide) {
    const extra = hide.split(',').filter((item) => /^[a-z0-9._-]{1,64}$/i.test(item))
    mutes.value = [...new Set([...mutes.value, ...extra])].slice(0, 50)
    saveMutes()
  }
}

onMounted(() => {
  applyQuery()
  load(Number(route.query.page) || 1)
})
</script>

<template>
  <AdminPage :title="t('Activity log')" :description="t('Audit trail of user and administrator actions.')">
    <template #actions>
      <a class="a-btn a-btn--ghost" :href="exportUrl()">{{ t('Export CSV') }}</a>
      <span v-if="data" class="a-count">{{ t('{:total} entries', { total: data.pagination.total }) }}</span>
    </template>

    <AdminAlert v-if="error" type="danger" :message="error" />

    <AdminCard>
      <div class="a-levels" role="group" :aria-label="t('Level')">
        <button
          type="button"
          class="a-level-chip"
          :class="{ 'is-active': !filters.level }"
          @click="setLevel('')"
        >
          <span class="a-level-dot a-level-dot--all" aria-hidden="true" />
          {{ t('All') }}
          <span class="a-level-count">{{ allCount }}</span>
        </button>
        <button
          v-for="(label, key) in data?.levels || {}"
          :key="key"
          type="button"
          class="a-level-chip"
          :class="[`a-level-chip--${key}`, { 'is-active': filters.level === key }]"
          @click="setLevel(key)"
        >
          <span class="a-level-dot" :class="`a-level-dot--${key}`" aria-hidden="true" />
          {{ label }}
          <span class="a-level-count">{{ levelCounts[key] || 0 }}</span>
        </button>
      </div>

      <div v-if="mutes.length" class="a-mute-bar">
        <span class="a-mute-bar__label">{{ t('Muted') }}</span>
        <button
          v-for="action in mutes"
          :key="action"
          type="button"
          class="a-mute-chip"
          :title="t('Unmute')"
          @click="unmute(action)"
        >
          {{ actionLabel(action) }} <span aria-hidden="true">×</span>
        </button>
      </div>

      <form class="a-filters a-filters--wrap" @submit.prevent="load(1)">
        <select v-model="filters.category" class="a-input">
          <option value="">{{ t('All categories') }}</option>
          <option v-for="(label, key) in data?.categories || {}" :key="key" :value="key">{{ label }}</option>
        </select>
        <select v-model="filters.action" class="a-input">
          <option value="">{{ t('All actions') }}</option>
          <option v-for="(label, key) in actionOptions" :key="key" :value="key">{{ label }}</option>
        </select>
        <select v-model="filters.actor_type" class="a-input">
          <option value="">{{ t('All actor types') }}</option>
          <option value="user">{{ t('User') }}</option>
          <option value="admin">{{ t('Administrator') }}</option>
          <option value="system">{{ t('System') }}</option>
        </select>
        <input v-model="filters.actor" class="a-input" type="text" :placeholder="t('Actor')">
        <input v-model="filters.target" class="a-input" type="text" :placeholder="t('Target')">
        <input v-model="filters.q" class="a-input" type="search" :placeholder="t('Keyword')">
        <input v-model="filters.from" class="a-input" type="date" :title="t('Start date')">
        <input v-model="filters.to" class="a-input" type="date" :title="t('End date')">
        <select v-model="filters.dir" class="a-input">
          <option value="">{{ t('Newest first') }}</option>
          <option value="newer">{{ t('Oldest first') }}</option>
        </select>
        <button class="a-btn a-btn--primary" type="submit">{{ t('Filter') }}</button>
        <button class="a-btn a-btn--ghost" type="button" @click="reset">{{ t('Reset') }}</button>
      </form>
    </AdminCard>

    <AdminCard :padded="false">
      <div v-if="loading" class="a-loading">{{ t('Loading…') }}</div>
      <AdminEmpty v-else-if="!data?.logs.length" :text="t('No log entries match these filters.')" />
      <div v-else class="a-table-wrap">
        <table class="a-table a-table--cards">
          <thead><tr><th>{{ t('Level') }}</th><th>{{ t('Time') }}</th><th>{{ t('Actor') }}</th><th>{{ t('Category') }}</th><th>{{ t('Action') }}</th><th>{{ t('Target') }}</th><th>{{ t('Summary') }}</th><th></th></tr></thead>
          <tbody>
            <tr v-for="log in data.logs" :key="log.unid" :class="`a-log-row a-log-row--${log.level}`">
              <td :data-label="t('Level')">
                <AdminBadge :tone="badgeTone(log.level)">{{ log.level_label }}</AdminBadge>
              </td>
              <td class="a-nowrap" :data-label="t('Time')"><router-link class="a-link" :to="`/admin/logs/${log.unid}`">{{ log.created_at }}</router-link></td>
              <td :data-label="t('Actor')">
                <router-link v-if="log.actor_url" class="a-link" :to="log.actor_url">{{ log.actor_username || t('System') }}</router-link>
                <span v-else>{{ log.actor_username || t('System') }}</span>
                <AdminBadge tone="muted">{{ log.actor_label }}</AdminBadge>
              </td>
              <td :data-label="t('Category')">{{ log.category_label }}</td>
              <td :data-label="t('Action')">{{ log.action_label }}</td>
              <td :data-label="t('Target')">
                <router-link v-if="log.target_url" class="a-link" :to="log.target_url">{{ log.target_name || log.target_unid }}</router-link>
                <span v-else>{{ log.target_name || log.target_unid || '—' }}</span>
              </td>
              <td class="a-cell-summary" :data-label="t('Summary')">{{ log.summary }}</td>
              <td class="a-td-actions">
                <button type="button" class="a-btn a-btn--ghost a-btn--sm" :title="t('Mute')" :aria-label="t('Mute')" @click="mute(log.action)">
                  <svg viewBox="0 0 16 16" width="15" height="15" aria-hidden="true" focusable="false"><path d="M2 6h3l4-3v10l-4-3H2zM12 6l3 4m0-4-3 4" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </AdminCard>

    <AdminPagination
      v-if="data"
      :page="data.pagination.page"
      :pages="data.pagination.pages"
      :total="data.pagination.total"
      @change="load"
    />
  </AdminPage>
</template>
