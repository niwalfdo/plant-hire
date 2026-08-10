<script setup lang="ts">
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { storeToRefs } from 'pinia'

import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const { loading, errorMessage } = storeToRefs(auth)
const router = useRouter()

const email = ref('demo@plant-hire.local')
const password = ref('password')

async function onSubmit() {
  try {
    await auth.login(email.value, password.value)
    await router.push({ name: 'dashboard' })
  } catch {
    // errorMessage is set in the store
  }
}
</script>

<template>
  <main class="mx-auto flex min-h-screen max-w-md flex-col justify-center px-6 py-16">
    <p class="mb-3 text-sm font-semibold tracking-[0.18em] text-[var(--accent)] uppercase">
      Plant Hire
    </p>
    <h1 class="text-3xl font-semibold tracking-tight text-[var(--ink)]">Sign in</h1>
    <p class="mt-2 text-[var(--muted)]">
      Demo dispatcher account is pre-filled. Seed the database if login fails.
    </p>

    <form class="mt-8 space-y-4" @submit.prevent="onSubmit">
      <label class="block">
        <span class="mb-1 block text-sm font-medium">Email</span>
        <input
          v-model="email"
          type="email"
          required
          class="w-full rounded-md border border-[var(--line)] bg-white px-3 py-2 outline-none focus:border-[var(--accent)]"
        />
      </label>

      <label class="block">
        <span class="mb-1 block text-sm font-medium">Password</span>
        <input
          v-model="password"
          type="password"
          required
          class="w-full rounded-md border border-[var(--line)] bg-white px-3 py-2 outline-none focus:border-[var(--accent)]"
        />
      </label>

      <p v-if="errorMessage" class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-[var(--danger)]">
        {{ errorMessage }}
      </p>

      <button
        type="submit"
        class="w-full rounded-md bg-[var(--accent)] px-4 py-2.5 text-sm font-semibold text-white hover:opacity-90 disabled:opacity-60"
        :disabled="loading"
      >
        {{ loading ? 'Signing in…' : 'Sign in' }}
      </button>
    </form>
  </main>
</template>
