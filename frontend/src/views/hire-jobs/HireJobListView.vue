<script setup lang="ts">
import { onMounted, ref, watch } from 'vue'
import { RouterLink } from 'vue-router'

import { listHireJobs } from '@/api/resources'
import StatusBadge from '@/components/StatusBadge.vue'
import { formatDate, formatMoney, validationMessage } from '@/lib/format'
import type { HireJob } from '@/types/api'

const items = ref<HireJob[]>([])
const search = ref('')
const status = ref('')
const loading = ref(true)
const error = ref<string | null>(null)

async function load() {
  loading.value = true
  error.value = null
  try {
    items.value = (await listHireJobs({ search: search.value, status: status.value })).data
  } catch (err) {
    error.value = validationMessage(err)
  } finally {
    loading.value = false
  }
}

onMounted(load)
watch([search, status], () => {
  void load()
})
</script>

<template>
  <div>
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-3xl font-semibold tracking-tight">Hire jobs</h1>
        <p class="mt-1 text-[var(--muted)]">Customer engagements, plant allocation, and status flow.</p>
      </div>
      <RouterLink
        to="/hire-jobs/new"
        class="rounded-md bg-[var(--accent)] px-4 py-2 text-sm font-semibold text-white hover:opacity-90"
      >
        New hire job
      </RouterLink>
    </div>

    <div class="mb-6 flex flex-wrap gap-3">
      <input
        v-model="search"
        type="search"
        placeholder="Search reference or site…"
        class="w-full max-w-md rounded-md border border-[var(--line)] bg-white px-3 py-2 text-sm"
      />
      <select v-model="status" class="rounded-md border border-[var(--line)] bg-white px-3 py-2 text-sm">
        <option value="">All statuses</option>
        <option value="draft">draft</option>
        <option value="quoted">quoted</option>
        <option value="confirmed">confirmed</option>
        <option value="in_progress">in_progress</option>
        <option value="completed">completed</option>
        <option value="cancelled">cancelled</option>
      </select>
    </div>

    <p v-if="loading" class="text-[var(--muted)]">Loading…</p>
    <p v-else-if="error" class="text-[var(--danger)]">{{ error }}</p>

    <table v-else class="min-w-full text-left text-sm">
      <thead class="border-b border-[var(--line)] text-[var(--muted)]">
        <tr>
          <th class="py-2 pr-4 font-medium">Reference</th>
          <th class="py-2 pr-4 font-medium">Customer</th>
          <th class="py-2 pr-4 font-medium">Site</th>
          <th class="py-2 pr-4 font-medium">Window</th>
          <th class="py-2 pr-4 font-medium">Quoted</th>
          <th class="py-2 font-medium">Status</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="job in items" :key="job.id" class="border-b border-[var(--line)]/70">
          <td class="py-3 pr-4">
            <RouterLink :to="`/hire-jobs/${job.id}`" class="font-medium text-[var(--accent)]">
              {{ job.reference }}
            </RouterLink>
          </td>
          <td class="py-3 pr-4">{{ job.customer?.name ?? '—' }}</td>
          <td class="py-3 pr-4">{{ job.site_name }}</td>
          <td class="py-3 pr-4">
            {{ formatDate(job.planned_start_date) }} – {{ formatDate(job.planned_end_date) }}
          </td>
          <td class="py-3 pr-4">{{ formatMoney(job.quoted_amount) }}</td>
          <td class="py-3"><StatusBadge :status="job.status" /></td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
