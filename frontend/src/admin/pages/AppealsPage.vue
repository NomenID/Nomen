<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { onMounted, reactive, ref } from 'vue'
import { useRouter } from 'vue-router'
import { apiGet, apiPost } from '../../app/api'
import { useT } from '../../composables/useT.js'
import AdminPage from '../components/AdminPage.vue'
import AdminCard from '../components/AdminCard.vue'
import AdminBadge from '../components/AdminBadge.vue'
import AdminEmpty from '../components/AdminEmpty.vue'
import AdminAlert from '../components/AdminAlert.vue'
import AdminPagination from '../components/AdminPagination.vue'

const { t } = useT()
const router = useRouter()
const loading = ref(true)
const error = ref('')
const data = ref(null)
const busyId = ref('')
const filters = reactive({ q: '', status: '' })
const replies = reactive({})

const statuses = [
  { value: '', label: 'All' },
  { value: 'pending', label: 'Pending' },
  { value: 'approved', label: 'Approved' },
  { value: 'rejected', label: 'Rejected' },
]
const statusTone = {
  pending: 'warning',
  approved: 'primary',
  rejected: 'danger',
}
const statusLabel = {
  pending: 'Pending',
  approved: 'Approved',
  rejected: 'Rejected',
}

function statusText(value) {
  return statusLabel[value] || value
}

async function load(page = 1) {
  loading.value = true
  error.value = ''
  const params = new URLSearchParams()
  if (filters.q) params.set('q', filters.q)
  if (filters.status) params.set('status', filters.status)
  if (page > 1) params.set('page', String(page))
  try {
    data.value = await apiGet('/api/admin/appeals' + (params.toString() ? '?' + params.toString() : ''))
    router.replace({ path: '/admin/appeals', query: Object.fromEntries(params) })
    for (const appeal of data.value.appeals || []) {
      if (appeal.status !== 'pending') {
        replies[appeal.unid] = appeal.admin_reply || ''
      } else if (!(appeal.unid in replies)) {
        replies[appeal.unid] = ''
      }
    }
  } catch (err) {
    error.value = t('Could not load the request list')
  } finally {
    loading.value = false
  }
}

function pickStatus(value) {
  filters.status = value
  load(1)
}

function reset() {
  filters.q = ''
  filters.status = ''
  load(1)
}

function isBusy(appeal) {
  return busyId.value.startsWith(appeal.unid + ':')
}

async function act(appeal, mode) {
  const title = mode === 'approve' ? t('Approve account appeal') : t('Reject account appeal')
  const ok = await window.Nomen.confirm(title, '', {
    confirmText: mode === 'approve' ? t('Approve') : t('Reject'),
    cancelText: t('Cancel'),
  })
  if (!ok) return

  busyId.value = appeal.unid + ':' + mode
  try {
    const result = await apiPost(`/admin/appeals/${mode}`, {
      appeal_unid: appeal.unid,
      admin_reply: replies[appeal.unid] || '',
    })
    window.Nomen.toast(result.message || t('Operation failed'), result.success ? 'success' : 'error')
    if (result.success) await load(data.value?.pagination?.page || 1)
  } catch (err) {
    window.Nomen.toast(t('Operation failed'), 'error')
  } finally {
    busyId.value = ''
  }
}

onMounted(() => load(1))
</script>

<template>
  <AdminPage
    :title="t('Account appeals')"
    :description="t('Review appeals from disabled accounts. Approving an appeal restores the account.')"
  >
    <template #actions>
      <span v-if="data" class="a-count">{{ t('{:total} in total', { total: data.pagination.total }) }}</span>
    </template>

    <AdminAlert v-if="error" type="danger" :message="error" />

    <AdminCard>
      <div class="a-tabs">
        <button
          v-for="item in statuses"
          :key="item.value"
          class="a-tabs__item"
          :class="{ 'is-active': filters.status === item.value }"
          type="button"
          @click="pickStatus(item.value)"
        >{{ t(item.label) }}</button>
      </div>
      <form class="a-filters" @submit.prevent="load(1)">
        <input v-model="filters.q" class="a-input" type="search" :placeholder="t('Username')">
        <button class="a-btn a-btn--primary" type="submit">{{ t('Search') }}</button>
        <button class="a-btn a-btn--ghost" type="button" @click="reset">{{ t('Reset') }}</button>
      </form>
    </AdminCard>

    <AdminCard :padded="false">
      <div v-if="loading" class="a-loading">{{ t('Loading…') }}</div>
      <AdminEmpty v-else-if="!data?.appeals.length" :text="t('No requests match these filters.')" />
      <div v-else class="appeals">
        <article v-for="appeal in data.appeals" :key="appeal.unid" class="appeal">
          <header class="appeal__head">
            <div class="appeal__who">
              <router-link class="a-link a-link--strong" :to="`/admin/users/${appeal.user_unid}`">{{ appeal.username }}</router-link>
              <AdminBadge :tone="statusTone[appeal.status] || ''">{{ t(statusText(appeal.status)) }}</AdminBadge>
            </div>
            <span class="appeal__time">{{ t('Submitted at') }} {{ appeal.created_at }}</span>
          </header>

          <dl class="a-kv appeal__meta">
            <dt>{{ t('Appeal description') }}</dt>
            <dd class="appeal__text">{{ appeal.message }}</dd>
            <template v-if="appeal.disabled_reason">
              <dt>{{ t('Reason') }}</dt>
              <dd class="appeal__text">{{ appeal.disabled_reason }}</dd>
            </template>
            <template v-if="appeal.disabled_note">
              <dt>{{ t('Administrator note') }}</dt>
              <dd class="appeal__text">{{ appeal.disabled_note }}</dd>
            </template>
          </dl>

          <template v-if="appeal.status === 'pending'">
            <label class="appeal__reply-label" :for="'reply-' + appeal.unid">{{ t('Reply') }}</label>
            <textarea
              :id="'reply-' + appeal.unid"
              v-model="replies[appeal.unid]"
              class="a-input appeal__reply"
              rows="3"
              maxlength="2000"
            ></textarea>
            <div class="appeal__actions">
              <button
                class="a-btn a-btn--primary"
                type="button"
                :disabled="isBusy(appeal)"
                @click="act(appeal, 'approve')"
              >{{ busyId === appeal.unid + ':approve' ? t('Working…') : t('Approve') }}</button>
              <button
                class="a-btn a-btn--danger"
                type="button"
                :disabled="isBusy(appeal)"
                @click="act(appeal, 'reject')"
              >{{ busyId === appeal.unid + ':reject' ? t('Working…') : t('Reject') }}</button>
            </div>
          </template>

          <template v-else>
            <dl v-if="appeal.admin_reply" class="a-kv appeal__meta">
              <dt>{{ t('Reply') }}</dt>
              <dd class="appeal__text">{{ appeal.admin_reply }}</dd>
            </dl>
            <p v-if="appeal.reviewed_at" class="a-text a-text--muted">{{ t('Reviewed at') }} {{ appeal.reviewed_at }}</p>
          </template>
        </article>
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

<style scoped>
.appeals {
  display: grid;
}

.appeal {
  display: grid;
  gap: 14px;
  padding: 20px 22px;
  border-top: 1px solid var(--color-border);
}

.appeal:first-child {
  border-top: 0;
}

.appeal__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  flex-wrap: wrap;
}

.appeal__who {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.appeal__time {
  color: var(--color-text-muted);
  font-size: var(--text-xs);
  white-space: nowrap;
}

.appeal__meta {
  margin: 0;
}

.appeal__text {
  line-height: 1.55;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

.appeal__reply-label {
  color: var(--color-text-muted);
  font-size: var(--text-xs);
}

.appeal__reply {
  width: 100%;
  resize: vertical;
}

.appeal__actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
}
</style>
