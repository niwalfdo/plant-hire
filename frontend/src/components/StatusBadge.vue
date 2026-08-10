<script setup lang="ts">
import { computed } from 'vue'

import { formatStatus } from '@/lib/format'

const props = defineProps<{
  status: string
}>()

const tone = computed(() => {
  switch (props.status) {
    case 'active':
    case 'available':
    case 'confirmed':
    case 'in_progress':
    case 'valid':
      return 'ok'
    case 'quoted':
    case 'scheduled':
    case 'on_leave':
    case 'maintenance':
      return 'warn'
    case 'cancelled':
    case 'inactive':
    case 'archived':
    case 'retired':
    case 'expired':
    case 'revoked':
      return 'danger'
    default:
      return 'neutral'
  }
})

const classes = computed(() => {
  switch (tone.value) {
    case 'ok':
      return 'bg-[var(--accent-soft)] text-[var(--ok)]'
    case 'warn':
      return 'bg-amber-50 text-amber-800'
    case 'danger':
      return 'bg-red-50 text-[var(--danger)]'
    default:
      return 'bg-white text-[var(--muted)]'
  }
})
</script>

<template>
  <span class="inline-flex rounded px-2 py-0.5 text-xs font-semibold tracking-wide capitalize" :class="classes">
    {{ formatStatus(status) }}
  </span>
</template>
