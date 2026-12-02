<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed, inject, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { apiGet } from '../../app/api'
import { url } from '../../lib/url.js'
import { formatTimestamp } from '../../lib/time.js'
import { useT } from '../../composables/useT.js'
import AdminEmpty from './AdminEmpty.vue'
import AdminPagination from './AdminPagination.vue'

const props = defineProps({
  // 更新正在跑的时候每几秒拉一次，不然停在上一次的中途
  running: { type: Boolean, default: false },
})

const { t } = useT()
const adminViewer = inject('adminViewer', {})

const entries = ref([])
const page = ref(1)
const pages = ref(0)
const total = ref(0)
const counts = ref({ error: 0, warning: 0, info: 0 })
const level = ref('')
const keyword = ref('')
const loading = ref(true)
const error = ref('')

let typing = 0
let poll = 0

const downloadUrl = computed(() => url('/api/admin/update-log/download'))
const allCount = computed(() => (counts.value.error || 0) + (counts.value.warning || 0) + (counts.value.info || 0))

// 级别名保持英文大写：日志里就是这几种，翻译反而对不上
const tabs = computed(() => [
  { value: '', label: t('All'), count: allCount.value },
  { value: 'error', label: 'ERROR', count: counts.value.error || 0 },
  { value: 'warning', label: 'WARNING', count: counts.value.warning || 0 },
  { value: 'info', label: 'INFO', count: counts.value.info || 0 },
])

async function load(target = 1, quiet = false) {
  if (!quiet) loading.value = true
  error.value = ''

  const params = new URLSearchParams()
  if (level.value) params.set('level', level.value)
  if (keyword.value.trim()) params.set('q', keyword.value.trim())
  if (target > 1) params.set('page', String(target))
  const query = params.toString()

  try {
    const data = await apiGet('/api/admin/update-log' + (query ? '?' + query : ''))
    entries.value = data.entries || []
    page.value = data.page || 1
    pages.value = data.pages || 0
    total.value = data.total || 0
    counts.value = data.counts || { error: 0, warning: 0, info: 0 }
  } catch (e) {
    error.value = e?.message || String(e)
  } finally {
    loading.value = false
  }
}

function setLevel(value) {
  if (level.value === value) return
  level.value = value
  load(1)
}

function reload() {
  load(1)
}

watch(keyword, () => {
  clearTimeout(typing)
  typing = setTimeout(() => load(1), 300)
})

watch(
  () => props.running,
  (now, before) => {
    // 跑完了再拉一次，别停在最后一步之前
    if (before && !now) load(1, true)
  },
)

function when(ts) {
  const epoch = Date.parse(ts || '')
  if (!Number.isFinite(epoch)) return ts || ''
  return formatTimestamp(Math.floor(epoch / 1000), adminViewer.timeZone)
}

onMounted(() => {
  load(1)
  poll = setInterval(() => {
    if (!props.running || document.visibilityState !== 'visible') return

    // 日志两分钟内没再写，多半这轮早就结束了（后台状态是页面加载时的），别再空转
    const last = entries.value[0]
    const at = last ? Date.parse(last.ts || '') : 0
    if (!Number.isFinite(at) || Date.now() - at > 120000) return

    load(page.value, true)
  }, 4000)
})

onBeforeUnmount(() => {
  clearTimeout(typing)
  clearInterval(poll)
})
</script>

<template>
  <div class="a-logpanel">
    <div class="a-logbar">
      <div class="a-logtabs" role="group" :aria-label="t('Update log')">
        <button
          v-for="tab in tabs"
          :key="tab.value || 'all'"
          type="button"
          class="a-logtab"
          :class="{ 'is-active': level === tab.value }"
          :aria-pressed="level === tab.value"
          @click="setLevel(tab.value)"
        >
          {{ tab.label }}<span v-if="tab.count" class="a-logtab__count">{{ tab.count }}</span>
        </button>
      </div>
      <div class="a-logbar__tools">
        <input
          v-model="keyword"
          class="a-input a-logsearch"
          type="search"
          :placeholder="t('Search')"
          :aria-label="t('Search')"
        >
        <button class="a-btn a-btn--ghost a-btn--sm" type="button" :disabled="loading" @click="reload">
          {{ t('Refresh') }}
        </button>
        <a class="a-btn a-btn--ghost a-btn--sm" :href="downloadUrl">{{ t('Download') }}</a>
      </div>
    </div>

    <p v-if="loading" class="a-text a-text--muted">{{ t('Loading…') }}</p>

    <div v-else-if="error" class="a-text a-text--muted">
      {{ error }}
      <button class="a-btn a-btn--ghost a-btn--sm" type="button" @click="reload">{{ t('Retry') }}</button>
    </div>

    <AdminEmpty v-else-if="!entries.length" :text="t('No matching entries')" />

    <ol v-else class="a-loglist">
      <li
        v-for="(entry, index) in entries"
        :key="index"
        class="a-logrow"
        :class="'a-logrow--' + (entry.level || 'info')"
      >
        <span class="a-logrow__time">{{ when(entry.ts) }}</span>
        <span class="a-logrow__level">{{ (entry.level || 'info').toUpperCase() }}</span>
        <span class="a-logrow__step">{{ entry.step }}</span>
        <span class="a-logrow__msg">{{ entry.message }}</span>
      </li>
    </ol>

    <AdminPagination :page="page" :pages="pages" :total="total" @change="load" />
  </div>
</template>
