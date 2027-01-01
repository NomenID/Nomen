<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { apiGet, apiPost } from '../../app/api'
import { useT } from '../../composables/useT.js'
import AdminPage from '../components/AdminPage.vue'
import AdminCard from '../components/AdminCard.vue'
import AdminBadge from '../components/AdminBadge.vue'
import AdminEmpty from '../components/AdminEmpty.vue'
import AdminAlert from '../components/AdminAlert.vue'
import AdminPagination from '../components/AdminPagination.vue'
import DisableAccountDialog from '../components/DisableAccountDialog.vue'
import { clampPage, parsePage } from '../pagination.js'

const { t } = useT()
const route = useRoute()
const router = useRouter()
const loading = ref(true)
const error = ref('')
const data = ref(null)
const busyId = ref(0)
const activePage = ref(1)
let loadSeq = 0
const filters = reactive({ q: '', filter: '', sort: 'created' })
const disableDialog = reactive({ open: false, user: null, busy: false })
// 插件追加的筛选项 / 排序项；核心选项还是写在这里，插件只补缺
const extraFilters = ref([])
const extraSorts = ref([])

// 列表列。user / actions 固定在两端，不允许关闭；最后登录默认不显示，可在「列」里打开
const COLUMNS = [
  { id: 'user', label: 'User', locked: true },
  { id: 'email', label: 'Email' },
  { id: 'role', label: 'Role / status' },
  { id: 'methods', label: 'Sign-in methods' },
  { id: 'created', label: 'Created at' },
  { id: 'last_login', label: 'Last sign-in' },
  { id: 'last_active', label: 'Last active' },
  { id: 'actions', label: 'Actions', locked: true },
]
const DEFAULT_COLUMNS = ['user', 'email', 'role', 'methods', 'created', 'last_active', 'actions']

const showColumns = ref(false)
const visibleColumns = ref([...DEFAULT_COLUMNS])
const savingColumns = ref(false)
const availableColumns = computed(() => COLUMNS.filter((column) => {
  if (column.id === 'email' || column.id === 'methods') return data.value?.canViewPrivate === true
  return true
}))
const shows = (id) => availableColumns.value.some((column) => column.id === id) && visibleColumns.value.includes(id)

function queryString(value) {
  const raw = Array.isArray(value) ? value[0] : value
  return typeof raw === 'string' ? raw : ''
}

// 当前筛选 + 页码 → 地址栏参数（也是接口参数），字段顺序固定，方便和 route.query 比对
function buildParams(page = 1) {
  const params = new URLSearchParams()
  if (filters.q) params.set('q', filters.q)
  if (filters.filter) params.set('filter', filters.filter)
  if (filters.sort && filters.sort !== 'created') params.set('sort', filters.sort)
  if (page > 1) params.set('page', String(page))
  return params
}

function queryParams(query) {
  const params = new URLSearchParams()
  const q = queryString(query.q)
  const filter = queryString(query.filter)
  const sort = queryString(query.sort)
  if (q) params.set('q', q)
  if (filter) params.set('filter', filter)
  if (sort && sort !== 'created') params.set('sort', sort)
  const page = parsePage(query.page)
  if (page > 1) params.set('page', String(page))
  return params
}

function applyQuery(query) {
  filters.q = queryString(query.q)
  filters.filter = queryString(query.filter)
  filters.sort = queryString(query.sort) || 'created'
}

const apiUrl = (params) => '/api/admin/users' + (params.toString() ? '?' + params : '')

function sameQuery(query, params) {
  const keys = Object.keys(query).filter((key) => query[key] !== undefined && query[key] !== null)
  if (keys.length !== [...params.keys()].length) return false
  return [...params.keys()].every((key) => queryString(query[key]) === params.get(key))
}

// history: 'replace'（筛选 / 重置，不堆历史）| 'push'（翻页，后退能回上一页）| ''（地址栏已经对了，不回写）
async function load(page = 1, history = 'replace') {
  const seq = ++loadSeq
  const requested = parsePage(page)
  loading.value = true
  error.value = ''
  try {
    let params = buildParams(requested)
    let result = await apiGet(apiUrl(params))
    if (seq !== loadSeq) return
    const pagination = result.pagination || {}
    const pages = Math.max(1, Number(pagination.pages) || 1)
    const actual = clampPage(requested, pages)
    if (actual !== requested) {
      // 超出最后一页（手改地址栏 ?page=999 或数据变少）：落到最后一页，不显示空表
      params = buildParams(actual)
      result = await apiGet(apiUrl(params))
      if (seq !== loadSeq) return
    }
    data.value = { ...result, pagination: { ...pagination, page: actual, pages } }
    activePage.value = actual
    if (Array.isArray(result.columns)) visibleColumns.value = result.columns
    if (Array.isArray(result.filters)) extraFilters.value = result.filters
    if (Array.isArray(result.sorts)) extraSorts.value = result.sorts
    if (history && !sameQuery(route.query, params)) {
      router[history]({ path: '/admin/users', query: Object.fromEntries(params) })
    }
  } catch (err) {
    if (seq === loadSeq) error.value = t('Could not load the user list')
  } finally {
    if (seq === loadSeq) loading.value = false
  }
}

// 浏览器前进 / 后退或手动改地址栏时，以地址栏为准重新加载
watch(
  () => route.query,
  (query) => {
    if (queryParams(query).toString() === buildParams(activePage.value).toString()) return
    applyQuery(query)
    load(parsePage(query.page), 'replace')
  },
)

function reset() {
  filters.q = ''
  filters.filter = ''
  filters.sort = 'created'
  load(1)
}

async function saveColumns(columns) {
  const previous = visibleColumns.value
  visibleColumns.value = columns
  savingColumns.value = true
  try {
    const result = await apiPost('/admin/users/columns', { columns: JSON.stringify(columns) })
    if (result.success) {
      visibleColumns.value = result.columns
    } else {
      visibleColumns.value = previous
      window.Nomen.toast(result.message || t('Operation failed'), 'error')
    }
  } catch (err) {
    visibleColumns.value = previous
    window.Nomen.toast(t('Operation failed'), 'error')
  } finally {
    savingColumns.value = false
  }
}

function toggleColumn(id) {
  const column = COLUMNS.find((item) => item.id === id)
  if (!column || column.locked || savingColumns.value) return
  const next = new Set(visibleColumns.value)
  if (next.has(id)) next.delete(id)
  else next.add(id)
  saveColumns(COLUMNS.map((item) => item.id).filter((item) => next.has(item)))
}

function visibleColumnLabel() {
  return data.value?.canViewPrivate ? t('Username, display name or email') : t('Username or display name')
}

function toggleStatus(user) {
  if (Number(user.status) === 1) {
    disableDialog.user = user
    disableDialog.open = true
    return
  }
  enableAccount(user)
}

async function enableAccount(user) {
  const ok = await window.Nomen.confirm(
    t('Enable account'),
    t('Allow {:name} to sign in again?', { name: user.username }),
    { confirmText: t('Enable'), cancelText: t('Cancel') },
  )
  if (!ok) return
  busyId.value = user.unid
  try {
    const result = await apiPost('/admin/users/toggle-status', { user_unid: user.unid })
    if (result.success) {
      user.status = result.status
      window.Nomen.toast(result.message, 'success')
    } else {
      window.Nomen.toast(result.message || t('Operation failed'), 'error')
    }
  } finally {
    busyId.value = 0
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
      user.status = result.status
      disableDialog.open = false
      window.Nomen.toast(result.message, 'success')
    } else {
      window.Nomen.toast(result.message || t('Operation failed'), 'error')
    }
  } catch (err) {
    window.Nomen.toast(t('Operation failed'), 'error')
  } finally {
    disableDialog.busy = false
  }
}

async function toggleAdmin(user) {
  const granting = user.role !== 'admin'
  const ok = await window.Nomen.confirm(
    granting ? t('Grant administrator') : t('Revoke administrator'),
    granting
      ? t('Make {:name} an administrator? They will be able to open the admin panel.', { name: user.username })
      : t('Remove {:name} from administrators?', { name: user.username }),
    { confirmText: granting ? t('Grant') : t('Revoke'), cancelText: t('Cancel') },
  )
  if (!ok) return
  busyId.value = user.unid
  try {
    const result = await apiPost('/admin/users/toggle-admin', { user_unid: user.unid })
    if (result.success) {
      user.role = result.role
      window.Nomen.toast(result.message, 'success')
    } else {
      window.Nomen.toast(result.message || t('Operation failed'), 'error')
    }
  } finally {
    busyId.value = 0
  }
}

onMounted(() => {
  applyQuery(route.query)
  load(parsePage(route.query.page))
})
</script>

<template>
  <AdminPage :title="t('Users')" :description="t('Search, check status, and manage bans and administrator rights.')">
    <template #actions>
      <router-link v-if="data?.canManageUsers" class="a-btn a-btn--primary" to="/admin/users/new">{{ t('New user') }}</router-link>
      <button class="a-btn a-btn--ghost" type="button" :aria-expanded="showColumns" @click="showColumns = !showColumns">
        {{ t('Columns') }}
      </button>
      <span class="a-count" v-if="data">{{ t('{:total} users', { total: data.pagination.total }) }}</span>
    </template>

    <AdminAlert v-if="error" type="danger" :message="error" />

    <AdminCard>
      <form class="a-filters" @submit.prevent="load(1)">
        <input v-model="filters.q" class="a-input" type="search" :placeholder="visibleColumnLabel()">
        <select v-model="filters.filter" class="a-input">
          <option value="">{{ t('All users') }}</option>
          <option value="admin">{{ t('Administrators') }}</option>
          <option value="disabled">{{ t('Disabled') }}</option>
          <option v-if="data?.canViewPrivate" value="unverified">{{ t('Email unverified') }}</option>
          <option v-for="item in extraFilters" :key="'filter-' + item.value" :value="item.value">{{ item.label }}</option>
        </select>
        <select v-model="filters.sort" class="a-input" :aria-label="t('Sort by')">
          <option value="created">{{ t('Newest registered') }}</option>
          <option value="active">{{ t('Last active') }}</option>
          <option value="login">{{ t('Last sign-in') }}</option>
          <option v-for="item in extraSorts" :key="'sort-' + item.value" :value="item.value">{{ item.label }}</option>
        </select>
        <button class="a-btn a-btn--primary" type="submit">{{ t('Filter') }}</button>
        <button class="a-btn a-btn--ghost" type="button" @click="reset">{{ t('Reset') }}</button>
      </form>
    </AdminCard>

    <AdminCard :padded="false">
      <div v-if="showColumns" class="a-columns">
        <label v-for="column in availableColumns" :key="column.id" class="a-check">
          <input
            type="checkbox"
            :checked="shows(column.id)"
            :disabled="column.locked || savingColumns"
            @change="toggleColumn(column.id)"
          >
          <span>{{ t(column.label) }}</span>
        </label>
      </div>
      <div v-if="loading" class="a-loading">{{ t('Loading…') }}</div>
      <AdminEmpty v-else-if="!data?.users.length" :text="t('No users match these filters.')" />
      <div v-else class="a-table-wrap">
        <table class="a-table a-table--users a-table--cards">
          <thead>
            <tr>
              <th>{{ t('User') }}</th>
              <th v-if="shows('email')">{{ t('Email') }}</th>
              <th v-if="shows('role')">{{ t('Role / status') }}</th>
              <th v-if="shows('methods')">{{ t('Sign-in methods') }}</th>
              <th v-if="shows('created')">{{ t('Created at') }}</th>
              <th v-if="shows('last_login')">{{ t('Last sign-in') }}</th>
              <th v-if="shows('last_active')">{{ t('Last active') }}</th>
              <th class="a-td-actions">{{ t('Actions') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="user in data.users" :key="user.unid">
              <td :data-label="t('User')">
                <div class="a-user-cell">
                  <img v-if="user.avatar_url" :src="user.avatar_url" alt="" class="a-user__avatar">
                  <span v-else class="a-user__avatar a-user__avatar--text">{{ (user.username || '?').slice(0, 1).toUpperCase() }}</span>
                  <div class="a-user-cell__text">
                    <router-link class="a-link a-link--strong" :to="`/admin/users/${user.unid}`">{{ user.username }}</router-link>
                    <div v-if="user.display_name" class="a-sub">{{ user.display_name }}</div>
                  </div>
                </div>
              </td>
              <td v-if="shows('email')" :data-label="t('Email')">
                <span>{{ user.email || '—' }}</span>
                <AdminBadge v-if="Number(user.email_verified) === 1" tone="success">{{ t('Verified') }}</AdminBadge>
                <AdminBadge v-else tone="muted">{{ t('Unverified') }}</AdminBadge>
              </td>
              <td v-if="shows('role')" :data-label="t('Role / status')">
                <AdminBadge :tone="user.role === 'admin' ? 'primary' : ''">{{ user.role === 'admin' ? t('Administrator') : t('Regular user') }}</AdminBadge>
                <AdminBadge :tone="Number(user.status) === 1 ? 'success' : 'danger'">{{ Number(user.status) === 1 ? t('Normal') : t('Disabled') }}</AdminBadge>
              </td>
              <td v-if="shows('methods')" :data-label="t('Sign-in methods')">{{ user.login_method_count }}</td>
              <td v-if="shows('created')" class="a-nowrap" :data-label="t('Created at')">{{ user.created_at }}</td>
              <td v-if="shows('last_login')" class="a-nowrap" :data-label="t('Last sign-in')">{{ user.last_login_at || t('Never signed in') }}</td>
              <td v-if="shows('last_active')" class="a-nowrap" :data-label="t('Last active')">{{ user.last_active_at || t('Never active') }}</td>
              <td class="a-td-actions">
                <router-link class="a-btn a-btn--ghost a-btn--sm" :to="`/admin/users/${user.unid}`">{{ t('Details') }}</router-link>
                <button
                  v-if="data?.canManageUsers"
                  class="a-btn a-btn--ghost a-btn--sm"
                  type="button"
                  :disabled="busyId === user.unid"
                  @click="toggleStatus(user)"
                >
                  {{ Number(user.status) === 1 ? t('Disable') : t('Enable') }}
                </button>
                <button
                  v-if="data?.canManageGroups"
                  class="a-btn a-btn--ghost a-btn--sm"
                  type="button"
                  :disabled="busyId === user.unid"
                  @click="toggleAdmin(user)"
                >
                  {{ user.role === 'admin' ? t('Revoke administrator') : t('Grant administrator') }}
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
      @change="(page) => load(page, 'push')"
    />

    <DisableAccountDialog
      :open="disableDialog.open"
      :username="disableDialog.user?.username || ''"
      :busy="disableDialog.busy"
      @confirm="confirmDisable"
      @cancel="disableDialog.open = false"
    />
  </AdminPage>
</template>
