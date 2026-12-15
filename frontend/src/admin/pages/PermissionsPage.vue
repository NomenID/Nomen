<!--
 * Copyright (c) 2025-2026 Yunyun (Wang Yaoze)
 * Licensed under the GNU General Public License, version 3 only.
 * Attribution requests are in the NOTICE file.
 * Source: https://github.com/NomenID/Nomen
 * Project: https://nomenid.org/
-->

<script setup>
import { computed, onMounted, ref } from 'vue'
import { apiGet, apiPost } from '../../app/api'
import { useT } from '../../composables/useT.js'
import AdminPage from '../components/AdminPage.vue'
import AdminCard from '../components/AdminCard.vue'
import AdminBadge from '../components/AdminBadge.vue'
import AdminEmpty from '../components/AdminEmpty.vue'
import AdminAlert from '../components/AdminAlert.vue'

const { t } = useT()
const loading = ref(true)
const error = ref('')
const data = ref(null)
const saving = ref('')
const toast = ref('')
let toastTimer = 0

const roleGroup = ref('')
const roleName = ref('')
const applyingRole = ref(false)
const newGroupName = ref('')
const newGroupLabel = ref('')
const creatingGroup = ref(false)
const groupBusy = ref('')

// 显式可编辑的组（隐式组只展示，不可写规则）
const editableGroups = computed(() => (data.value?.groups || []).filter(g => !g.implicit))
const implicitGroups = computed(() => (data.value?.groups || []).filter(g => g.implicit))
const customGroups = computed(() => (data.value?.groups || []).filter(g => g.custom))
// 固定组（superadmin）全通，套用角色没意义
const roleTargets = computed(() => editableGroups.value.filter(g => !g.fixed))

function cellFor(group, ability) {
  return group.abilities?.[ability] || { allowed: null, override: false }
}

// fixed 组和受保护能力只有拿到 sudo.access 的人能改；普通管理员看得到锁
function locked(group, ability) {
  if (group.fixed) return true
  return ability.protected === true && data.value?.canManageProtected !== true
}

// 三态循环：默认 → allow → deny → 回默认（删规则）
function nextState(cell) {
  if (!cell.override) return 'allow'
  if (cell.allowed === true) return 'deny'
  return 'default'
}

async function toggle(group, ability) {
  if (group.fixed || (ability.protected === true && data.value?.canManageProtected !== true)) return

  const cell = cellFor(group, ability.name)
  const state = nextState(cell)
  saving.value = `${group.name}:${ability.name}`
  try {
    const result = await apiPost('/admin/permissions/rule', {
      group: group.name,
      ability: ability.name,
      state,
    })
    if (result.success) {
      group.abilities[ability.name] = { allowed: result.allowed, override: result.override }
      flash(`${ability.name}: ${
        result.allowed === null ? t('default') : result.allowed ? t('allowed') : t('denied')
      }`)
    } else {
      window.Nomen.toast(result.message || t('Operation failed'), 'error')
    }
  } catch (err) {
    window.Nomen.toast(t('Operation failed'), 'error')
  } finally {
    saving.value = ''
  }
}

function flash(message) {
  toast.value = message
  window.clearTimeout(toastTimer)
  toastTimer = window.setTimeout(() => { toast.value = '' }, 2500)
}

async function applyRole() {
  if (!roleGroup.value || !roleName.value) return
  applyingRole.value = true
  try {
    const result = await apiPost('/admin/permissions/role', {
      group: roleGroup.value,
      role: roleName.value,
    })
    if (result.success) {
      const group = (data.value?.groups || []).find(g => g.name === roleGroup.value)
      if (group) {
        for (const [name, cell] of Object.entries(result.abilities || {})) {
          group.abilities[name] = cell
        }
      }
      flash(t('Applied {:role} to {:group} ({:n} abilities)', {
        role: roleName.value, group: roleGroup.value, n: result.written,
      }))
    } else {
      window.Nomen.toast(result.message || t('Operation failed'), 'error')
    }
  } catch (err) {
    window.Nomen.toast(t('Operation failed'), 'error')
  } finally {
    applyingRole.value = false
  }
}

async function createGroup() {
  const name = newGroupName.value.trim().toLowerCase()
  const label = newGroupLabel.value.trim()
  if (!name || !label) return
  creatingGroup.value = true
  try {
    const result = await apiPost('/admin/permissions/groups/create', { name, label })
    if (result.success) {
      newGroupName.value = ''
      newGroupLabel.value = ''
      await load()
      flash(t('Group saved'))
    } else {
      window.Nomen.toast(result.message || t('Operation failed'), 'error')
    }
  } finally {
    creatingGroup.value = false
  }
}

async function renameGroup(group) {
  const label = String(group.draftLabel || '').trim()
  if (!label) return
  groupBusy.value = group.name
  try {
    const result = await apiPost('/admin/permissions/groups/update', { name: group.name, label })
    if (result.success) {
      group.label = label
      group.draftLabel = label
      flash(t('Group saved'))
    } else {
      window.Nomen.toast(result.message || t('Operation failed'), 'error')
    }
  } finally {
    groupBusy.value = ''
  }
}

async function deleteGroup(group) {
  const ok = await window.Nomen.confirm(
    t('Delete'),
    t('Delete {:name}?', { name: group.label || group.name }),
    { confirmText: t('Delete'), cancelText: t('Cancel') },
  )
  if (!ok) return
  groupBusy.value = group.name
  try {
    const result = await apiPost('/admin/permissions/groups/delete', { name: group.name })
    if (result.success) {
      await load()
      flash(t('Group deleted'))
    } else {
      window.Nomen.toast(result.message || t('Operation failed'), 'error')
    }
  } finally {
    groupBusy.value = ''
  }
}

async function load() {
  loading.value = true
  error.value = ''
  try {
    data.value = await apiGet('/api/admin/permissions')
    for (const group of data.value?.groups || []) {
      if (group.custom) group.draftLabel = group.label
    }
    const groups = roleTargets.value
    if (groups.length && !groups.some(g => g.name === roleGroup.value)) {
      roleGroup.value = groups[0].name
    }
    if ((data.value?.roles || []).length && !data.value.roles.some(r => r.name === roleName.value)) {
      roleName.value = data.value.roles[0].name
    }
  } catch (err) {
    error.value = t('Could not load the permission grid')
  } finally {
    loading.value = false
  }
}

onMounted(load)
</script>

<template>
  <AdminPage :title="t('Permissions')" :description="t('Click a cell to cycle: default → allow → deny. Deny wins.')">
    <template #actions>
      <router-link class="a-btn a-btn--ghost" to="/admin/users">{{ t('Users') }}</router-link>
    </template>

    <AdminAlert v-if="error" type="danger" :message="error" />
    <div v-else-if="loading" class="a-loading">{{ t('Loading…') }}</div>

    <template v-else-if="data">
      <transition name="a-fade">
        <div v-if="toast" class="perms-toast a-mono">{{ toast }}</div>
      </transition>

      <AdminCard
        v-if="data.roles.length && roleTargets.length"
        :title="t('Apply a role')"
        :description="t('A role grants a bundle of abilities to a group. You can still change any cell afterwards.')"
      >
        <div class="perms-role">
          <select v-model="roleGroup" class="a-input" :aria-label="t('Group')">
            <option v-for="group in roleTargets" :key="group.name" :value="group.name">{{ group.label }}</option>
          </select>
          <select v-model="roleName" class="a-input" :aria-label="t('Role')">
            <option v-for="role in data.roles" :key="role.name" :value="role.name">{{ role.label }}</option>
          </select>
          <button
            type="button"
            class="a-btn a-btn--ghost"
            :disabled="applyingRole || !roleGroup || !roleName"
            @click="applyRole"
          >{{ t('Apply') }}</button>
        </div>
        <p v-if="roleName" class="a-text a-text--muted perms-role-hint">
          {{ (data.roles.find(r => r.name === roleName)?.abilities || []).join(', ') }}
        </p>
      </AdminCard>

      <AdminCard :title="t('Groups')">
        <form class="perms-new-group" @submit.prevent="createGroup">
          <input
            v-model="newGroupName"
            class="a-input"
            type="text"
            :placeholder="t('Name')"
            :aria-label="t('Name')"
            maxlength="64"
            required
          >
          <input
            v-model="newGroupLabel"
            class="a-input"
            type="text"
            :placeholder="t('Label')"
            :aria-label="t('Label')"
            maxlength="100"
            required
          >
          <button
            class="a-btn a-btn--primary"
            type="submit"
            :disabled="creatingGroup || !newGroupName.trim() || !newGroupLabel.trim()"
          >{{ t('Add') }}</button>
        </form>
        <div v-if="customGroups.length" class="perms-custom-list">
          <div v-for="group in customGroups" :key="group.name" class="perms-custom-row">
            <span class="a-mono">{{ group.name }}</span>
            <input v-model="group.draftLabel" class="a-input" type="text" :aria-label="t('Label')" maxlength="100">
            <button
              class="a-btn a-btn--ghost a-btn--sm"
              type="button"
              :disabled="groupBusy === group.name"
              @click="renameGroup(group)"
            >{{ t('Save') }}</button>
            <button
              class="a-btn a-btn--ghost a-btn--sm"
              type="button"
              :disabled="groupBusy === group.name || !group.removable"
              :title="!group.removable ? t('The group is not empty. Remove its members first.') : ''"
              @click="deleteGroup(group)"
            >{{ t('Delete') }}</button>
            <span v-if="Number(group.members) > 0" class="a-sub">
              {{ t('{:n} member(s)', { n: group.members }) }}
            </span>
          </div>
        </div>
      </AdminCard>

      <AdminCard :title="t('Group × ability grid')">
        <div v-if="implicitGroups.length" class="a-badges perms-implicit">
          <span class="a-text a-text--muted">{{ t('Implicit groups:') }}</span>
          <AdminBadge v-for="group in implicitGroups" :key="group.name" tone="muted">
            {{ group.label }} ({{ group.name }})
          </AdminBadge>
        </div>

        <AdminEmpty v-if="!editableGroups.length" :text="t('No assignable groups. Add one in config/permissions.php.')" />
        <div v-else class="a-table-wrap perms-wrap">
          <table class="a-table perms-table">
            <thead>
              <tr>
                <th class="perms-group-col">{{ t('Group') }}</th>
                <th v-for="ability in data.abilities" :key="ability.name" class="perms-ab-col">
                  <span class="perms-ab-name a-mono" :title="ability.description">{{ ability.label }}</span>
                  <AdminBadge v-if="!ability.core" tone="muted">{{ t('plugin') }}</AdminBadge>
                  <AdminBadge v-if="ability.conditional" tone="muted">{{ t('by owner') }}</AdminBadge>
                  <AdminBadge v-if="ability.protected" tone="muted">{{ t('protected') }}</AdminBadge>
                </th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="group in editableGroups" :key="group.name">
                <td class="perms-group-col">
                  <strong>{{ group.label }}</strong>
                  <span class="a-mono a-sub">{{ group.name }}</span>
                  <span v-if="group.fixed" class="perms-fixed">{{ t('fixed') }}</span>
                  <span v-if="group.members !== null" class="a-sub perms-members">{{ t('{:n} member(s)', { n: group.members }) }}</span>
                </td>
                <td v-for="ability in data.abilities" :key="ability.name" class="perms-cell">
                  <button
                    type="button"
                    class="perms-toggle"
                    :class="{
                      'is-allow': cellFor(group, ability.name).allowed === true,
                      'is-deny': cellFor(group, ability.name).allowed === false,
                      'is-override': cellFor(group, ability.name).override,
                      'is-locked': locked(group, ability),
                    }"
                    :disabled="locked(group, ability) || saving === `${group.name}:${ability.name}`"
                    :title="locked(group, ability) ? t('Only a super administrator can change this') : ability.description"
                    @click="toggle(group, ability)"
                  >
                    <span v-if="cellFor(group, ability.name).allowed === true" class="icon icon-check" aria-hidden="true"></span>
                    <span v-else-if="cellFor(group, ability.name).allowed === false" class="icon icon-close" aria-hidden="true"></span>
                    <span v-else>—</span>
                  </button>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </AdminCard>
    </template>
  </AdminPage>
</template>

<style scoped>
.perms-implicit {
  margin-bottom: 14px;
  align-items: center;
}
.perms-role {
  display: flex;
  gap: 10px;
  align-items: center;
  flex-wrap: wrap;
}
.perms-role-hint {
  margin: 10px 0 0;
  font-size: 12px;
  word-break: break-word;
}
.perms-new-group,
.perms-custom-row {
  display: flex;
  gap: 8px;
  align-items: center;
  flex-wrap: wrap;
}
.perms-new-group .a-input {
  flex: 1 1 180px;
}
.perms-custom-list {
  margin-top: 14px;
  display: grid;
  gap: 8px;
}
.perms-custom-row .a-input {
  flex: 1 1 140px;
}
.perms-wrap {
  overflow-x: auto;
}
.perms-table th,
.perms-table td {
  white-space: nowrap;
}
.perms-group-col {
  position: sticky;
  left: 0;
  background: var(--color-bg-secondary);
  z-index: 1;
  min-width: 190px;
}
.perms-table thead .perms-group-col {
  background: var(--color-bg-tertiary);
}
.perms-table tbody tr:hover .perms-group-col {
  background: var(--color-bg-tertiary);
}
.perms-group-col strong,
.perms-group-col .a-mono,
.perms-group-col .a-sub,
.perms-fixed {
  display: block;
  margin-top: 2px;
}
.perms-fixed {
  font-size: 11px;
  color: var(--color-text-subtle);
}
.perms-members {
  margin-top: 4px;
}
.perms-ab-col {
  vertical-align: bottom;
  padding-bottom: 8px;
}
.perms-ab-name {
  display: block;
  max-width: 140px;
  overflow: hidden;
  text-overflow: ellipsis;
}
.perms-cell {
  text-align: center;
}
.perms-toggle {
  width: 34px;
  height: 30px;
  border: 1px solid var(--color-border);
  border-radius: 6px;
  background: transparent;
  cursor: pointer;
  font-size: 13px;
  line-height: 1;
  color: var(--color-text-muted);
}
.perms-toggle:hover {
  border-color: var(--color-border-hover);
}
.perms-toggle:focus-visible {
  outline: 2px solid var(--color-primary);
  outline-offset: 1px;
}
.perms-toggle.is-locked {
  opacity: 0.55;
  cursor: not-allowed;
}
.perms-toggle.is-allow {
  background: var(--color-success-light);
  border-color: var(--color-success);
  color: var(--color-success);
  font-weight: 500;
}
.perms-toggle.is-deny {
  background: var(--color-danger-light);
  border-color: var(--color-danger);
  color: var(--color-danger);
  font-weight: 500;
}
.perms-toggle {
  position: relative;
}
.perms-toggle.is-override::before {
  content: '';
  position: absolute;
  top: 2px;
  right: 2px;
  width: 5px;
  height: 5px;
  border-radius: 50%;
  background: var(--color-text-muted);
}
.perms-toast {
  position: sticky;
  top: 4px;
  z-index: 5;
  margin-bottom: 10px;
  padding: 8px 12px;
  border-radius: 8px;
  background: var(--color-bg-secondary);
  border: 1px solid var(--color-border);
  font-size: 12px;
}
</style>
