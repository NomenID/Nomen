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
import { paginationItems } from '../pagination.js'

const { t } = useT()

const props = defineProps({
  page: { type: Number, default: 1 },
  pages: { type: Number, default: 1 },
  total: { type: Number, default: 0 },
})
const emit = defineEmits(['change'])

const items = computed(() => paginationItems(props.page, props.pages))

function go(page) {
  if (page < 1 || page > props.pages || page === props.page) return
  emit('change', page)
}
</script>

<template>
  <div v-if="pages > 1 || total > 0" class="a-pagination">
    <span class="a-pagination__info">{{ t('Page {:page} of {:pages} · {:total} in total', { page, pages, total }) }}</span>
    <nav v-if="pages > 1" class="a-pagination__nav" :aria-label="t('Page')">
      <button
        class="a-pagination__arrow"
        type="button"
        :disabled="page <= 1"
        :aria-label="t('Previous')"
        :title="t('Previous')"
        @click="go(page - 1)"
      >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="m15 18-6-6 6-6" />
        </svg>
      </button>
      <div class="a-pagination__pages">
        <template v-for="(item, index) in items" :key="item === 'gap' ? 'gap-' + index : item">
          <span v-if="item === 'gap'" class="a-pagination__gap" aria-hidden="true">…</span>
          <span v-else-if="item === page" class="a-pagination__page is-current" aria-current="page">{{ item }}</span>
          <button v-else class="a-pagination__page" type="button" @click="go(item)">{{ item }}</button>
        </template>
      </div>
      <button
        class="a-pagination__arrow"
        type="button"
        :disabled="page >= pages"
        :aria-label="t('Next')"
        :title="t('Next')"
        @click="go(page + 1)"
      >
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="m9 18 6-6-6-6" />
        </svg>
      </button>
    </nav>
  </div>
</template>
