/*
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
 */

import { createRouter, createWebHistory, createMemoryHistory } from 'vue-router'
import { currentPagePath, installQueryNavigation } from '../lib/url.js'
import DashboardPage from './pages/DashboardPage.vue'
import SettingsPage from './pages/SettingsPage.vue'
import SettingsProfilePage from '../pages/settings/SettingsProfilePage.vue'
import SettingsSecurityPage from '../pages/settings/SettingsSecurityPage.vue'
import SettingsAccessPage from '../pages/settings/SettingsAccessPage.vue'
import SettingsPreferencesPage from '../pages/settings/SettingsPreferencesPage.vue'
import SettingsAbilitiesPage from '../pages/settings/SettingsAbilitiesPage.vue'
import FamilyPage from './pages/FamilyPage.vue'
import BotKeysPage from './pages/BotKeysPage.vue'
import NotificationsPage from './pages/NotificationsPage.vue'
import NotificationDetailPage from './pages/NotificationDetailPage.vue'
import { useT } from '../composables/useT.js'

const { t } = useT()

export const routes = [
  // dev harness 从 /dev/app.html 启动，把该路径重定向到仪表盘（生产环境不会命中）
  ...(import.meta.env.DEV ? [{ path: '/dev/app.html', redirect: '/dashboard' }] : []),
  { path: '/dashboard', name: 'dashboard', component: DashboardPage, meta: { title: t('Dashboard') } },
  {
    path: '/settings',
    component: SettingsPage,
    meta: { title: t('Settings') },
    children: [
      { path: '', redirect: '/settings/profile' },
      { path: 'profile', name: 'settings-profile', component: SettingsProfilePage, meta: { title: t('Profile') } },
      { path: 'security', name: 'settings-security', component: SettingsSecurityPage, meta: { title: t('Security') } },
      { path: 'access', name: 'settings-access', component: SettingsAccessPage, meta: { title: t('Sign-in and devices') } },
      { path: 'prefs', name: 'settings-prefs', component: SettingsPreferencesPage, meta: { title: t('Preferences') } },
      { path: 'abilities', name: 'settings-abilities', component: SettingsAbilitiesPage, meta: { title: t('What you can do') } },
      { path: 'bot', name: 'settings-bot', component: BotKeysPage, meta: { title: t('Bot keys') } },
    ],
  },
  { path: '/family', name: 'family', component: FamilyPage, meta: { title: t('Family') } },
  { path: '/notifications', name: 'notifications', component: NotificationsPage, meta: { title: t('Messages') } },
  { path: '/notifications/:id(\\d+)', name: 'notification-detail', component: NotificationDetailPage, meta: { title: t('Message detail') } },
]

export function createAppRouter() {
  const queryPath = currentPagePath()
  const router = createRouter({
    history: queryPath ? createMemoryHistory() : createWebHistory(),
    routes,
    scrollBehavior: () => ({ top: 0 }),
  })

  if (queryPath) {
    // 先在没有覆盖的情况下落到服务端渲染的那个页面，再接管后续跳转
    router.push(queryPath)
    installQueryNavigation(router)
  }

  return router
}
