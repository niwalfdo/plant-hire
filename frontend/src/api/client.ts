import axios from 'axios'

// Empty string is valid for production same-origin deployments (Nginx serves SPA + /api).
const apiBaseUrl = import.meta.env.VITE_API_BASE_URL ?? ''

if (import.meta.env.DEV && !import.meta.env.VITE_API_BASE_URL) {
  console.warn('VITE_API_BASE_URL is not set. API requests will fail until it is configured.')
}

export const apiClient = axios.create({
  baseURL: apiBaseUrl,
  timeout: 15000,
  withCredentials: true,
  xsrfCookieName: 'XSRF-TOKEN',
  xsrfHeaderName: 'X-XSRF-TOKEN',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})

let csrfReady: Promise<void> | null = null

export async function ensureCsrfCookie(): Promise<void> {
  if (!csrfReady) {
    csrfReady = apiClient.get('/sanctum/csrf-cookie').then(() => undefined)
  }

  try {
    await csrfReady
  } catch (error) {
    csrfReady = null
    throw error
  }
}
