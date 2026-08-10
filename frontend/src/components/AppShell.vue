<script setup lang="ts">
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import { storeToRefs } from 'pinia'

import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const { user } = storeToRefs(auth)
const route = useRoute()
const router = useRouter()

const links = [
  { to: '/dashboard', label: 'Dashboard' },
  { to: '/hire-jobs', label: 'Hire jobs' },
  { to: '/customers', label: 'Customers' },
  { to: '/equipment', label: 'Equipment' },
  { to: '/operators', label: 'Operators' },
]

async function onLogout() {
  await auth.logout()
  await router.push({ name: 'login' })
}
</script>

<template>
  <div class="min-h-screen">
    <header class="border-b border-[var(--line)] bg-white/70 backdrop-blur">
      <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-4 px-6 py-4">
        <div>
          <RouterLink to="/dashboard" class="text-lg font-semibold tracking-tight text-[var(--ink)]">
            Plant Hire
          </RouterLink>
          <p class="text-xs tracking-[0.16em] text-[var(--muted)] uppercase">Operations desk</p>
        </div>

        <nav class="flex flex-wrap gap-1">
          <RouterLink
            v-for="link in links"
            :key="link.to"
            :to="link.to"
            class="rounded-md px-3 py-2 text-sm font-medium transition"
            :class="
              route.path.startsWith(link.to)
                ? 'bg-[var(--accent)] text-white'
                : 'text-[var(--muted)] hover:bg-[var(--accent-soft)] hover:text-[var(--ink)]'
            "
          >
            {{ link.label }}
          </RouterLink>
        </nav>

        <div class="flex items-center gap-3 text-sm">
          <span class="text-[var(--muted)]">{{ user?.name }}</span>
          <button
            type="button"
            class="rounded-md border border-[var(--line)] px-3 py-1.5 font-medium text-[var(--ink)] hover:bg-white"
            @click="onLogout"
          >
            Log out
          </button>
        </div>
      </div>
    </header>

    <main class="mx-auto max-w-6xl px-6 py-8">
      <RouterView />
    </main>
  </div>
</template>
