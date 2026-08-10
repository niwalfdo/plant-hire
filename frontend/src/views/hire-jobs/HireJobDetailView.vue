<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'

import {
  createAssignment,
  deleteAssignment,
  getHireJob,
  listEquipment,
  listOperators,
  transitionHireJob,
} from '@/api/resources'
import StatusBadge from '@/components/StatusBadge.vue'
import { formatDate, formatMoney, formatStatus, validationMessage } from '@/lib/format'
import type { Equipment, HireJob, Operator } from '@/types/api'

const route = useRoute()
const job = ref<HireJob | null>(null)
const equipmentOptions = ref<Equipment[]>([])
const operatorOptions = ref<Operator[]>([])
const error = ref<string | null>(null)
const actionError = ref<string | null>(null)
const busy = ref(false)

const assignmentForm = reactive({
  equipment_id: '' as string | number,
  operator_id: '' as string | number,
  assigned_from: '',
  assigned_to: '',
  daily_rate: '' as string | number,
  status: 'scheduled',
})

async function load() {
  job.value = await getHireJob(Number(route.params.id))
  equipmentOptions.value = (await listEquipment({ per_page: 50 })).data
  operatorOptions.value = (await listOperators({ per_page: 50 })).data

  if (!assignmentForm.assigned_from && job.value) {
    assignmentForm.assigned_from = `${job.value.planned_start_date}T08:00`
    assignmentForm.assigned_to = `${job.value.planned_end_date}T17:00`
  }

  const available = equipmentOptions.value.find((item) => item.status === 'available')
  if (available && !assignmentForm.equipment_id) {
    assignmentForm.equipment_id = available.id
    assignmentForm.daily_rate = available.daily_rate
  }
}

onMounted(async () => {
  try {
    await load()
  } catch (err) {
    error.value = validationMessage(err)
  }
})

async function onTransition(status: string) {
  if (!job.value) {
    return
  }
  busy.value = true
  actionError.value = null
  try {
    job.value = await transitionHireJob(job.value.id, status)
  } catch (err) {
    actionError.value = validationMessage(err)
  } finally {
    busy.value = false
  }
}

async function onAssign() {
  if (!job.value) {
    return
  }
  busy.value = true
  actionError.value = null
  try {
    await createAssignment(job.value.id, {
      equipment_id: Number(assignmentForm.equipment_id),
      operator_id: assignmentForm.operator_id === '' ? null : Number(assignmentForm.operator_id),
      assigned_from: new Date(assignmentForm.assigned_from).toISOString(),
      assigned_to: assignmentForm.assigned_to
        ? new Date(assignmentForm.assigned_to).toISOString()
        : null,
      daily_rate: Number(assignmentForm.daily_rate),
      status: assignmentForm.status,
    })
    await load()
  } catch (err) {
    actionError.value = validationMessage(err)
  } finally {
    busy.value = false
  }
}

async function onRemoveAssignment(assignmentId: number) {
  if (!job.value || !confirm('Remove this assignment?')) {
    return
  }
  await deleteAssignment(job.value.id, assignmentId)
  await load()
}
</script>

<template>
  <div v-if="job">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
      <div>
        <p class="text-sm tracking-[0.16em] text-[var(--muted)] uppercase">{{ job.reference }}</p>
        <h1 class="mt-1 text-3xl font-semibold tracking-tight">{{ job.site_name }}</h1>
        <p class="mt-2 text-[var(--muted)]">{{ job.customer?.name }}</p>
        <div class="mt-3"><StatusBadge :status="job.status" /></div>
      </div>
      <RouterLink
        :to="`/hire-jobs/${job.id}/edit`"
        class="rounded-md border border-[var(--line)] px-4 py-2 text-sm font-medium"
      >
        Edit details
      </RouterLink>
    </div>

    <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 text-sm">
      <div>
        <p class="text-[var(--muted)]">Planned window</p>
        <p class="mt-1 font-medium">
          {{ formatDate(job.planned_start_date) }} – {{ formatDate(job.planned_end_date) }}
        </p>
      </div>
      <div>
        <p class="text-[var(--muted)]">Quoted</p>
        <p class="mt-1 font-medium">{{ formatMoney(job.quoted_amount) }}</p>
      </div>
      <div>
        <p class="text-[var(--muted)]">Actual start</p>
        <p class="mt-1 font-medium">{{ formatDate(job.actual_start_at) }}</p>
      </div>
      <div>
        <p class="text-[var(--muted)]">Actual end</p>
        <p class="mt-1 font-medium">{{ formatDate(job.actual_end_at) }}</p>
      </div>
    </section>

    <section class="mt-10">
      <h2 class="text-xl font-medium">Advance status</h2>
      <p class="mt-1 text-sm text-[var(--muted)]">Allowed transitions from the current state.</p>
      <div class="mt-4 flex flex-wrap gap-2">
        <button
          v-for="next in job.allowed_transitions"
          :key="next"
          type="button"
          class="rounded-md bg-[var(--accent)] px-3 py-2 text-sm font-semibold text-white disabled:opacity-60"
          :disabled="busy"
          @click="onTransition(next)"
        >
          Mark {{ formatStatus(next) }}
        </button>
        <p v-if="!job.allowed_transitions.length" class="text-sm text-[var(--muted)]">
          No further transitions from this status.
        </p>
      </div>
    </section>

    <section class="mt-10">
      <h2 class="text-xl font-medium">Equipment assignments</h2>
      <table class="mt-4 min-w-full text-left text-sm">
        <thead class="border-b border-[var(--line)] text-[var(--muted)]">
          <tr>
            <th class="py-2 pr-4 font-medium">Equipment</th>
            <th class="py-2 pr-4 font-medium">Operator</th>
            <th class="py-2 pr-4 font-medium">Rate</th>
            <th class="py-2 pr-4 font-medium">Status</th>
            <th class="py-2 font-medium"></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="assignment in job.assignments || []" :key="assignment.id" class="border-b border-[var(--line)]/70">
            <td class="py-3 pr-4">
              {{ assignment.equipment?.asset_tag }} · {{ assignment.equipment?.name }}
            </td>
            <td class="py-3 pr-4">{{ assignment.operator?.full_name || '—' }}</td>
            <td class="py-3 pr-4">{{ formatMoney(assignment.daily_rate) }}</td>
            <td class="py-3 pr-4"><StatusBadge :status="assignment.status" /></td>
            <td class="py-3 text-right">
              <button type="button" class="text-[var(--danger)]" @click="onRemoveAssignment(assignment.id)">
                Remove
              </button>
            </td>
          </tr>
          <tr v-if="!(job.assignments || []).length">
            <td colspan="5" class="py-4 text-[var(--muted)]">No plant assigned yet.</td>
          </tr>
        </tbody>
      </table>

      <form class="mt-6 grid gap-3 rounded-md border border-[var(--line)] bg-white/60 p-4 sm:grid-cols-2" @submit.prevent="onAssign">
        <h3 class="sm:col-span-2 text-sm font-semibold tracking-wide uppercase text-[var(--muted)]">
          Assign plant
        </h3>
        <label class="grid gap-1 text-sm">
          <span>Equipment</span>
          <select v-model="assignmentForm.equipment_id" required class="rounded-md border border-[var(--line)] px-3 py-2">
            <option v-for="item in equipmentOptions" :key="item.id" :value="item.id">
              {{ item.asset_tag }} — {{ item.name }} ({{ item.status }})
            </option>
          </select>
        </label>
        <label class="grid gap-1 text-sm">
          <span>Operator</span>
          <select v-model="assignmentForm.operator_id" class="rounded-md border border-[var(--line)] px-3 py-2">
            <option value="">Uncrewed</option>
            <option v-for="operator in operatorOptions" :key="operator.id" :value="operator.id">
              {{ operator.full_name }}
            </option>
          </select>
        </label>
        <label class="grid gap-1 text-sm">
          <span>From</span>
          <input v-model="assignmentForm.assigned_from" type="datetime-local" required class="rounded-md border border-[var(--line)] px-3 py-2" />
        </label>
        <label class="grid gap-1 text-sm">
          <span>To</span>
          <input v-model="assignmentForm.assigned_to" type="datetime-local" class="rounded-md border border-[var(--line)] px-3 py-2" />
        </label>
        <label class="grid gap-1 text-sm">
          <span>Daily rate</span>
          <input v-model="assignmentForm.daily_rate" type="number" min="0" required class="rounded-md border border-[var(--line)] px-3 py-2" />
        </label>
        <label class="grid gap-1 text-sm">
          <span>Status</span>
          <select v-model="assignmentForm.status" class="rounded-md border border-[var(--line)] px-3 py-2">
            <option value="scheduled">scheduled</option>
            <option value="active">active</option>
          </select>
        </label>
        <div class="sm:col-span-2">
          <button
            type="submit"
            class="rounded-md bg-[var(--accent)] px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
            :disabled="busy"
          >
            Add assignment
          </button>
        </div>
      </form>
    </section>

    <section class="mt-10">
      <h2 class="text-xl font-medium">Status history</h2>
      <ul class="mt-4 space-y-3 text-sm">
        <li
          v-for="history in job.status_histories || []"
          :key="history.id"
          class="border-b border-[var(--line)]/70 pb-3"
        >
          <p class="font-medium">
            <span v-if="history.from_status">{{ formatStatus(history.from_status) }} → </span>
            {{ formatStatus(history.to_status) }}
          </p>
          <p class="text-[var(--muted)]">
            {{ formatDate(history.created_at) }}
            <span v-if="history.changer"> · {{ history.changer.name }}</span>
            <span v-if="history.notes"> · {{ history.notes }}</span>
          </p>
        </li>
      </ul>
    </section>

    <p v-if="actionError" class="mt-6 text-sm text-[var(--danger)]">{{ actionError }}</p>
  </div>
  <p v-else-if="error" class="text-[var(--danger)]">{{ error }}</p>
  <p v-else class="text-[var(--muted)]">Loading…</p>
</template>
