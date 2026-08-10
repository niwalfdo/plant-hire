<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { createCustomer, getCustomer, updateCustomer } from '@/api/resources'
import { validationMessage } from '@/lib/format'

const route = useRoute()
const router = useRouter()
const isEdit = Boolean(route.params.id)
const saving = ref(false)
const error = ref<string | null>(null)

const form = reactive({
  code: '',
  name: '',
  trading_name: '',
  email: '',
  phone: '',
  billing_city: '',
  billing_state: 'NSW',
  billing_country: 'AU',
  status: 'active',
  notes: '',
})

onMounted(async () => {
  if (!isEdit) {
    return
  }

  const customer = await getCustomer(Number(route.params.id))
  Object.assign(form, {
    code: customer.code,
    name: customer.name,
    trading_name: customer.trading_name ?? '',
    email: customer.email ?? '',
    phone: customer.phone ?? '',
    billing_city: customer.billing_city ?? '',
    billing_state: customer.billing_state ?? 'NSW',
    billing_country: customer.billing_country ?? 'AU',
    status: customer.status,
    notes: customer.notes ?? '',
  })
})

async function onSubmit() {
  saving.value = true
  error.value = null
  try {
    if (isEdit) {
      await updateCustomer(Number(route.params.id), form)
      await router.push(`/customers/${route.params.id}`)
    } else {
      const created = await createCustomer(form)
      await router.push(`/customers/${created.id}`)
    }
  } catch (err) {
    error.value = validationMessage(err)
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <div class="max-w-2xl">
    <h1 class="text-3xl font-semibold tracking-tight">
      {{ isEdit ? 'Edit customer' : 'New customer' }}
    </h1>

    <form class="mt-8 grid gap-4" @submit.prevent="onSubmit">
      <label class="grid gap-1 text-sm">
        <span class="font-medium">Code</span>
        <input v-model="form.code" required class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
      </label>
      <label class="grid gap-1 text-sm">
        <span class="font-medium">Name</span>
        <input v-model="form.name" required class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
      </label>
      <label class="grid gap-1 text-sm">
        <span class="font-medium">Trading name</span>
        <input v-model="form.trading_name" class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
      </label>
      <div class="grid gap-4 sm:grid-cols-2">
        <label class="grid gap-1 text-sm">
          <span class="font-medium">Email</span>
          <input v-model="form.email" type="email" class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
        </label>
        <label class="grid gap-1 text-sm">
          <span class="font-medium">Phone</span>
          <input v-model="form.phone" class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
        </label>
      </div>
      <div class="grid gap-4 sm:grid-cols-3">
        <label class="grid gap-1 text-sm">
          <span class="font-medium">City</span>
          <input v-model="form.billing_city" class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
        </label>
        <label class="grid gap-1 text-sm">
          <span class="font-medium">State</span>
          <input v-model="form.billing_state" class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
        </label>
        <label class="grid gap-1 text-sm">
          <span class="font-medium">Status</span>
          <select v-model="form.status" class="rounded-md border border-[var(--line)] bg-white px-3 py-2">
            <option value="active">active</option>
            <option value="inactive">inactive</option>
            <option value="archived">archived</option>
          </select>
        </label>
      </div>
      <label class="grid gap-1 text-sm">
        <span class="font-medium">Notes</span>
        <textarea v-model="form.notes" rows="3" class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
      </label>

      <p v-if="error" class="text-sm text-[var(--danger)]">{{ error }}</p>

      <div class="flex gap-3">
        <button
          type="submit"
          class="rounded-md bg-[var(--accent)] px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
          :disabled="saving"
        >
          {{ saving ? 'Saving…' : 'Save' }}
        </button>
        <button type="button" class="rounded-md border border-[var(--line)] px-4 py-2 text-sm" @click="router.back()">
          Cancel
        </button>
      </div>
    </form>
  </div>
</template>
