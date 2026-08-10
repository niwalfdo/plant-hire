<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'

import { createEquipment, getEquipment, updateEquipment } from '@/api/resources'
import { validationMessage } from '@/lib/format'

const route = useRoute()
const router = useRouter()
const isEdit = Boolean(route.params.id)
const saving = ref(false)
const error = ref<string | null>(null)

const form = reactive({
  asset_tag: '',
  name: '',
  category: 'excavator',
  make: '',
  model: '',
  year: '' as string | number,
  status: 'available',
  daily_rate: 500 as string | number,
  notes: '',
})

onMounted(async () => {
  if (!isEdit) {
    return
  }
  const item = await getEquipment(Number(route.params.id))
  Object.assign(form, {
    asset_tag: item.asset_tag,
    name: item.name,
    category: item.category,
    make: item.make ?? '',
    model: item.model ?? '',
    year: item.year ?? '',
    status: item.status,
    daily_rate: item.daily_rate,
    notes: item.notes ?? '',
  })
})

async function onSubmit() {
  saving.value = true
  error.value = null
  const payload = {
    ...form,
    year: form.year === '' ? null : Number(form.year),
    daily_rate: Number(form.daily_rate),
  }
  try {
    if (isEdit) {
      await updateEquipment(Number(route.params.id), payload)
    } else {
      await createEquipment(payload)
    }
    await router.push('/equipment')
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
      {{ isEdit ? 'Edit equipment' : 'New equipment' }}
    </h1>

    <form class="mt-8 grid gap-4" @submit.prevent="onSubmit">
      <label class="grid gap-1 text-sm">
        <span class="font-medium">Asset tag</span>
        <input v-model="form.asset_tag" required class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
      </label>
      <label class="grid gap-1 text-sm">
        <span class="font-medium">Name</span>
        <input v-model="form.name" required class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
      </label>
      <div class="grid gap-4 sm:grid-cols-2">
        <label class="grid gap-1 text-sm">
          <span class="font-medium">Category</span>
          <input v-model="form.category" required class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
        </label>
        <label class="grid gap-1 text-sm">
          <span class="font-medium">Daily rate</span>
          <input
            v-model="form.daily_rate"
            type="number"
            min="0"
            step="1"
            required
            class="rounded-md border border-[var(--line)] bg-white px-3 py-2"
          />
        </label>
      </div>
      <div class="grid gap-4 sm:grid-cols-3">
        <label class="grid gap-1 text-sm">
          <span class="font-medium">Make</span>
          <input v-model="form.make" class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
        </label>
        <label class="grid gap-1 text-sm">
          <span class="font-medium">Model</span>
          <input v-model="form.model" class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
        </label>
        <label class="grid gap-1 text-sm">
          <span class="font-medium">Year</span>
          <input v-model="form.year" type="number" class="rounded-md border border-[var(--line)] bg-white px-3 py-2" />
        </label>
      </div>
      <label class="grid gap-1 text-sm">
        <span class="font-medium">Status</span>
        <select v-model="form.status" class="rounded-md border border-[var(--line)] bg-white px-3 py-2">
          <option value="available">available</option>
          <option value="on_hire">on_hire</option>
          <option value="maintenance">maintenance</option>
          <option value="retired">retired</option>
        </select>
      </label>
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
