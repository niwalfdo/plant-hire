import axios from 'axios'

// Empty string is valid for production same-origin deployments (Nginx serves SPA + /api).
const apiBaseUrl = import.meta.env.VITE_API_BASE_URL ?? ''

if (import.meta.env.DEV && !import.meta.env.VITE_API_BASE_URL) {
  console.warn('VITE_API_BASE_URL is not set. API requests will fail until it is configured.')
}

export const apiClient = axios.create({
  baseURL: apiBaseUrl,
  timeout: 10000,
  withCredentials: true,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
})
