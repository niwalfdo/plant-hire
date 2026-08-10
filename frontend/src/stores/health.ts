import { defineStore } from 'pinia'
import { computed, ref } from 'vue'

import { apiClient } from '@/api/client'
import type { HealthLoadState, HealthResponse } from '@/types/health'

export const useHealthStore = defineStore('health', () => {
  const state = ref<HealthLoadState>('idle')
  const health = ref<HealthResponse | null>(null)
  const errorMessage = ref<string | null>(null)

  const isHealthy = computed(() => health.value?.status === 'ok')

  async function fetchHealth() {
    state.value = 'loading'
    errorMessage.value = null

    try {
      const { data } = await apiClient.get<HealthResponse>('/api/health')
      health.value = data
      state.value = 'success'
    } catch (error) {
      health.value = null
      state.value = 'error'
      errorMessage.value =
        error instanceof Error ? error.message : 'Unable to reach the Plant Hire API.'
    }
  }

  return {
    state,
    health,
    errorMessage,
    isHealthy,
    fetchHealth,
  }
})
