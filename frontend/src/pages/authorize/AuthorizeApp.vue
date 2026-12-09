<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed, onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { useT } from '../../composables/useT.js'
const { t } = useT()
import Icon from '../../components/Icon.vue'

const props = defineProps({
  csrf: { type: String, default: '' },
  client: { type: Object, default: () => ({}) },
  user: { type: Object, default: () => ({}) },
  scope: { type: String, default: 'openid' },
  state: { type: String, default: '' },
  scopeDescriptions: { type: Object, default: () => ({}) },
  scopeRisks: { type: Object, default: () => ({}) },
  requestedScopeList: { type: Array, default: () => [] },
  redirectUri: { type: String, default: '' },
  clientId: { type: String, default: '' },
  responseType: { type: String, default: 'code' },
  isFirstParty: { type: Boolean, default: false },
  quickLogin: { type: Boolean, default: false },
  quickSettingsUrl: { type: String, default: '' },
  urls: { type: Object, default: () => ({}) },
})

const urls = {
  authorize: props.urls?.authorize || '/oauth/authorize',
  deny: props.urls?.deny || '/oauth/deny',
}

const formEl = ref(null)
// 每个 scope 一个勾：低风险默认勾上，中 / 高默认不勾，得用户自己点
const checked = reactive({})
for (const item of props.requestedScopeList) {
  if (item !== 'openid') checked[item] = riskOf(item) === 'low'
}

function riskOf(scope) {
  return props.scopeRisks[scope] || 'high'
}

const scopeValue = computed(() => {
  const scopes = ['openid']
  for (const item of props.requestedScopeList) {
    if (item !== 'openid' && checked[item]) scopes.push(item)
  }
  return scopes.join(' ')
})

const riskyScopes = computed(() => (
  props.requestedScopeList
    .filter((item) => item !== 'openid' && checked[item] && riskOf(item) !== 'low')
    .map(scopeLabel)
))

const userInitial = computed(() => {
  const name = props.user.display_name || props.user.username || ''
  return Array.from(name)[0]?.toUpperCase() || '?'
})

const denyUrl = computed(() => (
  urls.deny
  + '?client_id=' + encodeURIComponent(props.clientId)
  + '&state=' + encodeURIComponent(props.state)
  + '&redirect_uri=' + encodeURIComponent(props.redirectUri)
))

// 快速登录但还没授权过：先放打勾动画，再自动提交，用户不用再勾权限
const autoText = ref(t('Authorizing for {:name}…', { name: props.client.name }))
let autoTimer = null
let progressEl = null

onMounted(() => {
  if (!props.quickLogin) return

  progressEl = document.createElement('div')
  progressEl.className = 'nomen-top-progress'
  progressEl.innerHTML = '<div class="nomen-top-progress__bar"></div>'
  document.body.appendChild(progressEl)

  autoTimer = setTimeout(() => {
    progressEl.classList.add('nomen-top-progress--active')
    autoText.value = t('Authorization complete, returning to {:name}…', { name: props.client.name })
    formEl.value?.submit()
  }, 1200)
})

onBeforeUnmount(() => {
  if (autoTimer) clearTimeout(autoTimer)
  if (progressEl) progressEl.remove()
})

function scopeIcon(scope) {
  return {
    openid: 'fingerprint',
    profile: 'user',
    email: 'mail',
    gender: 'user',
    birthdate: 'user',
    'bot.keys': 'key',
  }[scope] || 'key'
}

function scopeLabel(scope) {
  if (scope === 'profile') return t('username, display name, avatar')
  if (scope === 'email') return t('Verified email')
  return props.scopeDescriptions[scope] ? t(props.scopeDescriptions[scope]) : scope
}

function riskHint(scope) {
  const risk = riskOf(scope)
  if (risk === 'low') {
    return scope === 'profile'
      ? t('Low risk: lets the app access your username, display name and avatar')
      : t('Low risk: lets the app see basic profile information')
  }
  if (risk === 'medium') {
    return scope === 'email'
      ? t('Medium risk: lets the app access your verified email address')
      : t('Medium risk: lets the app see personal details from your profile')
  }
  return scope === 'bot.keys'
    ? t('High risk: lets the app create bot keys that can write on your behalf')
    : t('High risk: lets the app act on your behalf. Only authorize apps you trust.')
}

function escapeHtml(value) {
  return String(value == null ? '' : value).replace(/[&<>"']/g, (char) => ({
    '&': '&amp;',
    '<': '&lt;',
    '>': '&gt;',
    '"': '&quot;',
    "'": '&#39;',
  }[char]))
}

function confirmModalContent(appName, scopes) {
  return '<div class="nomen-confirm-app">' + escapeHtml(appName) + '</div>'
    + '<div class="nomen-confirm-scopes">'
    + scopes.map((scope) => '<span class="nomen-confirm-scope-tag"><span class="icon icon-user"></span> ' + escapeHtml(scope) + '</span>').join('')
    + '</div>'
    + '<p class="nomen-modal-box__desc">' + t('After authorizing, the app can access the information above.<br>You can revoke it any time from your dashboard.') + '</p>'
}

function showConfirmModal(appName, scopes) {
  if (!window.Nomen || typeof window.Nomen.confirm !== 'function') return Promise.resolve(true)
  return window.Nomen.confirm(t('Confirm authorization'), '', {
    icon: 'lock',
    variant: 'confirm',
    confirmText: t('Confirm authorization'),
    content: confirmModalContent(appName, scopes),
  })
}

function submitForm() {
  const form = formEl.value
  if (!form) return
  if (window.Nomen && typeof window.Nomen.beginSubmit === 'function') {
    window.Nomen.beginSubmit(form)
  }
  form.submit()
}

function onSubmit(event) {
  event.preventDefault()

  if (props.quickLogin) return

  if (riskyScopes.value.length > 0) {
    showConfirmModal(props.client.name, riskyScopes.value).then((confirmed) => {
      if (confirmed) submitForm()
    })
    return
  }

  submitForm()
}
</script>

<template>
  <div class="auth-card auth-card--wide">
    <div class="authorize-header">
      <div class="authorize-app">
        <div v-if="client.developer_icon" class="authorize-logo-wrap">
          <img v-if="client.icon" :src="'/assets/develops/' + client.icon" alt="" class="authorize-logo" width="56" height="56">
          <img v-if="client.icon" :src="'/assets/develops/' + client.developer_icon" alt="" class="authorize-developer-icon" width="22" height="22">
          <img v-else :src="'/assets/develops/' + client.developer_icon" alt="" class="authorize-logo" width="56" height="56">
        </div>
        <div class="authorize-app-info">
          <h2>
            {{ client.name }}
            <span v-if="isFirstParty" class="authorize-first-party">{{ t('Official app') }}</span>
          </h2>
          <span v-if="client.developer_name" class="authorize-developer">by {{ client.developer_name }}</span>
          <a v-if="client.homepage_url" :href="client.homepage_url" target="_blank" rel="noopener" class="authorize-url">{{ client.homepage_url }}</a>
        </div>
      </div>
    </div>

    <div class="authorize-body">
      <div class="authorize-arrow">↓</div>
      <div class="authorize-user">
        <img v-if="user.avatar_url" :src="user.avatar_url" alt="" class="authorize-user-avatar">
        <div v-else class="authorize-user-avatar-placeholder">{{ userInitial }}</div>
        <span class="authorize-user-name">{{ user.display_name || user.username }}</span>
      </div>

      <p class="authorize-desc"><strong>{{ client.name }}</strong> {{ t('wants to access your {:sitename} account:') }}</p>

      <form
        ref="formEl"
        method="POST"
        :action="urls.authorize"
        class="authorize-actions"
        id="authorizeForm"
        @submit.prevent="onSubmit"
      >
        <input type="hidden" name="_csrf" :value="csrf">
        <input type="hidden" name="client_id" :value="clientId">
        <input type="hidden" name="redirect_uri" :value="redirectUri">
        <input type="hidden" name="scope" :value="quickLogin ? scope : scopeValue">
        <input type="hidden" name="state" :value="state">
        <input type="hidden" name="response_type" :value="responseType">
        <input type="hidden" name="action" value="allow">
        <template v-if="quickLogin">
          <input v-for="item in requestedScopeList" :key="'scope-' + item" type="hidden" name="scopes[]" :value="item">
        </template>

        <div class="authorize-scopes">
          <ul v-if="quickLogin" class="scope-list">
            <li v-for="item in requestedScopeList" :key="item" class="scope-item">
              <span :class="['scope-icon', 'icon', 'icon-' + scopeIcon(item)]"></span>
              <span class="scope-name">{{ scopeLabel(item) }}</span>
              <span class="scope-hint scope-hint--granted">{{ t('Granted') }}</span>
            </li>
          </ul>
          <ul v-else class="scope-list">
            <template v-for="item in requestedScopeList" :key="item">
              <li v-if="item === 'openid'" class="scope-item">
                <span class="scope-icon icon icon-fingerprint"></span>
                <span class="scope-name">{{ scopeLabel(item) }}</span>
                <span class="scope-hint scope-hint--required">{{ t('Required') }}</span>
              </li>

              <li
                v-else
                class="scope-item scope-item--has-checkbox"
                :class="['scope-item--' + riskOf(item) + '-risk', { denied: !checked[item] }]"
              >
                <label class="scope-checkbox">
                  <input v-model="checked[item]" type="checkbox" name="scopes[]" :value="item">
                  <span class="checkmark"></span>
                  <span :class="['scope-icon', 'icon', 'icon-' + scopeIcon(item)]"></span>
                  <span class="scope-name">{{ scopeLabel(item) }}</span>
                </label>
                <span :class="['scope-risk', 'scope-risk--' + riskOf(item)]">
                  <span :class="['icon', riskOf(item) === 'low' ? 'icon-info' : 'icon-warning']"></span>
                  {{ riskHint(item) }}
                </span>
              </li>
            </template>
          </ul>
        </div>

        <div v-if="!quickLogin" class="authorize-buttons">
          <a :href="denyUrl" class="btn btn-secondary">{{ t('Deny') }}</a>
          <button type="submit" name="action" value="allow" class="btn btn-primary">{{ t('Authorize') }}</button>
        </div>

        <div v-else class="authorize-auto">
          <svg class="authorize-check" viewBox="0 0 52 52" aria-hidden="true">
            <circle class="authorize-check__circle" cx="26" cy="26" r="23"></circle>
            <path class="authorize-check__mark" d="M14.5 27 L22.5 35.5 L38 19"></path>
          </svg>
          <p class="authorize-auto-text" aria-live="polite">{{ autoText }}</p>
          <p class="authorize-auto-hint">
            {{ t('You can turn quick sign-in off in settings at any time.') }}
            <a v-if="quickSettingsUrl" :href="quickSettingsUrl">{{ t('Open settings') }}</a>
          </p>
        </div>
      </form>
    </div>

    <div class="authorize-footer">
      <p>{{ t('By authorizing, you agree to share your {:sitename} information with this app. You can revoke access at any time from your ') }}<a href="/dashboard">{{ t('Dashboard') }}</a>{{ t(' at any time.') }}</p>
    </div>
  </div>
</template>
