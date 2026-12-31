<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed, inject, nextTick, onBeforeUnmount, onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { apiPost, postLogout } from './api'
import { pageLoad } from './loading'
import { useT } from '../composables/useT.js'
import { url } from '../lib/url.js'

const { t } = useT()
const router = useRouter()
const viewer = inject('viewer')
const brand = inject('brand') || {}
const footerHtml = inject('footerHtml') || ''
const locales = inject('locales') || []
const currentLocale = window.NOMEN_LOCALE || 'zh-hans'
const is2027 = (document.querySelector('meta[name="nomen_skin"]')?.content || '') === 'nomen-2027'

const drawerOpen = ref(false)
const langOpen = ref(false)
const langQuery = ref('')
const langSearchEl = ref(null)
const currentTheme = ref(document.documentElement.getAttribute('data-theme') || 'dark')
const storedTheme = localStorage.getItem('theme')
const themePref = ref(storedTheme === 'light' || storedTheme === 'dark' ? storedTheme : 'system')

const pageLoading = computed(() => pageLoad.pending > 0)
const showSkeleton = ref(false)
let skeletonTimer = null

watch(pageLoading, (loading) => {
  if (skeletonTimer) {
    clearTimeout(skeletonTimer)
    skeletonTimer = null
  }
  if (!loading) {
    showSkeleton.value = false
    return
  }
  // 请求很快时不闪一下骨架
  skeletonTimer = setTimeout(() => {
    showSkeleton.value = true
  }, 120)
}, { immediate: true })

const langBasePath = window.location.pathname
const langHref = (slug) => {
  const query = new URLSearchParams(window.location.search)
  query.set('lang', slug)
  return `${langBasePath}?${query.toString()}`
}

// 页脚署名：href 指向项目主页，点左键回站内版本页（中键 / Ctrl 点按 href 打开项目站）
const onPoweredClick = (e) => {
  if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return
  e.preventDefault()
  window.location.href = url('/special/version')
}

const filteredLocales = computed(() => {
  const q = langQuery.value.trim().toLowerCase()
  if (!q) return locales
  return locales.filter((entry) =>
    `${entry.name} ${entry.english} ${entry.slug}`.toLowerCase().includes(q))
})

const currentLocaleName = computed(() =>
  (locales.find((l) => l.slug === currentLocale) || {}).name || currentLocale)

const mobileLangQuery = ref('')
const mobileLocales = computed(() => {
  const q = mobileLangQuery.value.trim().toLowerCase()
  if (!q) return locales
  return locales.filter((entry) =>
    `${entry.name} ${entry.english} ${entry.slug}`.toLowerCase().includes(q))
})

const userInitial = computed(() => {
  const name = viewer.displayName || viewer.username || ''
  return Array.from(name)[0]?.toUpperCase() || '?'
})

const navLinks = computed(() => viewer.nav || [])
const notifLink = computed(() => navLinks.value.find((link) => link.key === 'notifications') || null)
const mainLinks = computed(() => navLinks.value.filter((link) => link.key !== 'notifications' && (link.group || 'main') === 'main'))
const userLinks = computed(() => navLinks.value.filter((link) => (link.group || 'main') === 'user'))

// 星空背景：没存偏好时深色开、浅色关
const skyOff = ref(false)

function readSkyOff() {
  const sky = document.documentElement.getAttribute('data-sky')
  skyOff.value = sky === 'off' || (!sky && document.documentElement.getAttribute('data-theme') === 'light')
}

function setSky(on) {
  localStorage.setItem('sky', on ? 'on' : 'off')
  document.documentElement.setAttribute('data-sky', on ? 'on' : 'off')
  skyOff.value = !on
  if (on && window.__nomenLoadSky) window.__nomenLoadSky()
}

function closeMenus() {
  document.querySelectorAll('details.n-menu[open]').forEach((menu) => {
    menu.removeAttribute('open')
  })
}

// 滚过页面标题后，顶栏里补一份标题
const pageTitle = ref('')
const headerStuck = ref(false)
let titleObserver = null

function syncHeaderTitle() {
  const heading = document.querySelector('main h1')
  pageTitle.value = heading ? heading.textContent.trim() : ''
  if (titleObserver) titleObserver.disconnect()
  if (!heading || !window.IntersectionObserver) return
  titleObserver = new IntersectionObserver((entries) => {
    headerStuck.value = !entries[0].isIntersecting
  }, { rootMargin: '-64px 0px 0px 0px' })
  titleObserver.observe(heading)
}

const drawerEl = ref(null)
let drawerFocusBefore = null

function openDrawer() {
  drawerFocusBefore = document.activeElement
  drawerOpen.value = true
  nextTick(() => drawerEl.value?.focus())
}

function toggleDrawer() {
  drawerOpen.value ? closeDrawer() : openDrawer()
}

function closeDrawer() {
  drawerOpen.value = false
  if (drawerFocusBefore && typeof drawerFocusBefore.focus === 'function') {
    drawerFocusBefore.focus()
  }
  drawerFocusBefore = null
}

// Tab 只在这个抽屉里循环
function trapDrawerFocus(event) {
  if (event.key !== 'Tab' || !drawerOpen.value || !drawerEl.value) return
  const items = drawerEl.value.querySelectorAll('a[href], button:not(:disabled), [tabindex]:not([tabindex="-1"])')
  if (!items.length) return
  const first = items[0]
  const last = items[items.length - 1]
  if (!drawerEl.value.contains(document.activeElement)) {
    event.preventDefault()
    first.focus()
  } else if (event.shiftKey && document.activeElement === first) {
    event.preventDefault()
    last.focus()
  } else if (!event.shiftKey && document.activeElement === last) {
    event.preventDefault()
    first.focus()
  }
}

function systemTheme() {
  return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
}

function applyTheme() {
  const theme = themePref.value === 'system' ? systemTheme() : themePref.value
  currentTheme.value = theme
  document.documentElement.setAttribute('data-theme', theme)
  if (!localStorage.getItem('sky')) {
    document.documentElement.setAttribute('data-sky', theme === 'dark' ? 'on' : 'off')
    readSkyOff()
  }
}

function setTheme(theme) {
  if (theme === 'system') {
    localStorage.removeItem('theme')
    themePref.value = 'system'
  } else if (theme === 'light' || theme === 'dark') {
    localStorage.setItem('theme', theme)
    themePref.value = theme
  } else {
    return
  }
  applyTheme()
}

let schemeMedia = null

function onSchemeChange() {
  if (themePref.value === 'system') applyTheme()
}

async function logout() {
  const confirmed = await window.Nomen.confirm(t('Sign out'), t('Sign out of this account?'), {
    confirmText: t('Sign out'),
    cancelText: t('Cancel'),
  })
  if (confirmed) postLogout()
}

function onDrawerNav() {
  closeDrawer()
}

// 新消息飘出提醒：铃铛上的最新未读比本地记的更新时弹一次 toast。
// 点正文 = 标已读 + 跳到消息目标；点叉叉 / 自动消失 = 只记住不重复飘，消息保持未读
const NOTIF_SEEN_KEY = 'nomen_notif_last_seen'

function checkNotifPopup() {
  const latest = viewer.latestUnread
  if (!latest) return
  const lastSeen = parseInt(localStorage.getItem(NOTIF_SEEN_KEY) || '0', 10)
  if (latest.id <= lastSeen) return

  const unread = viewer.unreadCount
  const text = unread > 1
    ? t('You have {:n} new messages\nLatest: {:title}', { n: unread, title: latest.title })
    : latest.title
  const toast = window.Nomen.toast(text, 'info', 10000)
  if (!toast) return

  toast.classList.add('nomen-toast--popup')
  toast.setAttribute('role', 'button')

  const remember = () => {
    try { localStorage.setItem(NOTIF_SEEN_KEY, String(latest.id)) } catch (err) { /* 存储不可用就算了 */ }
  }

  const markReadAndGo = () => {
    remember()
    apiPost('/notifications/read', { id: latest.id }).finally(() => {
      router.push(latest.link)
    })
  }

  toast.addEventListener('click', (event) => {
    if (event.target.closest('.nomen-toast__close')) return
    markReadAndGo()
  })
}

function onKeydown(event) {
  if (event.key === 'Escape' && drawerOpen.value) closeDrawer()
  if (event.key === 'Escape') closeMenus()
}

onMounted(() => {
  checkNotifPopup()
  readSkyOff()
  applyTheme()
  schemeMedia = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null
  if (schemeMedia) {
    if (schemeMedia.addEventListener) schemeMedia.addEventListener('change', onSchemeChange)
    else if (schemeMedia.addListener) schemeMedia.addListener(onSchemeChange)
  }
  document.addEventListener('keydown', onKeydown)
  syncHeaderTitle()
  setTimeout(syncHeaderTitle, 400)
  router.afterEach(() => nextTick(syncHeaderTitle))
})

onBeforeUnmount(() => {
  document.removeEventListener('keydown', onKeydown)
  if (titleObserver) titleObserver.disconnect()
  if (skeletonTimer) clearTimeout(skeletonTimer)
  if (schemeMedia) {
    if (schemeMedia.removeEventListener) schemeMedia.removeEventListener('change', onSchemeChange)
    else if (schemeMedia.removeListener) schemeMedia.removeListener(onSchemeChange)
  }
})

function closeLang() {
  langOpen.value = false
  langQuery.value = ''
}

function onDocClick(event) {
  if (!event.target.closest('.lang-picker')) closeLang()
  if (!event.target.closest('details.n-menu')) closeMenus()
  if (!event.target.closest('.mobile-menu-drawer') && !event.target.closest('.mobile-menu-btn')) closeDrawer()
}

function openLang() {
  langOpen.value = true
  setTimeout(() => langSearchEl.value?.focus(), 30)
}

onMounted(() => document.addEventListener('click', onDocClick))
onBeforeUnmount(() => document.removeEventListener('click', onDocClick))
</script>

<template>
  <header v-if="is2027" class="header" :class="{ 'is-stuck': headerStuck }">
    <div class="header-inner">
      <a href="/" class="logo">
        <img v-if="brand.logo" :src="brand.logo" alt="" class="logo-icon" width="32" height="32">
        <span class="logo-text">{{ brand.name || 'Nomen' }}</span>
      </a>
      <button
        class="mobile-menu-btn"
        :class="{ active: drawerOpen }"
        :aria-label="t('Menu')"
        :aria-expanded="drawerOpen"
        aria-controls="mobile-menu-drawer"
        @click.stop="toggleDrawer"
      >
        <span></span><span></span><span></span>
      </button>
      <span class="header-title">{{ pageTitle }}</span>
      <nav class="nav nav--main" id="mainNav">
        <template v-for="link in mainLinks" :key="link.key">
          <RouterLink v-if="link.spa" :to="link.href" class="nav-link">{{ link.label }}</RouterLink>
          <a v-else :href="link.href" class="nav-link">{{ link.label }}</a>
        </template>
      </nav>
      <div class="header-tools">
        <RouterLink
          v-if="notifLink"
          :to="notifLink.href"
          class="icon-btn nav-notif"
          :title="notifLink.label"
          :aria-label="notifLink.label"
        >
          <span class="icon icon-bell"></span>
          <span v-if="viewer.unreadCount > 0" class="nav-notif__count">{{ viewer.unreadCount > 99 ? '99+' : viewer.unreadCount }}</span>
        </RouterLink>
        <details class="n-menu">
          <summary class="n-menu__trigger--user">
            <img v-if="viewer.avatarUrl" :src="viewer.avatarUrl" alt="" class="nav-avatar">
            <span v-else class="nav-avatar nav-avatar--initial" aria-hidden="true">{{ userInitial }}</span>
            <span class="n-menu__name">{{ viewer.displayName || viewer.username }}</span>
            <svg class="lang-chevron" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </summary>
          <div class="n-menu__panel">
            <template v-for="link in userLinks" :key="link.key">
              <RouterLink v-if="link.spa" :to="link.href" class="n-menu__item" @click="closeMenus">
                <span v-if="link.icon" class="icon" :class="'icon-' + link.icon" aria-hidden="true"></span>
                <span>{{ link.label }}</span>
              </RouterLink>
              <a v-else :href="link.href" class="n-menu__item">
                <span v-if="link.icon" class="icon" :class="'icon-' + link.icon" aria-hidden="true"></span>
                <span>{{ link.label }}</span>
              </a>
            </template>
            <hr class="n-menu__divider">
            <button type="button" class="n-menu__item n-menu__item--danger" @click="logout">
              <span class="icon icon-logout" aria-hidden="true"></span>
              <span>{{ t('Sign out') }}</span>
            </button>
          </div>
        </details>
        <div class="lang-picker" :class="{ 'is-open': langOpen }" v-if="locales.length">
          <button
            class="lang-trigger"
            type="button"
            :aria-expanded="langOpen"
            aria-haspopup="true"
            @click.stop="langOpen ? closeLang() : openLang()"
          >
            <span class="icon icon-globe" aria-hidden="true"></span>
            <span class="lang-trigger-name">{{ (locales.find((l) => l.slug === currentLocale) || {}).name || currentLocale }}</span>
            <svg class="lang-chevron" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </button>
          <div class="lang-panel" :hidden="!langOpen">
            <div class="lang-search">
              <input ref="langSearchEl" v-model="langQuery" type="search" :placeholder="t('Search languages')" autocomplete="off" :aria-label="t('Search languages')">
            </div>
            <ul class="lang-list" :aria-label="t('Choose a language')">
              <li v-for="entry in filteredLocales" :key="entry.slug" :aria-current="entry.slug === currentLocale || undefined">
                <a
                  :href="langHref(entry.slug)"
                  class="lang-option"
                  :class="{ 'is-active': entry.slug === currentLocale }"
                  :hreflang="entry.slug"
                  :lang="entry.slug"
                >
                  <span class="lang-option-name" :lang="entry.slug">{{ entry.name }}</span>
                  <span class="lang-option-meta">{{ entry.english }} · {{ entry.slug }}</span>
                  <span v-if="entry.slug === currentLocale" class="icon icon-check lang-option-check" aria-hidden="true"></span>
                </a>
              </li>
            </ul>
            <p v-if="!filteredLocales.length" class="lang-empty">{{ t('No language found') }}</p>
          </div>
        </div>
        <details class="n-menu n-menu--theme">
          <summary class="theme-toggle" :title="t('Appearance')" :aria-label="t('Toggle light / dark theme')">
            <span class="icon icon-sun"></span>
            <span class="icon icon-moon"></span>
          </summary>
          <div class="n-menu__panel">
            <p class="n-menu__label">{{ t('Theme') }}</p>
            <div class="n-segmented" role="group" :aria-label="t('Theme')">
              <button type="button" class="n-segmented__btn" :class="{ active: themePref === 'system' }" @click="setTheme('system')">
                <span class="icon icon-monitor" aria-hidden="true"></span>{{ t('System') }}
              </button>
              <button type="button" class="n-segmented__btn" :class="{ active: themePref === 'light' }" @click="setTheme('light')">
                <span class="icon icon-sun" aria-hidden="true"></span>{{ t('Light') }}
              </button>
              <button type="button" class="n-segmented__btn" :class="{ active: themePref === 'dark' }" @click="setTheme('dark')">
                <span class="icon icon-moon" aria-hidden="true"></span>{{ t('Dark') }}
              </button>
            </div>
            <label class="n-switch-row">
              <span>{{ t('Starfield background') }}</span>
              <input type="checkbox" class="n-switch" :checked="!skyOff" @change="setSky($event.target.checked)">
            </label>
          </div>
        </details>
      </div>
    </div>
  </header>
  <header v-else class="header">
    <div class="header-inner">
      <a href="/" class="logo">
        <img v-if="brand.logo" :src="brand.logo" alt="" class="logo-icon" width="32" height="32">
        <span class="logo-text">{{ brand.name || 'Nomen' }}</span>
      </a>
      <button
        class="mobile-menu-btn"
        :class="{ active: drawerOpen }"
        :aria-label="t('Menu')"
        :aria-expanded="drawerOpen"
        aria-controls="mobile-menu-drawer"
        @click.stop="toggleDrawer"
      >
        <span></span><span></span><span></span>
      </button>
      <nav class="nav" id="mainNav">
        <template v-for="link in navLinks" :key="link.key">
          <RouterLink
            v-if="link.key === 'notifications'"
            :to="link.href"
            class="nav-notif"
            :title="link.label"
            :aria-label="link.label"
          >
            <span class="icon icon-bell"></span>
            <span v-if="viewer.unreadCount > 0" class="nav-notif__count">{{ viewer.unreadCount > 99 ? '99+' : viewer.unreadCount }}</span>
          </RouterLink>
          <RouterLink v-else-if="link.spa" :to="link.href" class="nav-link">{{ link.label }}</RouterLink>
          <a v-else :href="link.href" class="nav-link">{{ link.label }}</a>
        </template>
        <span class="nav-user">
          <img v-if="viewer.avatarUrl" :src="viewer.avatarUrl" alt="" class="nav-avatar">
          {{ viewer.username }}
        </span>
        <button class="nav-link nav-link--danger" @click="logout">{{ t('Sign out') }}</button>
        <div class="lang-picker" :class="{ 'is-open': langOpen }" v-if="locales.length">
          <button
            class="lang-trigger"
            type="button"
            :aria-expanded="langOpen"
            aria-haspopup="true"
            @click.stop="langOpen ? closeLang() : openLang()"
          >
            <span class="icon icon-globe" aria-hidden="true"></span>
            <span class="lang-trigger-name">{{ (locales.find((l) => l.slug === currentLocale) || {}).name || currentLocale }}</span>
            <svg class="lang-chevron" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </button>
          <div class="lang-panel" :hidden="!langOpen">
            <div class="lang-search">
              <input ref="langSearchEl" v-model="langQuery" type="search" :placeholder="t('Search languages')" autocomplete="off" :aria-label="t('Search languages')">
            </div>
            <ul class="lang-list" :aria-label="t('Choose a language')">
              <li v-for="entry in filteredLocales" :key="entry.slug" :aria-current="entry.slug === currentLocale || undefined">
                <a
                  :href="langHref(entry.slug)"
                  class="lang-option"
                  :class="{ 'is-active': entry.slug === currentLocale }"
                  :hreflang="entry.slug"
                  :lang="entry.slug"
                >
                  <span class="lang-option-name" :lang="entry.slug">{{ entry.name }}</span>
                  <span class="lang-option-meta">{{ entry.english }} · {{ entry.slug }}</span>
                  <span v-if="entry.slug === currentLocale" class="icon icon-check lang-option-check" aria-hidden="true"></span>
                </a>
              </li>
            </ul>
            <p v-if="!filteredLocales.length" class="lang-empty">{{ t('No language found') }}</p>
          </div>
        </div>
        <button class="theme-toggle" :title="t('Switch theme')" :aria-label="t('Toggle light / dark theme')" @click="toggleTheme">
          <span class="icon icon-sun"></span>
          <span class="icon icon-moon"></span>
        </button>
      </nav>
    </div>
  </header>

  <div v-if="is2027 && pageLoading" class="page-progress" role="progressbar" :aria-label="t('Loading…')"><span></span></div>

  <div v-if="viewer.mustBindEmail" class="app-bind-email">
    <div class="nomen-alert nomen-alert--warning">
      {{ t('Administrators and members of permission groups must bind and verify an email before using their permissions.') }}
      <a :href="url('/settings/security') + '#sec-emails'">{{ t('Email addresses') }}</a>
    </div>
  </div>

  <main class="main main--app" :class="{ 'is-page-loading': is2027 && showSkeleton }">
    <div v-if="is2027 && showSkeleton" class="page-skeleton" aria-hidden="true">
      <div class="page-skeleton__card">
        <div class="page-skeleton__head">
          <span class="sk sk-avatar"></span>
          <div class="page-skeleton__headlines">
            <span class="sk sk-title"></span>
            <span class="sk sk-sub"></span>
          </div>
        </div>
        <span class="sk page-skeleton__bar sk-bar--long"></span>
        <span class="sk page-skeleton__bar sk-bar--mid"></span>
        <span class="sk page-skeleton__bar sk-bar--short"></span>
        <div class="page-skeleton__grid">
          <span class="sk sk-block"></span>
          <span class="sk sk-block"></span>
        </div>
      </div>
    </div>
    <slot />
  </main>

  <div v-if="footerHtml" class="footer-host" v-html="footerHtml"></div>
  <footer v-else class="footer">
    <div class="footer-inner">
      <span v-if="brand.copyright">{{ brand.copyright }}</span>
      <span v-else>&copy; {{ new Date().getFullYear() }} {{ brand.name || 'Nomen' }}</span>
      <a v-if="brand.poweredBy !== false" class="footer-powered" :href="brand.poweredUrl || '/special/version'" @click="onPoweredClick">Powered by Nomen</a>
    </div>
  </footer>

  <!-- 移动端抽屉：必须挂在 header 之外（fixed 定位不能被 header 的 backdrop-filter 困住） -->
  <Teleport to="body">
    <div class="mobile-menu-overlay" :class="{ show: drawerOpen }" @click="closeDrawer"></div>
    <div class="mobile-menu-drawer" :class="{ show: drawerOpen }" ref="drawerEl" tabindex="-1"
         :inert="drawerOpen ? null : true" :aria-label="t('Menu')" @keydown="trapDrawerFocus">
      <div class="mobile-menu-header">
        <div class="mobile-menu-user">
          <img v-if="viewer.avatarUrl" :src="viewer.avatarUrl" alt="" class="mobile-menu-avatar">
          <span v-else class="mobile-menu-avatar">{{ userInitial }}</span>
          <span class="mobile-menu-name">{{ viewer.username }}</span>
        </div>
      </div>
      <nav class="mobile-menu-nav">
        <template v-for="link in navLinks" :key="link.key">
          <RouterLink v-if="link.spa" :to="link.href" class="mobile-menu-link" @click="onDrawerNav">
            <span :class="['icon', 'icon-' + (link.icon || 'file')]" aria-hidden="true"></span>
            <span>{{ link.label }}</span>
            <span v-if="link.key === 'notifications' && viewer.unreadCount > 0" class="mobile-menu-badge">{{ viewer.unreadCount > 99 ? '99+' : viewer.unreadCount }}</span>
          </RouterLink>
          <a v-else :href="link.href" class="mobile-menu-link" @click="onDrawerNav">
            <span :class="['icon', 'icon-' + (link.icon || 'file')]" aria-hidden="true"></span>
            <span>{{ link.label }}</span>
          </a>
        </template>
        <button type="button" class="mobile-menu-link mobile-menu-danger" @click="logout">
          <span class="icon icon-logout" aria-hidden="true"></span>
          <span>{{ t('Sign out') }}</span>
        </button>

        <div class="mobile-menu-divider"></div>
        <div class="mobile-theme-section">
          <span class="mobile-theme-label">{{ t('Theme') }}</span>
          <div class="mobile-theme-options">
            <button
              type="button"
              class="mobile-theme-btn"
              :class="{ active: themePref === 'system' }"
              :title="t('System')"
              :aria-label="t('System')"
              @click="setTheme('system')"
            ><span class="icon icon-monitor"></span></button>
            <button
              type="button"
              class="mobile-theme-btn"
              :class="{ active: themePref === 'light' }"
              :title="t('Light')"
              :aria-label="t('Light theme')"
              @click="setTheme('light')"
            ><span class="icon icon-sun"></span></button>
            <button
              type="button"
              class="mobile-theme-btn"
              :class="{ active: themePref === 'dark' }"
              :title="t('Dark')"
              :aria-label="t('Dark theme')"
              @click="setTheme('dark')"
            ><span class="icon icon-moon"></span></button>
          </div>
        </div>

        <div class="mobile-menu-divider"></div>
        <div class="mobile-lang-section">
          <details class="mobile-lang-menu">
            <summary class="mobile-lang-trigger">
              <span class="icon icon-globe" aria-hidden="true"></span>
              <span>{{ t('Language') }}</span>
              <span class="mobile-lang-current">{{ currentLocaleName }}</span>
              <svg class="lang-chevron" viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </summary>
            <div class="mobile-lang-panel">
              <div class="mobile-lang-search">
                <input v-model="mobileLangQuery" type="search" :placeholder="t('Search languages')" autocomplete="off" :aria-label="t('Search languages')">
              </div>
              <a
                v-for="entry in mobileLocales"
                :key="entry.slug"
                :href="langHref(entry.slug)"
                class="mobile-lang-option"
                :class="{ 'is-active': entry.slug === currentLocale }"
                :hreflang="entry.slug"
                :lang="entry.slug"
              >
                <span>{{ entry.name }}</span>
                <small>{{ entry.english }}</small>
              </a>
              <p v-if="!mobileLocales.length" class="mobile-lang-empty">{{ t('No language found') }}</p>
            </div>
          </details>
        </div>
      </nav>
    </div>
  </Teleport>
</template>

<style scoped>
.app-bind-email {
    width: 100%;
    max-width: 900px;
    margin: 24px auto 0;
    padding: 0 24px;
}
.app-bind-email .nomen-alert {
    margin-bottom: 0;
}
</style>
