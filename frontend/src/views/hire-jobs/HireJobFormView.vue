<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { createHireJob, getHireJob, listCustomers, updateHireJob } from '@/api/resources'
import { validationMessage } from '@/lib/format'
import type { Customer } from '@/types/api'

const route = useRoute()
const router = useRouter()
const isEdit = Boolean(route.params.id && route.name === 'hire-job-edit')
const saving = ref(false)
const error = ref<string | null>(null)
const customers = ref<Customer[]>([])

const form = reactive({
  reference: '',
  customer_id: '' as string | number,
  site_name: '',
  site_city: '',
  site_state: 'NSW',
  site_country: 'AU',
  planned_start_date: '',
  planned_end_date: '',
  quoted_amount: '' as string | number,
  notes: '',
})

onMounted(async () => {
  customers.value = (await listCustomers({ per_page: 50 })).data

  if (!isEdit) {
    form.reference = `HJ-${Date.now().toString().slice(-6)}`
    const start = new Date()
    const end = new Date()
    end.setDate(end.getDate() + 7)
    form.planned_start_date = start.toISOString().slice(0, 10)
    form.planned_end_date = end.toISOString().slice(0, 10)
    if (customers.value[0]) {
      form.customer_id = customers.value[0].id
    }
    return
  }

  const job = await getHireJob(Number(route.params.id))
  Object.assign(form, {
    reference: job.reference,
    customer_id: job.customer_id,
    site_name: job.site_name,
    site_city: job.site_city ?? '',
    site_state: job.site_state ?? 'NSW',
    site_country: job.site_country ?? 'AU',
    planned_start_date: job.planned_start_date,
    planned_end_date: job.planned_end_date,
    quoted_amount: job.quoted_amount ?? '',
    notes: job.notes ?? '',
  })
})

async function onSubmit() {
  saving.value = true
  error.value = null
  const payload = {
    ...form,
    customer_id: Number(form.customer_id),
    quoted_amount: form.quoted_amount === '' ? null : Number(form.quoted_amount),
  }
  try {
    if (isEdit) {
      const updated = await updateHireJob(Number(route.params.id), payload)
      await router.push(`/hire-jobs/${updated.id}`)
    } else {
      const created = await createHireJob(payload)
      await router.push(`/hire-jobs/${created.id}`)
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
      {{ isEdit ? 'Edit hire job' : 'New hire job' }}
    </h1>

    <form class="mt-8 grid gap-4" @submit.prevent="onSubmit">
      <label class="grid gap-1 text-sm">
        <span class="font-medium">Reference</span>
        <input v-model="form.reference" required class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
      </label>
      <label class="grid gap-1 text-sm">
        <span class="font-medium">Customer</span>
        <select v-model="form.customer_id" required class="rounded-md border border-[var(--line)] bg-white px-3 py-2">
          <option disabled value="">Select customer</option>
          <option v-for="customer in customers" :key="customer.id" :value="customer.id">
            {{ customer.code }} — {{ customer.name }}
          </option>
        </select>
      </label>
      <label class="grid gap-1 text-sm">
        <span class="font-medium">Site name</span>
        <input v-model="form.site_name" required class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
      </label>
      <div class="grid gap-4 sm:grid-cols-3">
        <label class="grid gap-1 text-sm">
          <span class="font-medium">City</span>
          <input v-model="form.site_city" class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
        </label>
        <label class="grid gap-1 text-sm">
          <span class="font-medium">State</span>
          <input v-model="form.site_state" class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
        </label>
        <label class="grid gap-1 text-sm">
          <span class="font-medium">Quoted amount</span>
          <input
            v-model="form.quoted_amount"
            type="number"
            min="0"
            class="rounded-md border border-[var(--line)] bg-white px-3 py-2"
          />
        </label>
      </div>
      <div class="grid gap-4 sm:grid-cols-2">
        <label class="grid gap-1 text-sm">
          <span class="font-medium">Planned start</span>
          <input
            v-model="form.planned_start_date"
            type="date"
            required
            class="rounded-md border border-[var(--line)] bg-white px-3 py-2"
          />
        </label>
        <label class="grid gap-1 text-sm">
          <span class="font-medium">Planned end</span>
          <input
            v-model="form.planned_end_date"
            type="date"
            required
            class="rounded-md border border-[var(--line)] bg-white px-3 py-2"
          />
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
