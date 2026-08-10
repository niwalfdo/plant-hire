<script setup lang="ts">
import { onMounted } from 'vue'
import { storeToRefs } from 'pinia'

import { useHealthStore } from '@/stores/health'

const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || '(same-origin)'
const healthStore = useHealthStore()
const { state, health, errorMessage, isHealthy } = storeToRefs(healthStore)

onMounted(() => {
  void healthStore.fetchHealth()
})
</script>

<template>
  <main class="mx-auto flex min-h-screen max-w-3xl flex-col justify-center px-6 py-16">
    <p class="mb-3 text-sm font-semibold tracking-[0.18em] text-[var(--accent)] uppercase">
      Demo portfolio project
    </p>

    <h1 class="text-4xl font-semibold tracking-tight text-[var(--ink)] sm:text-5xl">
      Plant Hire Management System
    </h1>

    <p class="mt-4 max-w-2xl text-lg leading-relaxed text-[var(--muted)]">
      Laravel API and Vue SPA infrastructure demo with Docker-based local development.
    </p>

    <section class="mt-10 border-t border-[var(--line)] pt-8" aria-live="polite">
      <div class="flex items-center justify-between gap-4">
        <h2 class="text-xl font-medium text-[var(--ink)]">Backend health</h2>
        <button
          type="button"
          class="rounded-md bg-[var(--accent)] px-4 py-2 text-sm font-medium text-white transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-60"
          :disabled="state === 'loading'"
          @click="healthStore.fetchHealth()"
        >
          {{ state === 'loading' ? 'Checking…' : 'Refresh' }}
        </button>
      </div>

      <div v-if="state === 'loading'" class="mt-5 text-[var(--muted)]">Contacting API…</div>

      <div
        v-else-if="state === 'error'"
        class="mt-5 rounded-md border border-red-200 bg-red-50 px-4 py-3 text-[var(--danger)]"
      >
        <p class="font-medium">API unavailable</p>
        <p class="mt-1 text-sm">{{ errorMessage }}</p>
        <p class="mt-2 text-sm text-[var(--muted)]">
          Expected endpoint:
          <code class="rounded bg-white/80 px-1 py-0.5">{{ apiBaseUrl }}/api/health</code>
        </p>
      </div>

      <div
        v-else-if="health"
        class="mt-5 rounded-md border px-4 py-4"
        :class="
          isHealthy ? 'border-emerald-200 bg-[var(--accent-soft)]' : 'border-amber-200 bg-amber-50'
        "
      >
        <dl class="grid gap-3 sm:grid-cols-2">
          <div>
            <dt class="text-sm text-[var(--muted)]">Status</dt>
            <dd
              class="mt-1 font-semibold"
              :class="isHealthy ? 'text-[var(--ok)]' : 'text-amber-800'"
            >
              {{ health.status }}
            </dd>
          </div>
          <div>
            <dt class="text-sm text-[var(--muted)]">Service</dt>
            <dd class="mt-1 font-medium">{{ health.service }}</dd>
          </div>
          <div>
            <dt class="text-sm text-[var(--muted)]">Database</dt>
            <dd class="mt-1 font-medium">{{ health.checks?.database ?? 'unknown' }}</dd>
          </div>
          <div>
            <dt class="text-sm text-[var(--muted)]">API base URL</dt>
            <dd class="mt-1 break-all font-mono text-sm">{{ apiBaseUrl }}</dd>
          </div>
        </dl>
      </div>
    </section>
  </main>
</template>
