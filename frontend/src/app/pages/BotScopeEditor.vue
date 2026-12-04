<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { useT } from '../../composables/useT.js'

const { t } = useT()

// model 由父组件持有：{ [audienceId]: { enabled, scopes: [], sites: [], allSites: bool } }
// 这里直接改它的属性，父组件的请求体每次都从 model 现读，不需要再同步一份。
const props = defineProps({
  audiences: { type: Array, default: () => [] },
  model: { type: Object, required: true },
  locked: { type: Array, default: null },
  idPrefix: { type: String, default: 'bot' },
})

function state(id) {
  if (!props.model[id]) {
    props.model[id] = { enabled: false, scopes: [], sites: [], allSites: false }
  }
  return props.model[id]
}

function available(id) {
  return !Array.isArray(props.locked) || props.locked.includes(id)
}

function togglePlatform(id) {
  const row = state(id)
  if (!available(id)) return
  row.enabled = !row.enabled
}

function levelOf(id, group) {
  const picked = group.scopes.filter((scope) => state(id).scopes.includes(scope.id))
  if (!picked.length) return 'none'
  return picked.some((scope) => scope.level === 'write') ? 'write' : 'read'
}

function hasLevel(group, level) {
  return group.scopes.some((scope) => scope.level === level)
}

// 写包含读：和 Cloudflare / GitHub 的 Edit ⊃ Read 一个意思
function setLevel(id, group, level) {
  const row = state(id)
  const own = new Set(group.scopes.map((scope) => scope.id))
  const kept = row.scopes.filter((scope) => !own.has(scope))

  if (level === 'read') {
    group.scopes.filter((scope) => scope.level === 'read').forEach((scope) => kept.push(scope.id))
  } else if (level === 'write') {
    group.scopes.forEach((scope) => kept.push(scope.id))
  }

  row.scopes = [...new Set(kept)]
}

function toggleSite(id, site) {
  const row = state(id)
  row.sites = row.sites.includes(site)
    ? row.sites.filter((item) => item !== site)
    : [...row.sites, site]
}
</script>

<template>
  <div class="botk-editor">
    <div class="botk-platforms" role="group" :aria-label="t('Platforms')">
      <button
        v-for="audience in audiences"
        :key="audience.id"
        type="button"
        class="botk-platform"
        :class="{ 'is-on': state(audience.id).enabled, 'is-locked': !available(audience.id) }"
        :disabled="!available(audience.id)"
        :aria-pressed="state(audience.id).enabled"
        @click="togglePlatform(audience.id)"
      >
        <span class="botk-platform__name">{{ audience.label }}</span>
        <span v-if="audience.site" class="botk-platform__site">{{ audience.site.replace(/^https?:\/\//, '') }}</span>
        <span v-else class="botk-platform__site">{{ t('This site') }}</span>
      </button>
    </div>

    <section
      v-for="audience in audiences"
      v-show="state(audience.id).enabled"
      :key="audience.id + '-panel'"
      class="botk-panel"
    >
      <header class="botk-panel__head">
        <h3>{{ audience.label }}</h3>
        <a v-if="audience.site" :href="audience.site" class="botk-panel__link" rel="noopener" target="_blank">{{ t('Open') }}</a>
      </header>

      <div class="botk-table" role="table">
        <div class="botk-table__head" role="row">
          <span role="columnheader">{{ t('Resource') }}</span>
          <span role="columnheader">{{ t('Access') }}</span>
        </div>

        <div v-for="group in audience.groups" :key="group.id" class="botk-table__row" role="row">
          <div class="botk-table__resource" role="cell">
            <strong>{{ group.label }}</strong>
            <small v-if="group.scopes[0]?.description">{{ group.scopes[0].description }}</small>
          </div>
          <div role="cell">
            <select
              class="botk-level"
              :value="levelOf(audience.id, group)"
              :aria-label="group.label"
              @change="setLevel(audience.id, group, $event.target.value)"
            >
              <option value="none">{{ t('No access') }}</option>
              <option v-if="hasLevel(group, 'read')" value="read">{{ t('Read') }}</option>
              <option v-if="hasLevel(group, 'write')" value="write">{{ t('Write') }}</option>
            </select>
          </div>
        </div>

        <div v-if="audience.implicit" class="botk-table__row botk-table__row--fixed" role="row">
          <div class="botk-table__resource" role="cell">
            <label class="botk-own">
              <input type="checkbox" checked disabled>
              <strong>{{ audience.implicit.label }}</strong>
            </label>
            <small>{{ audience.implicit.description }}</small>
          </div>
          <div role="cell" class="botk-table__hint">{{ t('Always on') }}</div>
        </div>
      </div>

      <div v-if="audience.resources.label" class="botk-resources">
        <div class="botk-resources__head">
          <h4>{{ audience.resources.label }}</h4>
          <label v-if="!audience.resources.error && audience.resources.items.length" class="botk-check">
            <input
              type="checkbox"
              :checked="state(audience.id).allSites"
              @change="state(audience.id).allSites = $event.target.checked"
            >
            <span>{{ t('All') }}</span>
          </label>
        </div>

        <p v-if="audience.resources.error" class="botk-note botk-note--error">
          {{ audience.resources.error }}
        </p>
        <p v-else-if="!audience.resources.items.length" class="botk-note">
          {{ t('No sites found. A key with write access can still create one.') }}
        </p>
        <div v-else-if="!state(audience.id).allSites" class="botk-sites">
          <label v-for="item in audience.resources.items" :key="item.id" class="botk-check">
            <input
              type="checkbox"
              :checked="state(audience.id).sites.includes(item.id)"
              @change="toggleSite(audience.id, item.id)"
            >
            <span>{{ item.name }}</span>
          </label>
        </div>
        <p v-else class="botk-note">{{ t('Every site this account can reach, including the ones this key creates.') }}</p>
      </div>
    </section>
  </div>
</template>

<style scoped>
.botk-platforms {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: var(--space-2);
}

.botk-platform {
  display: flex;
  flex-direction: column;
  gap: 2px;
  padding: var(--space-3);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  background: var(--color-bg);
  color: var(--color-text);
  text-align: left;
  cursor: pointer;
}

.botk-platform:hover {
  border-color: var(--color-border-hover);
}

.botk-platform.is-on {
  border-color: var(--color-primary);
  background: var(--color-primary-light);
}

.botk-platform.is-locked {
  cursor: default;
  opacity: 0.7;
}

.botk-platform__name {
  font-size: var(--text-sm);
  font-weight: 600;
}

.botk-platform__site {
  font-size: var(--text-2xs);
  color: var(--color-text-muted);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.botk-panel {
  margin-top: var(--space-3);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-md);
  overflow: hidden;
}

.botk-panel__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--space-3);
  padding: var(--space-3) var(--space-4);
  background: var(--color-bg-secondary);
  border-bottom: 1px solid var(--color-border);
}

.botk-panel__head h3 {
  margin: 0;
  font-size: var(--text-sm);
}

.botk-panel__link {
  font-size: var(--text-xs);
  color: var(--color-text-muted);
}

.botk-table__head,
.botk-table__row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 140px;
  gap: var(--space-3);
  align-items: center;
  padding: var(--space-3) var(--space-4);
}

.botk-table__head {
  font-size: var(--text-2xs);
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: var(--color-text-subtle);
  border-bottom: 1px solid var(--color-border);
}

.botk-table__row + .botk-table__row {
  border-top: 1px solid var(--color-border);
}

.botk-table__row--fixed {
  background: var(--color-bg-secondary);
}

.botk-table__resource {
  display: flex;
  flex-direction: column;
  gap: 2px;
  min-width: 0;
}

.botk-table__resource strong {
  font-size: var(--text-sm);
  font-weight: 600;
}

.botk-table__resource small {
  color: var(--color-text-muted);
  font-size: var(--text-xs);
  line-height: 1.5;
}

.botk-table__hint {
  font-size: var(--text-xs);
  color: var(--color-text-muted);
}

.botk-level {
  width: 100%;
  padding: var(--space-2);
  border: 1px solid var(--color-border);
  border-radius: var(--radius-sm);
  background: var(--color-bg);
  color: var(--color-text);
  font-size: var(--text-sm);
}

.botk-own {
  display: flex;
  align-items: center;
  gap: var(--space-2);
  cursor: default;
}

.botk-resources {
  padding: var(--space-3) var(--space-4) var(--space-4);
  border-top: 1px solid var(--color-border);
}

.botk-resources__head {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: var(--space-3);
  margin-bottom: var(--space-2);
}

.botk-resources__head h4 {
  margin: 0;
  font-size: var(--text-xs);
  font-weight: 600;
  color: var(--color-text-muted);
}

.botk-sites {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
  gap: var(--space-1) var(--space-4);
}

.botk-check {
  display: flex;
  align-items: center;
  gap: var(--space-2);
  font-size: var(--text-sm);
  cursor: pointer;
}

.botk-note {
  margin: 0;
  font-size: var(--text-xs);
  color: var(--color-text-muted);
}

.botk-note--error {
  color: var(--color-danger);
}

@media (max-width: 640px) {
  .botk-table__head,
  .botk-table__row {
    grid-template-columns: minmax(0, 1fr) 110px;
    padding: var(--space-3);
  }
}
</style>
