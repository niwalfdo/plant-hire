<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'

import { deleteCustomer, getCustomer } from '@/api/resources'
import StatusBadge from '@/components/StatusBadge.vue'
import { validationMessage } from '@/lib/format'
import type { Customer } from '@/types/api'

const route = useRoute()
const router = useRouter()
const customer = ref<Customer | null>(null)
const error = ref<string | null>(null)

onMounted(async () => {
  try {
    customer.value = await getCustomer(Number(route.params.id))
  } catch (err) {
    error.value = validationMessage(err)
  }
})

async function onDelete() {
  if (!customer.value || !confirm('Soft-delete this customer?')) {
    return
  }
  await deleteCustomer(customer.value.id)
  await router.push('/customers')
}
</script>

<template>
  <div v-if="customer">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
      <div>
        <p class="text-sm tracking-[0.16em] text-[var(--muted)] uppercase">{{ customer.code }}</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight">{{ customer.name }}</h1>
        <div class="mt-3"><StatusBadge :status="customer.status" /></div>
      </div>
      <div class="flex gap-2">
        <RouterLink
          :to="`/customers/${customer.id}/edit`"
          class="rounded-md bg-[var(--accent)] px-4 py-2 text-sm font-semibold text-white"
        >
          Edit
        </RouterLink>
        <button type="button" class="rounded-md border border-[var(--line)] px-4 py-2 text-sm" @click="onDelete">
          Delete
        </button>
      </div>
    </div>

    <dl class="grid gap-4 sm:grid-cols-2 text-sm">
      <div>
        <dt class="text-[var(--muted)]">Trading name</dt>
        <dd class="mt-1 font-medium">{{ customer.trading_name || '—' }}</dd>
      </div>
      <div>
        <dt class="text-[var(--muted)]">Email</dt>
        <dd class="mt-1 font-medium">{{ customer.email || '—' }}</dd>
      </div>
      <div>
        <dt class="text-[var(--muted)]">Phone</dt>
        <dd class="mt-1 font-medium">{{ customer.phone || '—' }}</dd>
      </div>
      <div>
        <dt class="text-[var(--muted)]">Location</dt>
        <dd class="mt-1 font-medium">
          {{ [customer.billing_city, customer.billing_state, customer.billing_country].filter(Boolean).join(', ') || '—' }}
        </dd>
      </div>
      <div class="sm:col-span-2">
        <dt class="text-[var(--muted)]">Notes</dt>
        <dd class="mt-1">{{ customer.notes || '—' }}</dd>
      </div>
    </dl>
  </div>
  <p v-else-if="error" class="text-[var(--danger)]">{{ error }}</p>
  <p v-else class="text-[var(--muted)]">Loading…</p>
</template>
