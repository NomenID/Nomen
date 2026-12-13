<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { url } from '../lib/url.js'
import { postLogout } from '../app/api'
import { useT } from '../composables/useT.js'

const { t } = useT()

const props = defineProps({
  viewer: { type: Object, default: () => ({}) },
  brand: { type: Object, default: () => ({}) },
  menu: { type: Array, default: () => [] },
  schedule: { type: Object, default: () => ({}) },
})

const route = useRoute()
const sidebarOpen = ref(false)
const currentTheme = ref(document.documentElement.getAttribute('data-theme') || 'dark')

// 抽屉打开时锁住背景滚动；路由变化、Esc、点遮罩都关掉，别让手机用户找不着北
watch(sidebarOpen, (open) => {
  document.documentElement.classList.toggle('admin-drawer-open', open)
})

watch(() => route.fullPath, () => {
  sidebarOpen.value = false
})

function onKeydown(event) {
  if (event.key === 'Escape') sidebarOpen.value = false
}

onMounted(() => document.addEventListener('keydown', onKeydown))

onBeforeUnmount(() => {
  document.removeEventListener('keydown', onKeydown)
  document.documentElement.classList.remove('admin-drawer-open')
})

const SCHEDULE_BANNER_KEY = 'nomen.scheduleBannerHiddenUntil'
const scheduleBannerHidden = ref(Number(localStorage.getItem(SCHEDULE_BANNER_KEY) || 0) > Date.now())

function hideScheduleBanner() {
  localStorage.setItem(SCHEDULE_BANNER_KEY, String(Date.now() + 7 * 24 * 60 * 60 * 1000))
  scheduleBannerHidden.value = true
}

const groups = computed(() => {
  const map = new Map()
  for (const item of props.menu) {
    const name = item.group || t('Other')
    if (!map.has(name)) map.set(name, [])
    map.get(name).push(item)
  }
  return [...map.entries()].map(([name, items]) => ({ name, items }))
})

function isActive(href) {
  const path = route.path
  if (href === '/admin') return path === '/admin'
  return path === href || path.startsWith(href + '/')
}

function toggleTheme() {
  const next = currentTheme.value === 'dark' ? 'light' : 'dark'
  currentTheme.value = next
  document.documentElement.setAttribute('data-theme', next)
  localStorage.setItem('theme', next)
}

async function logout() {
  const ok = await window.Nomen.confirm(t('Sign out'), t('Sign out of this account?'), {
    confirmText: t('Sign out'),
    cancelText: t('Cancel'),
  })
  if (ok) postLogout()
}

const userInitial = computed(() => {
  const name = props.viewer.displayName || props.viewer.username || ''
  return Array.from(name)[0]?.toUpperCase() || '?'
})
</script>

<template>
  <div class="a-shell" :class="{ 'a-shell--open': sidebarOpen }">
    <div class="a-scrim" @click="sidebarOpen = false"></div>

    <aside id="admin-sidebar" class="a-sidebar">
      <a href="/" class="a-brand">
        <img v-if="brand.logo" :src="brand.logo" alt="" width="28" height="28">
        <span class="a-brand__text">
          <strong>{{ brand.name }}</strong>
          <small>{{ t('Admin') }}</small>
        </span>
      </a>

      <nav class="a-nav">
        <div v-for="group in groups" :key="group.name" class="a-nav__group">
          <p class="a-nav__label">{{ group.name }}</p>
          <router-link
            v-for="item in group.items"
            :key="item.key"
            :to="item.href"
            class="a-nav__item"
            :class="{ 'is-active': isActive(item.href) }"
            @click="sidebarOpen = false"
          >{{ item.label }}</router-link>
        </div>
      </nav>

      <div class="a-sidebar__foot">
        <a href="/" class="a-sidebar__link">{{ t('Back to site') }}</a>
        <a href="/special/version" class="a-sidebar__link">{{ t('Version info') }}</a>
      </div>
    </aside>

    <div class="a-main">
      <header class="a-topbar">
        <button
          class="a-topbar__menu"
          type="button"
          :aria-label="t('Menu')"
          :aria-expanded="sidebarOpen"
          aria-controls="admin-sidebar"
          @click="sidebarOpen = !sidebarOpen"
        >
          <span></span><span></span><span></span>
        </button>
        <div class="a-topbar__right">
          <button class="a-iconbtn" type="button" :title="t('Switch theme')" :aria-label="t('Switch theme')" @click="toggleTheme">
            <span :class="['icon', currentTheme === 'dark' ? 'icon-sun' : 'icon-moon']"></span>
          </button>
          <div class="a-user">
            <img v-if="viewer.avatarUrl" :src="viewer.avatarUrl" alt="" class="a-user__avatar">
            <span v-else class="a-user__avatar a-user__avatar--text">{{ userInitial }}</span>
            <span class="a-user__name">{{ viewer.displayName || viewer.username }}</span>
          </div>
          <button class="a-btn a-btn--ghost a-btn--sm" type="button" @click="logout">{{ t('Sign out') }}</button>
        </div>
      </header>

      <main class="a-content">
        <div v-if="schedule.stale && !scheduleBannerHidden" class="a-alert a-alert--warning a-schedule-alert">
          <a :href="url('/admin/settings')">{{ t('The scheduler has not run yet. Add the cron entry under Settings.') }}</a>
          <button class="a-btn a-btn--ghost a-btn--sm" type="button" @click="hideScheduleBanner">
            {{ t('Do not show this on the homepage for 7 days') }}
          </button>
        </div>
        <slot />
      </main>
    </div>
  </div>
</template>
