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
const notes = reactive({})

const statuses = [
  { value: '', label: 'All' },
  { value: 'pending', label: 'Pending' },
  { value: 'approved', label: 'Approved' },
  { value: 'rejected', label: 'Rejected' },
  { value: 'closed', label: 'Closed' },
]
const statusTone = {
  pending: 'warning',
  approved: 'primary',
  rejected: 'danger',
  closed: 'muted',
}
const statusLabel = {
  pending: 'Pending',
  approved: 'Approved',
  rejected: 'Rejected',
  closed: 'Closed',
}

function statusText(value) {
  return statusLabel[value] || value
}

function authorLabel(message) {
  if (message.author_type === 'admin') return t('Administrator')
  if (message.author_type === 'note') return t('Internal note')
  return message.author_name || t('User')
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
      if (!(appeal.unid in replies)) replies[appeal.unid] = ''
      if (!(appeal.unid in notes)) notes[appeal.unid] = ''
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

function isBusy(appeal, action) {
  return busyId.value === appeal.unid + ':' + action
}

function isAnyBusy(appeal) {
  return busyId.value.startsWith(appeal.unid + ':')
    || busyId.value.startsWith('user:' + appeal.user_unid + ':')
}

function currentPage() {
  return data.value?.pagination?.page || 1
}

async function sendReply(appeal) {
  const message = (replies[appeal.unid] || '').trim()
  if (!message) return
  busyId.value = appeal.unid + ':reply'
  try {
    const result = await apiPost('/admin/appeals/reply', {
      appeal_unid: appeal.unid,
      message,
    })
    window.Nomen.toast(result.message || t('Operation failed'), result.success ? 'success' : 'error')
    if (result.success) {
      replies[appeal.unid] = ''
      await load(currentPage())
    }
  } catch (err) {
    window.Nomen.toast(t('Operation failed'), 'error')
  } finally {
    busyId.value = ''
  }
}

async function addNote(appeal) {
  const note = (notes[appeal.unid] || '').trim()
  if (!note) return
  busyId.value = appeal.unid + ':note'
  try {
    const result = await apiPost('/admin/appeals/note', {
      appeal_unid: appeal.unid,
      note,
    })
    window.Nomen.toast(result.message || t('Operation failed'), result.success ? 'success' : 'error')
    if (result.success) {
      notes[appeal.unid] = ''
      await load(currentPage())
    }
  } catch (err) {
    window.Nomen.toast(t('Operation failed'), 'error')
  } finally {
    busyId.value = ''
  }
}

async function act(appeal, mode) {
  const title = mode === 'approve'
    ? t('Approve account appeal')
    : mode === 'close'
      ? t('Close ticket')
      : t('Reject account appeal')
  const confirmText = mode === 'approve'
    ? t('Approve')
    : mode === 'close'
      ? t('Close')
      : t('Reject')
  const ok = await window.Nomen.confirm(title, '', {
    confirmText,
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
    if (result.success) {
      replies[appeal.unid] = ''
      await load(currentPage())
    }
  } catch (err) {
    window.Nomen.toast(t('Operation failed'), 'error')
  } finally {
    busyId.value = ''
  }
}

async function stopAppeals(appeal) {
  const reason = await window.Nomen.prompt(
    t('Stop accepting appeals'),
    t('Appeals are disabled for this account.'),
    {
      inputType: 'text',
      confirmText: t('Stop accepting appeals'),
      cancelText: t('Cancel'),
      placeholder: t('Reason'),
      danger: true,
      required: true,
    },
  )
  if (reason === null) return

  busyId.value = 'user:' + appeal.user_unid + ':block'
  try {
    const result = await apiPost('/admin/appeals/block', {
      user_unid: appeal.user_unid,
      reason,
    })
    window.Nomen.toast(result.message || t('Operation failed'), result.success ? 'success' : 'error')
    if (result.success) await load(currentPage())
  } catch (err) {
    window.Nomen.toast(t('Operation failed'), 'error')
  } finally {
    busyId.value = ''
  }
}

async function allowAppeals(appeal) {
  const ok = await window.Nomen.confirm(t('Accept appeals again'), '', {
    confirmText: t('Accept appeals again'),
    cancelText: t('Cancel'),
  })
  if (!ok) return

  busyId.value = 'user:' + appeal.user_unid + ':unblock'
  try {
    const result = await apiPost('/admin/appeals/unblock', {
      user_unid: appeal.user_unid,
    })
    window.Nomen.toast(result.message || t('Operation failed'), result.success ? 'success' : 'error')
    if (result.success) await load(currentPage())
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

          <div class="appeal__account-actions">
            <template v-if="appeal.appeal_blocked_at">
              <span class="appeal__blocked-note">{{ t('Appeals are disabled for this account.') }}</span>
              <span v-if="appeal.appeal_block_reason" class="appeal__blocked-reason">{{ appeal.appeal_block_reason }}</span>
              <button
                class="a-btn a-btn--ghost a-btn--sm"
                type="button"
                :disabled="isAnyBusy(appeal)"
                @click="allowAppeals(appeal)"
              >{{ busyId === 'user:' + appeal.user_unid + ':unblock' ? t('Working…') : t('Accept appeals again') }}</button>
            </template>
            <button
              v-else
              class="a-btn a-btn--ghost a-btn--sm"
              type="button"
              :disabled="isAnyBusy(appeal)"
              @click="stopAppeals(appeal)"
            >{{ busyId === 'user:' + appeal.user_unid + ':block' ? t('Working…') : t('Stop accepting appeals') }}</button>
          </div>

          <dl v-if="appeal.disabled_reason || appeal.disabled_note" class="a-kv appeal__meta">
            <template v-if="appeal.disabled_reason">
              <dt>{{ t('Reason') }}</dt>
              <dd class="appeal__text">{{ appeal.disabled_reason }}</dd>
            </template>
            <template v-if="appeal.disabled_note">
              <dt>{{ t('Administrator note') }}</dt>
              <dd class="appeal__text">{{ appeal.disabled_note }}</dd>
            </template>
          </dl>

          <ol class="appeal__thread">
            <li
              v-for="(message, index) in appeal.messages"
              :key="message.id || 'message-' + index"
              class="appeal__message"
              :class="{ 'is-admin': message.author_type === 'admin', 'is-note': message.author_type === 'note' }"
            >
              <div class="appeal__message-head">
                <span class="appeal__message-author">{{ authorLabel(message) }}</span>
                <span v-if="message.author_type !== 'user' && message.author_name" class="appeal__message-name">
                  {{ message.author_name }}
                </span>
                <span class="appeal__time">{{ message.created_at }}</span>
              </div>
              <p class="appeal__message-body">{{ message.body }}</p>
            </li>
          </ol>

          <template v-if="appeal.status === 'pending'">
            <p v-if="appeal.message_limit > 0" class="appeal__limit">
              {{ t('Messages') }}: {{ appeal.user_message_count }} / {{ appeal.message_limit }}
            </p>
            <label class="appeal__reply-label" :for="'reply-' + appeal.unid">{{ t('Reply') }}</label>
            <textarea
              :id="'reply-' + appeal.unid"
              v-model="replies[appeal.unid]"
              class="a-input appeal__reply"
              rows="3"
              maxlength="2000"
              :disabled="isAnyBusy(appeal)"
            ></textarea>
            <div class="appeal__actions">
              <button
                class="a-btn a-btn--primary"
                type="button"
                :disabled="isAnyBusy(appeal) || !replies[appeal.unid]?.trim()"
                @click="sendReply(appeal)"
              >{{ isBusy(appeal, 'reply') ? t('Working…') : t('Reply') }}</button>
              <button
                class="a-btn a-btn--primary"
                type="button"
                :disabled="isAnyBusy(appeal)"
                @click="act(appeal, 'approve')"
              >{{ isBusy(appeal, 'approve') ? t('Working…') : t('Approve') }}</button>
              <button
                class="a-btn a-btn--danger"
                type="button"
                :disabled="isAnyBusy(appeal)"
                @click="act(appeal, 'reject')"
              >{{ isBusy(appeal, 'reject') ? t('Working…') : t('Reject') }}</button>
              <button
                class="a-btn a-btn--ghost"
                type="button"
                :disabled="isAnyBusy(appeal)"
                @click="act(appeal, 'close')"
              >{{ isBusy(appeal, 'close') ? t('Working…') : t('Close ticket') }}</button>
            </div>
          </template>

          <template v-else>
            <p v-if="appeal.reviewed_at" class="a-text a-text--muted">{{ t('Reviewed at') }} {{ appeal.reviewed_at }}</p>
          </template>

          <div class="appeal__note">
            <label class="appeal__reply-label" :for="'note-' + appeal.unid">{{ t('Internal note') }}</label>
            <textarea
              :id="'note-' + appeal.unid"
              v-model="notes[appeal.unid]"
              class="a-input appeal__reply"
              rows="2"
              maxlength="2000"
              :disabled="isAnyBusy(appeal)"
            ></textarea>
            <div class="appeal__actions">
              <button
                class="a-btn a-btn--ghost"
                type="button"
                :disabled="isAnyBusy(appeal) || !notes[appeal.unid]?.trim()"
                @click="addNote(appeal)"
              >{{ isBusy(appeal, 'note') ? t('Working…') : t('Add') }}</button>
            </div>
          </div>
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

.appeal__account-actions {
  display: flex;
  align-items: center;
  gap: 8px;
  flex-wrap: wrap;
}

.appeal__blocked-note,
.appeal__blocked-reason {
  color: var(--color-text-muted);
  font-size: var(--text-xs);
}

.appeal__blocked-reason {
  padding-left: 8px;
  border-left: 1px solid var(--color-border);
}

.appeal__meta {
  margin: 0;
}

.appeal__text {
  line-height: 1.55;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

.appeal__thread {
  display: grid;
  gap: 10px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.appeal__message {
  padding: 10px 12px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
}

.appeal__message.is-admin {
  border-left: 3px solid var(--color-primary);
  background: var(--color-bg-tertiary);
}

.appeal__message.is-note {
  border-style: dashed;
  background: var(--color-bg-tertiary);
}

.appeal__message-head {
  display: flex;
  align-items: baseline;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: 4px;
}

.appeal__message-author {
  color: var(--color-text-muted);
  font-size: var(--text-xs);
  font-weight: 500;
}

.appeal__message-name {
  color: var(--color-text-muted);
  font-size: var(--text-xs);
}

.appeal__message-body {
  margin: 0;
  font-size: var(--text-sm);
  line-height: 1.55;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

.appeal__limit {
  margin: 0;
  color: var(--color-text-muted);
  font-size: var(--text-xs);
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

.appeal__note {
  display: grid;
  gap: 8px;
  padding-top: 4px;
  border-top: 1px dashed var(--color-border);
}
</style>
