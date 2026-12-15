<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed, inject, onMounted, ref } from 'vue'
import { apiGet, apiPost } from '../../app/api'
import { useT } from '../../composables/useT.js'
import { formatTimestamp } from '../../lib/time.js'
import AdminPage from '../components/AdminPage.vue'
import AdminCard from '../components/AdminCard.vue'
import AdminAlert from '../components/AdminAlert.vue'
import AdminBadge from '../components/AdminBadge.vue'
import AdminEmpty from '../components/AdminEmpty.vue'
import CardActionsMenu from '../components/CardActionsMenu.vue'

const { t } = useT()
const adminViewer = inject('adminViewer', {})
const loading = ref(true)
const error = ref('')
const data = ref(null)
const versionInfo = ref(null)
const savingOrder = ref(false)
const savingHidden = ref(false)
const hidden = ref([])

const DEFAULT_ORDER = ['health', 'redis', 'plugins', 'online', 'news', 'activity']
const sectionOrder = ref([...DEFAULT_ORDER])
const ordered = computed(() => sectionOrder.value.filter((id) => DEFAULT_ORDER.includes(id) && !hidden.value.includes(id)))

const newsItems = computed(() => {
  const items = [...(data.value?.news || [])]
  const latest = versionInfo.value?.latest
  if (latest && versionInfo.value?.updateAvailable && !items.some((item) => item.id === `release-${latest.version}`)) {
    items.unshift({
      id: `release-${latest.version}`,
      title: t('Nomen {:version} is available', { version: latest.version }),
      date: latest.released_at || '',
      url: latest.notes || latest.url || '',
      priority: latest.priority || 'normal',
      summary: t('See the changelog for details.'),
    })
  }
  return items
})

async function load() {
  loading.value = true
  error.value = ''
  try {
    data.value = await apiGet('/api/admin/dashboard')
    if (Array.isArray(data.value.dashboardOrder)) {
      const saved = data.value.dashboardOrder.filter((id) => DEFAULT_ORDER.includes(id))
      sectionOrder.value = [...saved, ...DEFAULT_ORDER.filter((id) => !saved.includes(id))]
    }
    if (Array.isArray(data.value.dashboardHidden)) {
      hidden.value = data.value.dashboardHidden.filter((id) => DEFAULT_ORDER.includes(id))
    }
    const available = new Set(DEFAULT_ORDER)
    if (!data.value.health) available.delete('health')
    if (!data.value.redis) available.delete('redis')
    if (!data.value.plugins) available.delete('plugins')
    if (!data.value.online?.enabled) available.delete('online')
    if (!Array.isArray(data.value.recentLogs)) available.delete('activity')
    sectionOrder.value = sectionOrder.value.filter((id) => available.has(id))
  } catch (err) {
    error.value = t('Could not load the overview. Refresh and try again.')
  } finally {
    loading.value = false
  }
}

async function loadVersion() {
  try {
    versionInfo.value = await apiGet('/api/admin/version')
  } catch {
    // 读不到自动更新状态就只显示当前版本
  }
}

function lastCheckedAt() {
  const ts = versionInfo.value?.lastCheckAt || 0
  return ts ? formatTimestamp(ts, adminViewer.timeZone) : t('Never')
}

function canMove(id, delta) {
  const order = ordered.value
  const index = order.indexOf(id)
  return index >= 0 && index + delta >= 0 && index + delta < order.length
}

async function move(id, delta) {
  const visible = ordered.value
  const from = visible.indexOf(id)
  const to = from + delta
  if (from < 0 || to < 0 || to >= visible.length) return
  const other = visible[to]
  const order = [...sectionOrder.value]
  const a = order.indexOf(id)
  const b = order.indexOf(other)
  if (a < 0 || b < 0) return

  ;[order[a], order[b]] = [order[b], order[a]]
  sectionOrder.value = order
  savingOrder.value = true
  try {
    const result = await apiPost('/admin/dashboard/order', { order: JSON.stringify(order) })
    if (!result.success) {
      window.Nomen.toast(result.message || t('Save failed'), 'error')
    }
  } catch {
    window.Nomen.toast(t('Save failed'), 'error')
  } finally {
    savingOrder.value = false
  }
}

async function hideCard(id) {
  if (savingHidden.value || hidden.value.includes(id)) return
  const previous = [...hidden.value]
  hidden.value = [...previous, id]
  savingHidden.value = true
  try {
    const result = await apiPost('/admin/dashboard/hidden', { hidden: JSON.stringify(hidden.value) })
    if (!result.success) {
      hidden.value = previous
      window.Nomen.toast(result.message || t('Save failed'), 'error')
    }
  } catch {
    hidden.value = previous
    window.Nomen.toast(t('Save failed'), 'error')
  } finally {
    savingHidden.value = false
  }
}

function statusText(status) {
  if (status === 'critical') return t('Critical')
  if (status === 'recommended') return t('Recommended')
  return t('Good')
}

function statusTone(status) {
  if (status === 'critical') return 'danger'
  if (status === 'recommended') return 'warning'
  return 'success'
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

function priorityTone(priority) {
  if (priority === 'security' || priority === 'critical') return 'danger'
  if (priority === 'normal') return 'primary'
  return 'muted'
}

onMounted(() => {
  load()
  loadVersion()
})
</script>

<template>
  <AdminPage :title="t('Overview')" :description="t('Site status, open items and recent activity.')">
    <AdminAlert v-if="error" type="danger" :message="error" />
    <div v-else-if="loading" class="a-loading">{{ t('Loading…') }}</div>

    <template v-else-if="data">
      <AdminAlert v-if="data.upgradePending" type="warning">
        {{ t('The code is at {:code} but the database records {:db}. Run {:cmd} in the project root; this notice disappears once it finishes.', { code: data.upgradePending.code, db: data.upgradePending.db || t('Not recorded'), cmd: 'php bin/nomen upgrade' }) }}
      </AdminAlert>
      <AdminAlert v-if="data.health?.status === 'critical'" type="danger">
        {{ t('Site Health found critical issues.') }}
        <router-link class="a-link" to="/admin/site-health">{{ t('Open Site Health') }}</router-link>
      </AdminAlert>

      <div class="a-statgrid">
        <div v-for="card in data.cards" :key="card.label" class="a-stat" :class="{ 'a-stat--alert': card.alert, 'a-stat--zero': !Number(card.value) }">
          <div class="a-stat__value">{{ card.value }}</div>
          <div class="a-stat__label">{{ card.label }}</div>
          <div class="a-stat__hint">{{ card.hint }}</div>
        </div>
      </div>

      <div v-if="!ordered.length" class="a-card">
        <div class="a-card__body">
          <p class="a-text a-text--muted">
            {{ t('All overview cards are removed.') }}
            <router-link class="a-link" to="/admin/settings">{{ t('Restore them in Settings.') }}</router-link>
          </p>
        </div>
      </div>

      <div class="a-grid a-grid--2">
        <template v-for="id in ordered" :key="id">
          <AdminCard v-if="id === 'health'" :title="t('Site Health')">
            <template #actions>
              <router-link class="a-link" to="/admin/site-health">{{ t('Details') }}</router-link>
              <CardActionsMenu
                :card-id="id"
                :can-up="canMove(id, -1)"
                :can-down="canMove(id, 1)"
                :disabled-order="savingOrder"
                :disabled-hidden="savingHidden"
                @move="move"
                @remove="hideCard"
              />
            </template>
            <p class="a-text">
              {{ t('Overall status:') }}
              <AdminBadge :tone="statusTone(data.health.status)">{{ statusText(data.health.status) }}</AdminBadge>
            </p>
            <p class="a-text a-text--muted">
              {{ t('{:critical} critical, {:recommended} recommended.', { critical: data.health.counts.critical, recommended: data.health.counts.recommended }) }}
            </p>
          </AdminCard>

          <AdminCard v-else-if="id === 'redis'" title="Redis">
            <template #actions>
              <AdminBadge v-if="!data.redis.ok" tone="danger">{{ t('Unavailable') }}</AdminBadge>
              <AdminBadge v-else-if="data.redis.warning" tone="warning">{{ t('Memory is tight') }}</AdminBadge>
              <AdminBadge v-else tone="success">{{ t('Normal') }}</AdminBadge>
              <CardActionsMenu
                :card-id="id"
                :can-up="canMove(id, -1)"
                :can-down="canMove(id, 1)"
                :disabled-order="savingOrder"
                :disabled-hidden="savingHidden"
                @move="move"
                @remove="hideCard"
              />
            </template>

            <dl v-if="!data.redis.ok" class="a-kv">
              <dt>{{ t('Error') }}</dt><dd>{{ data.redis.error }}</dd>
              <dt>{{ t('Impact') }}</dt><dd>{{ t('Rate limiting will silently let everything through and sign-in state may be lost. Check the Redis process and the memory on the machine first.') }}</dd>
            </dl>
            <dl v-else class="a-kv">
              <dt>{{ t('Version') }}</dt><dd>{{ data.redis.version }}</dd>
              <dt>{{ t('Memory') }}</dt><dd>{{ data.redis.used }} / {{ data.redis.max }}<template v-if="data.redis.percent !== null">{{ t('({:percent}%)', { percent: data.redis.percent }) }}</template></dd>
              <dt>{{ t('Eviction policy') }}</dt><dd>{{ data.redis.policy }}<template v-if="data.redis.policy === 'noeviction'">{{ t('(no eviction; writes fail once it is full)') }}</template></dd>
              <dt>{{ t('Keys in the current database') }}</dt><dd>{{ data.redis.keys }}</dd>
              <dt>{{ t('Session index') }}</dt><dd>{{ data.redis.index ? t('Filled') : t('Not filled; revoking sessions on other devices will scan the whole database') }}</dd>
            </dl>
          </AdminCard>

          <AdminCard v-else-if="id === 'plugins'" :title="t('Plugin')">
            <template #actions>
              <a class="a-link" href="/special/plugins">{{ t('Details') }}</a>
              <CardActionsMenu
                :card-id="id"
                :can-up="canMove(id, -1)"
                :can-down="canMove(id, 1)"
                :disabled-order="savingOrder"
                :disabled-hidden="savingHidden"
                @move="move"
                @remove="hideCard"
              />
            </template>
            <p class="a-text">
              {{ t('{:loaded} enabled, {:bundled} bundled with the release: {:list}', { loaded: data.plugins.loaded, bundled: data.plugins.bundled.length, list: data.plugins.bundled.join(', ') }) }}
            </p>
            <AdminAlert v-if="data.plugins.missingExt.length" type="warning">
              {{ t('Missing PHP extensions: {:list}. Related features will degrade.', { list: data.plugins.missingExt.join(', ') }) }}
            </AdminAlert>
            <p class="a-text a-text--muted">
              {{ t('Current version {:version}', { version: data.site?.version || t('Unknown') }) }}
              <template v-if="versionInfo?.latest">
                · {{ t('Latest release') }}
                <a class="a-link" :href="versionInfo.latest.url" target="_blank" rel="noopener">{{ versionInfo.latest.version }}</a>
                <AdminBadge v-if="versionInfo.updateAvailable" tone="warning">{{ t('Update available') }}</AdminBadge>
              </template>
              <template v-if="versionInfo?.lastCheckAt">
                · {{ t('Last checked {:time}', { time: lastCheckedAt() }) }}
              </template>
            </p>
          </AdminCard>

          <AdminCard v-else-if="id === 'online' && data.online?.enabled" :title="t('Online users')">
            <template #actions>
              <span class="a-count">{{ t('{:count} online', { count: data.online.count }) }}</span>
              <CardActionsMenu
                :card-id="id"
                :can-up="canMove(id, -1)"
                :can-down="canMove(id, 1)"
                :disabled-order="savingOrder"
                :disabled-hidden="savingHidden"
                @move="move"
                @remove="hideCard"
              />
            </template>
            <p class="a-text a-text--muted">
              {{ t('Active in the last {:minutes} minutes.', { minutes: Math.max(1, Math.round(data.online.window / 60)) }) }}
            </p>
            <AdminEmpty v-if="!data.online.users.length" :text="t('No one is online right now.')" />
            <div v-else class="a-table-wrap">
              <table class="a-table a-table--cards">
                <thead>
                  <tr><th>{{ t('User') }}</th><th>{{ t('Last active') }}</th></tr>
                </thead>
                <tbody>
                  <tr v-for="user in data.online.users" :key="user.unid">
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
                    <td class="a-nowrap" :data-label="t('Last active')">{{ user.last_active_at }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </AdminCard>

          <AdminCard v-else-if="id === 'news'" :title="t('News')">
            <template #actions>
              <CardActionsMenu
                :card-id="id"
                :can-up="canMove(id, -1)"
                :can-down="canMove(id, 1)"
                :disabled-order="savingOrder"
                :disabled-hidden="savingHidden"
                @move="move"
                @remove="hideCard"
              />
            </template>
            <AdminEmpty v-if="!newsItems.length" :text="t('No news right now.')" />
            <div v-else>
              <div v-for="item in newsItems" :key="item.id" class="a-news__item">
                <div>
                  <a class="a-link" :href="item.url" target="_blank" rel="noopener">{{ item.title }}</a>
                  <AdminBadge :tone="priorityTone(item.priority)">{{ priorityText(item.priority) }}</AdminBadge>
                </div>
                <div v-if="item.date" class="a-mono a-text--muted">{{ item.date }}</div>
                <p class="a-text a-text--muted">{{ item.summary }}</p>
              </div>
            </div>
          </AdminCard>

          <AdminCard v-else-if="id === 'activity'" class="a-span-2" :title="t('Activity')">
            <template #actions>
              <router-link class="a-link" to="/admin/logs">{{ t('View all') }}</router-link>
              <CardActionsMenu
                :card-id="id"
                :can-up="canMove(id, -1)"
                :can-down="canMove(id, 1)"
                :disabled-order="savingOrder"
                :disabled-hidden="savingHidden"
                @move="move"
                @remove="hideCard"
              />
            </template>

            <AdminEmpty v-if="!data.recentLogs.length" :text="t('Nothing has been recorded yet.')" />
            <div v-else class="a-table-wrap">
              <table class="a-table a-table--cards">
                <thead>
                  <tr><th>{{ t('Time') }}</th><th>{{ t('Actor') }}</th><th>{{ t('Category') }}</th><th>{{ t('Action') }}</th><th>{{ t('Summary') }}</th></tr>
                </thead>
                <tbody>
                  <tr v-for="log in data.recentLogs" :key="log.unid">
                    <td class="a-nowrap" :data-label="t('Time')"><router-link class="a-link" :to="`/admin/logs/${log.unid}`">{{ log.created_at }}</router-link></td>
                    <td :data-label="t('Actor')">
                      <router-link v-if="log.actor_url" class="a-link" :to="log.actor_url">{{ log.actor_username || t('System') }}</router-link>
                      <span v-else>{{ log.actor_username || t('System') }}</span>
                      <AdminBadge tone="muted">{{ log.actor_label }}</AdminBadge>
                    </td>
                    <td :data-label="t('Category')">{{ log.category_label }}</td>
                    <td :data-label="t('Action')">{{ log.action_label }}</td>
                    <td class="a-cell-summary" :data-label="t('Summary')">{{ log.summary }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </AdminCard>
        </template>
      </div>
    </template>
  </AdminPage>
</template>

<style scoped>
:deep(.a-card) {
  overflow: visible;
}
</style>
