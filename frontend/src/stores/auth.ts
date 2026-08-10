import { computed, ref } from 'vue'
import { defineStore } from 'pinia'
import axios from 'axios'

import * as authApi from '@/api/auth'
import type { User } from '@/types/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<User | null>(null)
  const initialized = ref(false)
  const loading = ref(false)
  const errorMessage = ref<string | null>(null)

  const isAuthenticated = computed(() => user.value !== null)

  async function initialize() {
    if (initialized.value) {
      return
    }

    loading.value = true
    errorMessage.value = null

    try {
      user.value = await authApi.fetchCurrentUser()
    } catch (error) {
      user.value = null
      if (!axios.isAxiosError(error) || error.response?.status !== 401) {
        errorMessage.value = 'Unable to restore session.'
      }
    } finally {
      loading.value = false
      initialized.value = true
    }
  }

  async function login(email: string, password: string) {
    loading.value = true
    errorMessage.value = null

    try {
      user.value = await authApi.login(email, password)
      initialized.value = true
    } catch (error) {
      user.value = null
      if (axios.isAxiosError(error)) {
        if (error.response?.status === 422) {
          errorMessage.value = 'Invalid email or password.'
        } else if (error.response?.status === 419) {
          errorMessage.value = 'Session expired. Refresh the page and try again.'
        } else if (error.response) {
          errorMessage.value = `Login failed (${error.response.status}).`
        } else {
          errorMessage.value = 'Login failed. Check that the API is reachable.'
        }
      } else {
        errorMessage.value = 'Login failed. Check that the API is reachable.'
      }
      throw error
    } finally {
      loading.value = false
    }
  }

  async function logout() {
    loading.value = true
    errorMessage.value = null

    try {
      await authApi.logout()
    } finally {
      user.value = null
      loading.value = false
    }
  }

  return {
    user,
    initialized,
    loading,
    errorMessage,
    isAuthenticated,
    initialize,
    login,
    logout,
  }
})
