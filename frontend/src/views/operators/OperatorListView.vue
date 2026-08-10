<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'

import { listOperators } from '@/api/resources'
import StatusBadge from '@/components/StatusBadge.vue'
import { validationMessage } from '@/lib/format'
import type { Operator } from '@/types/api'

const items = ref<Operator[]>([])
const search = ref('')
const loading = ref(true)
const error = ref<string | null>(null)

async function load() {
  loading.value = true
  error.value = null
  try {
    items.value = (await listOperators({ search: search.value })).data
  } catch (err) {
    error.value = validationMessage(err)
  } finally {
    loading.value = false
  }
}

onMounted(load)
watch(search, () => {
  void load()
})
</script>

<template>
  <div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-3xl font-semibold tracking-tight">Operators</h1>
        <p class="mt-1 text-[var(--muted)]">Crew who can be assigned to plant.</p>
      </div>
      <RouterLink
        to="/operators/new"
        class="rounded-md bg-[var(--accent)] px-4 py-2 text-sm font-semibold text-white hover:opacity-90"
      >
        Add operator
      </RouterLink>
    </div>

    <input
      v-model="search"
      type="search"
      placeholder="Search name or employee code…"
      class="mb-6 w-full max-w-md rounded-md border border-[var(--line)] bg-white px-3 py-2 text-sm"
    />

    <p v-if="loading" class="text-[var(--muted)]">Loading…</p>
    <p v-else-if="error" class="text-[var(--danger)]">{{ error }}</p>

    <table v-else class="min-w-full text-left text-sm">
      <thead class="border-b border-[var(--line)] text-[var(--muted)]">
        <tr>
          <th class="py-2 pr-4 font-medium">Code</th>
          <th class="py-2 pr-4 font-medium">Name</th>
          <th class="py-2 pr-4 font-medium">Licence</th>
          <th class="py-2 font-medium">Status</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="operator in items" :key="operator.id" class="border-b border-[var(--line)]/70">
          <td class="py-3 pr-4">
            <RouterLink :to="`/operators/${operator.id}/edit`" class="font-medium text-[var(--accent)]">
              {{ operator.employee_code }}
            </RouterLink>
          </td>
          <td class="py-3 pr-4">{{ operator.full_name }}</td>
          <td class="py-3 pr-4">{{ operator.licence_number || '—' }}</td>
          <td class="py-3"><StatusBadge :status="operator.status" /></td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
