<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'

import { fetchDashboard } from '@/api/resources'
import StatusBadge from '@/components/StatusBadge.vue'
import { formatDate, formatMoney, validationMessage } from '@/lib/format'
import type { DashboardData } from '@/types/api'
import { useHealthStore } from '@/stores/health'
import { storeToRefs } from 'pinia'

const dashboard = ref<DashboardData | null>(null)
const error = ref<string | null>(null)
const loading = ref(true)

const healthStore = useHealthStore()
const { health, isHealthy } = storeToRefs(healthStore)

onMounted(async () => {
  try {
    dashboard.value = await fetchDashboard()
    await healthStore.fetchHealth()
  } catch (err) {
    error.value = validationMessage(err)
  } finally {
    loading.value = false
  }
})
</script>

<template>
  <div>
    <div class="mb-8 flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-3xl font-semibold tracking-tight">Operations dashboard</h1>
        <p class="mt-1 text-[var(--muted)]">Fleet, customers, and active hire work at a glance.</p>
      </div>
      <RouterLink
        to="/hire-jobs/new"
        class="rounded-md bg-[var(--accent)] px-4 py-2 text-sm font-semibold text-white hover:opacity-90"
      >
        New hire job
      </RouterLink>
    </div>

    <p v-if="loading" class="text-[var(--muted)]">Loading dashboard…</p>
    <p v-else-if="error" class="rounded-md border border-red-200 bg-red-50 px-4 py-3 text-[var(--danger)]">
      {{ error }}
    </p>

    <template v-else-if="dashboard">
      <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="border-b border-[var(--line)] pb-4">
          <p class="text-sm text-[var(--muted)]">Active hire jobs</p>
          <p class="mt-1 text-3xl font-semibold">{{ dashboard.counts.hire_jobs_active }}</p>
        </div>
        <div class="border-b border-[var(--line)] pb-4">
          <p class="text-sm text-[var(--muted)]">Equipment on hire</p>
          <p class="mt-1 text-3xl font-semibold">{{ dashboard.counts.equipment_on_hire }}</p>
        </div>
        <div class="border-b border-[var(--line)] pb-4">
          <p class="text-sm text-[var(--muted)]">Available plant</p>
          <p class="mt-1 text-3xl font-semibold">{{ dashboard.counts.equipment_available }}</p>
        </div>
        <div class="border-b border-[var(--line)] pb-4">
          <p class="text-sm text-[var(--muted)]">Customers</p>
          <p class="mt-1 text-3xl font-semibold">{{ dashboard.counts.customers }}</p>
        </div>
      </section>

      <section class="mt-10">
        <div class="mb-4 flex items-center justify-between">
          <h2 class="text-xl font-medium">Recent hire jobs</h2>
          <RouterLink to="/hire-jobs" class="text-sm font-medium text-[var(--accent)]">View all</RouterLink>
        </div>

        <div class="overflow-x-auto">
          <table class="min-w-full text-left text-sm">
            <thead class="border-b border-[var(--line)] text-[var(--muted)]">
              <tr>
                <th class="py-2 pr-4 font-medium">Reference</th>
                <th class="py-2 pr-4 font-medium">Customer</th>
                <th class="py-2 pr-4 font-medium">Site</th>
                <th class="py-2 pr-4 font-medium">Dates</th>
                <th class="py-2 pr-4 font-medium">Quoted</th>
                <th class="py-2 font-medium">Status</th>
              </tr>
            </thead>
            <tbody>
              <tr
                v-for="job in dashboard.recent_hire_jobs"
                :key="job.id"
                class="border-b border-[var(--line)]/70"
              >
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
      </section>

      <section class="mt-10 border-t border-[var(--line)] pt-6 text-sm text-[var(--muted)]">
        API health:
        <span :class="isHealthy ? 'text-[var(--ok)]' : 'text-amber-800'">
          {{ health?.status ?? 'unknown' }}
        </span>
        · fleet {{ dashboard.counts.equipment }} · operators {{ dashboard.counts.operators }}
      </section>
    </template>
  </div>
</template>
