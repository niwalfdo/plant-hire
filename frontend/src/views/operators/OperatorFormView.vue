<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { createOperator, getOperator, updateOperator } from '@/api/resources'
import { validationMessage } from '@/lib/format'

const route = useRoute()
const router = useRouter()
const isEdit = Boolean(route.params.id)
const saving = ref(false)
const error = ref<string | null>(null)

const form = reactive({
  employee_code: '',
  first_name: '',
  last_name: '',
  email: '',
  phone: '',
  licence_number: '',
  status: 'active',
  hired_on: '',
  notes: '',
})

onMounted(async () => {
  if (!isEdit) {
    return
  }
  const operator = await getOperator(Number(route.params.id))
  Object.assign(form, {
    employee_code: operator.employee_code,
    first_name: operator.first_name,
    last_name: operator.last_name,
    email: operator.email ?? '',
    phone: operator.phone ?? '',
    licence_number: operator.licence_number ?? '',
    status: operator.status,
    hired_on: operator.hired_on ?? '',
    notes: operator.notes ?? '',
  })
})

async function onSubmit() {
  saving.value = true
  error.value = null
  const payload = {
    ...form,
    hired_on: form.hired_on || null,
  }
  try {
    if (isEdit) {
      await updateOperator(Number(route.params.id), payload)
    } else {
      await createOperator(payload)
    }
    await router.push('/operators')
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
      {{ isEdit ? 'Edit operator' : 'New operator' }}
    </h1>

    <form class="mt-8 grid gap-4" @submit.prevent="onSubmit">
      <label class="grid gap-1 text-sm">
        <span class="font-medium">Employee code</span>
        <input v-model="form.employee_code" required class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
      </label>
      <div class="grid gap-4 sm:grid-cols-2">
        <label class="grid gap-1 text-sm">
          <span class="font-medium">First name</span>
          <input v-model="form.first_name" required class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
        </label>
        <label class="grid gap-1 text-sm">
          <span class="font-medium">Last name</span>
          <input v-model="form.last_name" required class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
        </label>
      </div>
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
          <span class="font-medium">Licence</span>
          <input v-model="form.licence_number" class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
        </label>
        <label class="grid gap-1 text-sm">
          <span class="font-medium">Hired on</span>
          <input v-model="form.hired_on" type="date" class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
        </label>
        <label class="grid gap-1 text-sm">
          <span class="font-medium">Status</span>
          <select v-model="form.status" class="rounded-md border border-[var(--line)] bg-white px-3 py-2">
            <option value="active">active</option>
            <option value="inactive">inactive</option>
            <option value="on_leave">on_leave</option>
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
