<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { ref } from 'vue'
import { useT } from '../../composables/useT.js'
const { t } = useT()
import BaseAlert from '../../components/BaseAlert.vue'
import CaptchaInput from '../../components/CaptchaInput.vue'

const is2027 = (document.querySelector('meta[name="nomen_skin"]')?.content || '') === 'nomen-2027'

const props = defineProps({
  csrf: { type: String, default: '' },
  error: { type: String, default: '' },
  success: { type: String, default: '' },
  redirectTo: { type: String, default: '/dashboard' },
  brandLogo: { type: String, default: '/assets/brand/nomen-icon.svg' },
  legalLinks: { type: Array, default: () => [] },
  additionalTerms: { type: Array, default: () => [] },
})

const captcha = ref('')
</script>

<template>
  <div class="auth-card">
    <div class="auth-header">
      <div class="auth-logo">
        <img :src="props.brandLogo" alt="" width="48" height="48">
      </div>
      <h1>{{ t('Temp key sign-in') }}</h1>
      <p>{{ t('Use a temp key to sign in quickly and skip device verification') }}</p>
    </div>

    <BaseAlert v-if="props.error" type="error" :message="props.error" />
    <BaseAlert v-if="props.success" type="success" :message="props.success" />

    <form method="POST" action="/login/temp-key" class="auth-form">
      <input type="hidden" name="_csrf" :value="props.csrf">
      <input type="hidden" name="redirect_to" :value="props.redirectTo">

      <div class="form-group">
        <label for="tempkey-username">{{ t('Username or email') }}</label>
        <input
          id="tempkey-username"
          name="username"
          type="text"
          required
          autofocus
          :placeholder="t('Enter a username or email address')"
        >
      </div>

      <div class="form-group">
        <label for="tempkey-key">{{ t('Temp key') }}</label>
        <input
          id="tempkey-key"
          name="temp_key"
          type="password"
          required
          :placeholder="t('Enter the temp key')"
        >
      </div>

      <p class="form-hint">
        {{ t('Temp keys only skip new-device verification (e.g. on a school computer) and never affect your password.') }}<br>
        {{ t('Create and manage temp keys in account settings.') }}
      </p>

      <div class="form-group form-group--inline">
        <label class="checkbox-label">
          <input type="checkbox" name="temporary" value="1">
          <span class="checkmark"></span>
          <span>{{ t('This is a public device') }}</span>
        </label>
      </div>

      <div class="form-group">
        <label>{{ t('Code') }}</label>
        <CaptchaInput v-model="captcha" input-id="tempkey-captcha" img-id="tempkey-captcha-img" />
      </div>

      <div class="auth-legal" v-if="props.legalLinks.length">
        <p>
          {{ t('By signing in, you agree to the') }}
          <template v-for="(link, i) in props.legalLinks" :key="link.url">
            <span v-if="i > 0"> · </span>
            <a :href="link.url" target="_blank">{{ t(link.label) }}</a>
          </template>
        </p>
      </div>

      <div class="auth-legal" v-if="props.additionalTerms.length">
        <p>
          {{ t('Additional terms') }}:
          <template v-for="(link, i) in props.additionalTerms" :key="link.url">
            <span v-if="i > 0"> · </span>
            <a :href="link.url" target="_blank">{{ t(link.label) }}</a>
          </template>
        </p>
      </div>

      <button type="submit" class="btn btn-primary" :class="{ 'btn-block': !is2027 }">{{ t('Sign in') }}</button>
    </form>

    <div class="auth-footer">
      <p><a href="/login">{{ t('Back to password sign-in') }}</a></p>
    </div>
  </div>
</template>
