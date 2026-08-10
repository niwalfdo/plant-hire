<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'

import { listEquipment } from '@/api/resources'
import StatusBadge from '@/components/StatusBadge.vue'
import { formatMoney, validationMessage } from '@/lib/format'
import type { Equipment } from '@/types/api'

const items = ref<Equipment[]>([])
const search = ref('')
const loading = ref(true)
const error = ref<string | null>(null)

async function load() {
  loading.value = true
  error.value = null
  try {
    items.value = (await listEquipment({ search: search.value })).data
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
        <h1 class="text-3xl font-semibold tracking-tight">Equipment</h1>
        <p class="mt-1 text-[var(--muted)]">Plant assets available for hire.</p>
      </div>
      <RouterLink
        to="/equipment/new"
        class="rounded-md bg-[var(--accent)] px-4 py-2 text-sm font-semibold text-white hover:opacity-90"
      >
        Add equipment
      </RouterLink>
    </div>

    <input
      v-model="search"
      type="search"
      placeholder="Search asset tag, name, category…"
      class="mb-6 w-full max-w-md rounded-md border border-[var(--line)] bg-white px-3 py-2 text-sm"
    />

    <p v-if="loading" class="text-[var(--muted)]">Loading…</p>
    <p v-else-if="error" class="text-[var(--danger)]">{{ error }}</p>

    <table v-else class="min-w-full text-left text-sm">
      <thead class="border-b border-[var(--line)] text-[var(--muted)]">
        <tr>
          <th class="py-2 pr-4 font-medium">Asset</th>
          <th class="py-2 pr-4 font-medium">Name</th>
          <th class="py-2 pr-4 font-medium">Category</th>
          <th class="py-2 pr-4 font-medium">Daily rate</th>
          <th class="py-2 font-medium">Status</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="item in items" :key="item.id" class="border-b border-[var(--line)]/70">
          <td class="py-3 pr-4">
            <RouterLink :to="`/equipment/${item.id}/edit`" class="font-medium text-[var(--accent)]">
              {{ item.asset_tag }}
            </RouterLink>
          </td>
          <td class="py-3 pr-4">{{ item.name }}</td>
          <td class="py-3 pr-4 capitalize">{{ item.category }}</td>
          <td class="py-3 pr-4">{{ formatMoney(item.daily_rate) }}</td>
          <td class="py-3"><StatusBadge :status="item.status" /></td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
