<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'

import { listCustomers } from '@/api/resources'
import StatusBadge from '@/components/StatusBadge.vue'
import { validationMessage } from '@/lib/format'
import type { Customer } from '@/types/api'

const items = ref<Customer[]>([])
const search = ref('')
const loading = ref(true)
const error = ref<string | null>(null)

async function load() {
  loading.value = true
  error.value = null
  try {
    const result = await listCustomers({ search: search.value })
    items.value = result.data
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
        <h1 class="text-3xl font-semibold tracking-tight">Customers</h1>
        <p class="mt-1 text-[var(--muted)]">Hiring companies and account contacts.</p>
      </div>
      <RouterLink
        to="/customers/new"
        class="rounded-md bg-[var(--accent)] px-4 py-2 text-sm font-semibold text-white hover:opacity-90"
      >
        Add customer
      </RouterLink>
    </div>

    <input
      v-model="search"
      type="search"
      placeholder="Search name or code…"
      class="mb-6 w-full max-w-md rounded-md border border-[var(--line)] bg-white px-3 py-2 text-sm"
    />

    <p v-if="loading" class="text-[var(--muted)]">Loading…</p>
    <p v-else-if="error" class="text-[var(--danger)]">{{ error }}</p>

    <table v-else class="min-w-full text-left text-sm">
      <thead class="border-b border-[var(--line)] text-[var(--muted)]">
        <tr>
          <th class="py-2 pr-4 font-medium">Code</th>
          <th class="py-2 pr-4 font-medium">Name</th>
          <th class="py-2 pr-4 font-medium">Email</th>
          <th class="py-2 pr-4 font-medium">Jobs</th>
          <th class="py-2 font-medium">Status</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="customer in items" :key="customer.id" class="border-b border-[var(--line)]/70">
          <td class="py-3 pr-4">
            <RouterLink :to="`/customers/${customer.id}`" class="font-medium text-[var(--accent)]">
              {{ customer.code }}
            </RouterLink>
          </td>
          <td class="py-3 pr-4">{{ customer.name }}</td>
          <td class="py-3 pr-4">{{ customer.email ?? '—' }}</td>
          <td class="py-3 pr-4">{{ customer.hire_jobs_count ?? 0 }}</td>
          <td class="py-3"><StatusBadge :status="customer.status" /></td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
