<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed } from 'vue'
import { useT } from '../../composables/useT.js'
import BaseAlert from '../../components/BaseAlert.vue'

const { t } = useT()

const props = defineProps({
  csrf: { type: String, default: '' },
  brandLogo: { type: String, default: '/assets/brand/nomen-icon.svg' },
  username: { type: String, default: '' },
  maskedEmail: { type: String, default: '' },
  disabledAt: { type: String, default: '' },
  showReason: { type: Boolean, default: false },
  reason: { type: String, default: '' },
  appealEnabled: { type: Boolean, default: false },
  appealBlocked: { type: Boolean, default: false },
  appeal: { type: Object, default: null },
  canAppeal: { type: Boolean, default: false },
  canReply: { type: Boolean, default: false },
  limitReached: { type: Boolean, default: false },
  messageLimit: { type: Number, default: 0 },
  userMessageCount: { type: Number, default: 0 },
  error: { type: String, default: '' },
  success: { type: String, default: '' },
  supportEmail: { type: String, default: '' },
  appealUrl: { type: String, default: '/account/appeal' },
  replyUrl: { type: String, default: '/account/appeal/reply' },
  signInUrl: { type: String, default: '/login' },
})

const appealStatus = computed(() => {
  const status = props.appeal?.status || ''
  if (status === 'pending') return { label: t('Pending'), tone: 'pending' }
  if (status === 'approved') return { label: t('Approved'), tone: 'approved' }
  if (status === 'rejected') return { label: t('Rejected'), tone: 'rejected' }
  if (status === 'closed') return { label: t('Closed'), tone: 'closed' }
  return null
})

const remainingMessages = computed(() => {
  if (!props.canReply || props.messageLimit <= 0) return null
  return Math.max(0, props.messageLimit - props.userMessageCount)
})
</script>

<template>
  <div class="auth-card auth-card--wide account-disabled">
    <div class="auth-header">
      <div class="auth-logo">
        <img :src="brandLogo" alt="" width="48" height="48">
      </div>
      <h1>{{ t('This account has been disabled') }}</h1>
    </div>

    <BaseAlert v-if="error" type="error" :message="error" />
    <BaseAlert v-if="success" type="success" :message="success" />

    <dl class="account-disabled__account">
      <div>
        <dt>{{ t('Username') }}</dt>
        <dd>@{{ username }}</dd>
      </div>
      <div v-if="maskedEmail">
        <dt>{{ t('Email') }}</dt>
        <dd>{{ maskedEmail }}</dd>
      </div>
      <div v-if="disabledAt">
        <dt>{{ t('Disabled') }}</dt>
        <dd>{{ disabledAt }}</dd>
      </div>
    </dl>

    <section v-if="showReason" class="account-disabled__reason">
      <h2>{{ t('Reason') }}</h2>
      <p>{{ reason }}</p>
    </section>

    <section v-if="appealEnabled" class="account-disabled__appeal">
      <h2>{{ t('Appeal') }}</h2>

      <p v-if="appealBlocked" class="account-disabled__blocked">
        {{ t('Appeals are disabled for this account.') }}
      </p>

      <template v-if="appeal">
        <div class="account-disabled__status">
          <span class="account-disabled__badge" :data-tone="appealStatus?.tone">
            {{ appealStatus?.label }}
          </span>
          <span v-if="appeal.createdAt" class="account-disabled__time">
            {{ t('Submitted at') }} {{ appeal.createdAt }}
          </span>
        </div>

        <ol class="account-disabled__thread">
          <li
            v-for="(message, index) in appeal.messages"
            :key="message.id || 'message-' + index"
            class="account-disabled__message"
            :class="{ 'is-admin': message.authorType === 'admin' }"
          >
            <div class="account-disabled__message-head">
              <span class="account-disabled__message-author">
                {{ message.authorType === 'admin' ? t('Administrator') : (message.authorName || t('User')) }}
              </span>
              <span v-if="message.authorType === 'admin' && message.authorName" class="account-disabled__message-name">
                {{ message.authorName }}
              </span>
              <span class="account-disabled__time">{{ message.createdAt }}</span>
            </div>
            <p class="account-disabled__message-body">{{ message.body }}</p>
          </li>
        </ol>

        <form v-if="canReply" class="account-disabled__form" :action="replyUrl" method="post">
          <input type="hidden" name="_csrf" :value="csrf">
          <input type="hidden" name="appeal_unid" :value="appeal.unid">
          <label for="account-appeal-reply">{{ t('Reply') }}</label>
          <textarea id="account-appeal-reply" name="message" rows="3" maxlength="2000" required></textarea>
          <button type="submit" class="btn btn-primary">{{ t('Reply') }}</button>
          <p v-if="remainingMessages !== null" class="account-disabled__hint">
            {{ t('Messages left: {:count}', { count: remainingMessages }) }}
          </p>
        </form>

        <p v-if="limitReached" class="account-disabled__hint">
          {{ t('You have reached the message limit. Wait for an administrator to reply.') }}
        </p>
      </template>

      <form v-if="canAppeal" class="account-disabled__form" :action="appealUrl" method="post">
        <input type="hidden" name="_csrf" :value="csrf">
        <label for="account-appeal-message">{{ t('Appeal description') }}</label>
        <textarea id="account-appeal-message" name="message" rows="4" maxlength="2000" required></textarea>
        <button type="submit" class="btn btn-primary">{{ t('Submit request') }}</button>
      </form>
    </section>

    <p v-if="supportEmail" class="account-disabled__help">
      {{ t('Need help? Contact support.') }}
      <a :href="'mailto:' + supportEmail">{{ supportEmail }}</a>
    </p>

    <p class="account-disabled__footer">
      <a :href="signInUrl">{{ t('Sign in') }}</a>
    </p>
  </div>
</template>

<style scoped>
.account-disabled {
  max-width: 560px;
}

.account-disabled__account {
  display: grid;
  gap: 6px;
  margin: 0 0 24px;
  padding: 14px 16px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-bg-tertiary);
  text-align: left;
}

.account-disabled__account > div {
  display: flex;
  gap: 12px;
  align-items: baseline;
}

.account-disabled__account dt {
  flex: 0 0 96px;
  color: var(--color-text-muted);
  font-size: var(--text-xs);
}

.account-disabled__account dd {
  margin: 0;
  font-size: var(--text-sm);
  word-break: break-word;
}

.account-disabled__reason {
  margin: 0 0 24px;
  padding: 14px 16px;
  border-left: 3px solid var(--color-danger);
  border-radius: 0 var(--radius-md) var(--radius-md) 0;
  background: var(--color-bg-tertiary);
  text-align: left;
}

.account-disabled__reason h2,
.account-disabled__appeal h2 {
  margin: 0 0 8px;
  font-size: var(--text-sm);
  font-weight: 500;
  color: var(--color-text-muted);
}

.account-disabled__reason p {
  margin: 0;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
  line-height: 1.6;
}

.account-disabled__appeal {
  margin-top: 24px;
  text-align: left;
}

.account-disabled__blocked {
  margin: 0 0 16px;
  padding: 10px 12px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-bg-tertiary);
  color: var(--color-text-muted);
  font-size: var(--text-sm);
}

.account-disabled__status {
  display: flex;
  align-items: center;
  gap: 10px;
  flex-wrap: wrap;
  margin-bottom: 12px;
}

.account-disabled__badge {
  display: inline-flex;
  align-items: center;
  padding: 2px 9px;
  border: 1px solid var(--color-border);
  border-radius: 999px;
  background: var(--color-bg-tertiary);
  color: var(--color-text-muted);
  font-size: var(--text-xs);
  font-weight: 500;
}

.account-disabled__badge[data-tone="pending"] {
  color: var(--color-warning, var(--color-text));
}

.account-disabled__badge[data-tone="approved"] {
  color: var(--color-success, var(--color-text));
}

.account-disabled__badge[data-tone="rejected"] {
  color: var(--color-danger, var(--color-text));
}

.account-disabled__time {
  color: var(--color-text-muted);
  font-size: var(--text-xs);
}

.account-disabled__thread {
  display: grid;
  gap: 10px;
  margin: 0 0 16px;
  padding: 0;
  list-style: none;
}

.account-disabled__message {
  padding: 10px 12px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
}

.account-disabled__message.is-admin {
  border-left: 3px solid var(--color-primary);
  background: var(--color-bg-tertiary);
}

.account-disabled__message-head {
  display: flex;
  align-items: baseline;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: 4px;
}

.account-disabled__message-author {
  color: var(--color-text-muted);
  font-size: var(--text-xs);
  font-weight: 500;
}

.account-disabled__message-name {
  color: var(--color-text-muted);
  font-size: var(--text-xs);
}

.account-disabled__message-body {
  margin: 0;
  font-size: var(--text-sm);
  line-height: 1.55;
  white-space: pre-wrap;
  overflow-wrap: anywhere;
}

.account-disabled__form {
  display: grid;
  gap: 8px;
  margin-top: 16px;
}

.account-disabled__form label {
  display: block;
  color: var(--color-text-muted);
  font-size: var(--text-xs);
}

.account-disabled__form textarea {
  width: 100%;
  min-height: 96px;
  resize: vertical;
  padding: 10px 12px;
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-bg-tertiary);
  color: var(--color-text);
  font: inherit;
  line-height: 1.5;
}

.account-disabled__form textarea:focus {
  outline: none;
  border-color: var(--color-primary);
  box-shadow: 0 0 0 3px var(--color-primary-light);
}

.account-disabled__form .btn {
  justify-self: start;
}

.account-disabled__hint {
  margin: 0;
  color: var(--color-text-muted);
  font-size: var(--text-xs);
}

.account-disabled__help,
.account-disabled__footer {
  margin: 20px 0 0;
  text-align: center;
  font-size: var(--text-sm);
  color: var(--color-text-muted);
}

.account-disabled__help a,
.account-disabled__footer a {
  color: var(--color-primary);
}
</style>
