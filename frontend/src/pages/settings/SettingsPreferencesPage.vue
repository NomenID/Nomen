<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed, inject, reactive, ref } from 'vue'
import { apiPost } from '../../app/api'
import { toast } from '../../lib/toast.js'
import { url } from '../../lib/url.js'
import { useT } from '../../composables/useT.js'

const { t } = useT()
const data = inject('settingsData')
const csrf = inject('csrf')

const locales = computed(() => data.value.locales || [])
const currentLocale = computed(() => data.value.currentLocale || '')
const skins = computed(() => data.value.skins || [])
const currentSkin = computed(() => data.value.currentSkin || '')
const timeZone = computed(() => data.value.timeZone || null)
const contactVerified = computed(() => !!data.value.user?.contactVerified)

const notif = reactive({
  system_important: !!data.value.notifSettings?.notify_system_important,
  system_general: !!data.value.notifSettings?.notify_system_general,
  system_interact: !!data.value.notifSettings?.notify_system_interact,
})
const notifSaving = ref(false)

async function saveNotif() {
  if (notifSaving.value) return
  notifSaving.value = true
  try {
    const result = await apiPost('/settings/notifications', {
      notify_system_important: notif.system_important ? '1' : '',
      notify_system_general: notif.system_general ? '1' : '',
      notify_system_interact: notif.system_interact ? '1' : '',
    })
    toast(result.message || (result.success ? t('Saved') : t('Save failed')), result.success ? 'success' : 'error')
  } catch (err) {
    toast(t('Network error'), 'error')
  } finally {
    notifSaving.value = false
  }
}
</script>

<template>
  <div class="settings-section" id="sec-locale" v-if="locales.length">
    <h2>{{ t('Interface language') }}</h2>
    <p class="form-hint" style="margin-bottom:16px;">{{ t('Language for the {:sitename} interface and system emails. Signed-out devices follow the browser language') }}</p>
    <form method="POST" :action="url('/settings/locale')">
      <input type="hidden" name="_csrf" :value="csrf">
      <div class="form-group" style="margin-bottom:16px;">
        <label for="locale-select">{{ t('Language') }}</label>
        <select id="locale-select" name="locale">
          <option v-for="entry in locales" :key="entry.slug" :value="entry.slug" :selected="entry.slug === currentLocale">
            {{ entry.name }} ({{ entry.english }})
          </option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">{{ t('Save') }}</button>
    </form>
  </div>

  <div class="settings-section" id="sec-skin">
    <h2>{{ t('Appearance') }}</h2>
    <p class="form-hint" style="margin-bottom:16px;">{{ t('Choose how the site looks. Devices that are not signed in use the site default skin.') }}</p>
    <form method="POST" :action="url('/settings/skin')">
      <input type="hidden" name="_csrf" :value="csrf">
      <div class="form-group" style="margin-bottom:16px;">
        <label for="skin-select">{{ t('Skins') }}</label>
        <select id="skin-select" name="skin">
          <option v-for="entry in skins" :key="entry.slug" :value="entry.slug" :selected="entry.slug === currentSkin">
            {{ entry.name }}
          </option>
        </select>
      </div>
      <button type="submit" class="btn btn-primary">{{ t('Save') }}</button>
    </form>
  </div>

  <div class="settings-section" id="sec-timezone" v-if="timeZone">
    <h2>{{ t('Time zone') }}</h2>
    <template v-if="timeZone.allowed">
      <p class="form-hint" style="margin-bottom:16px;">{{ t('Times in the interface and emails use this time zone.') }}</p>
      <form method="POST" :action="url('/settings/timezone')">
        <input type="hidden" name="_csrf" :value="csrf">
        <div class="form-group" style="margin-bottom:16px;">
          <label for="timezone-select">{{ t('Your time zone') }}</label>
          <select id="timezone-select" name="timezone">
            <option value="" :selected="!timeZone.current">{{ t('Use site default ({:zone})', { zone: timeZone.site }) }}</option>
            <optgroup v-for="group in timeZone.groups" :key="group.label" :label="group.label">
              <option v-for="entry in group.zones" :key="entry.name" :value="entry.name" :selected="entry.name === timeZone.current">
                {{ entry.label }}
              </option>
            </optgroup>
          </select>
        </div>
        <button type="submit" class="btn btn-primary">{{ t('Save') }}</button>
      </form>
    </template>
    <p v-else class="form-hint">{{ t('This site uses {:zone} for everyone.', { zone: timeZone.site }) }}</p>
  </div>

  <div class="settings-section" id="sec-notifications">
    <h2>{{ t('Email notification preferences') }}</h2>
    <p v-if="!contactVerified" class="form-hint" style="margin-bottom:16px;">
      {{ t('Bind and verify an email before turning on email notifications.') }}
      <a :href="url('/settings/security') + '#sec-emails'">{{ t('Email addresses') }}</a>
    </p>
    <p v-else class="form-hint" style="margin-bottom:16px;">{{ t('Checked categories are also emailed to you. In-site messages (the bell, top right) always arrive regardless of these switches') }}</p>
    <form v-if="contactVerified" @submit.prevent="saveNotif">
      <label class="notif-pref-item">
        <input v-model="notif.system_important" type="checkbox" value="1">
        <span class="notif-pref-item__text">
          <strong>{{ t('Important system notice') }}</strong>
          <span class="form-hint">{{ t('Security events that need immediate attention (keep this on)') }}</span>
        </span>
      </label>
      <label class="notif-pref-item">
        <input v-model="notif.system_general" type="checkbox" value="1">
        <span class="notif-pref-item__text">
          <strong>{{ t('General system notice') }}</strong>
          <span class="form-hint">{{ t('General notices: security advice, feature updates') }}</span>
        </span>
      </label>
      <label class="notif-pref-item">
        <input v-model="notif.system_interact" type="checkbox" value="1">
        <span class="notif-pref-item__text">
          <strong>{{ t('System interaction') }}</strong>
          <span class="form-hint">{{ t('Interactions related to your account') }}</span>
        </span>
      </label>
      <button type="submit" class="btn btn-primary" style="margin-top:12px;" :disabled="notifSaving">{{ notifSaving ? t('Saving...') : t('Save') }}</button>
    </form>
  </div>
</template>
