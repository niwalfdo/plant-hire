import { apiClient, ensureCsrfCookie } from '@/api/client'
import type { User } from '@/types/api'

export async function login(email: string, password: string, remember = true): Promise<User> {
  await ensureCsrfCookie()
  const { data } = await apiClient.post<{ data: User }>('/login', { email, password, remember })
  return data.data
}

export async function logout(): Promise<void> {
  await ensureCsrfCookie()
  await apiClient.post('/logout')
}

export async function fetchCurrentUser(): Promise<User> {
  const { data } = await apiClient.get<{ data: User }>('/api/user')
  return data.data
}
