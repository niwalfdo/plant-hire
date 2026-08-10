import { apiClient } from '@/api/client'
import type {
  Customer,
  DashboardData,
  Equipment,
  EquipmentAssignment,
  HireJob,
  Operator,
  Paginated,
} from '@/types/api'

type ListParams = Record<string, string | number | undefined>

function toQuery(params: ListParams = {}) {
  return Object.fromEntries(
    Object.entries(params).filter(([, value]) => value !== undefined && value !== ''),
  )
}

export async function fetchDashboard() {
  const { data } = await apiClient.get<{ data: DashboardData }>('/api/dashboard')
  return data.data
}

export async function listCustomers(params: ListParams = {}) {
  const { data } = await apiClient.get<Paginated<Customer>>('/api/customers', {
    params: toQuery(params),
  })
  return data
}

export async function getCustomer(id: number) {
  const { data } = await apiClient.get<{ data: Customer }>(`/api/customers/${id}`)
  return data.data
}

export async function createCustomer(payload: Partial<Customer>) {
  const { data } = await apiClient.post<{ data: Customer }>('/api/customers', payload)
  return data.data
}

export async function updateCustomer(id: number, payload: Partial<Customer>) {
  const { data } = await apiClient.put<{ data: Customer }>(`/api/customers/${id}`, payload)
  return data.data
}

export async function deleteCustomer(id: number) {
  await apiClient.delete(`/api/customers/${id}`)
}

export async function listEquipment(params: ListParams = {}) {
  const { data } = await apiClient.get<Paginated<Equipment>>('/api/equipment', {
    params: toQuery(params),
  })
  return data
}

export async function getEquipment(id: number) {
  const { data } = await apiClient.get<{ data: Equipment }>(`/api/equipment/${id}`)
  return data.data
}

export async function createEquipment(payload: Partial<Equipment>) {
  const { data } = await apiClient.post<{ data: Equipment }>('/api/equipment', payload)
  return data.data
}

export async function updateEquipment(id: number, payload: Partial<Equipment>) {
  const { data } = await apiClient.put<{ data: Equipment }>(`/api/equipment/${id}`, payload)
  return data.data
}

export async function deleteEquipment(id: number) {
  await apiClient.delete(`/api/equipment/${id}`)
}

export async function listOperators(params: ListParams = {}) {
  const { data } = await apiClient.get<Paginated<Operator>>('/api/operators', {
    params: toQuery(params),
  })
  return data
}

export async function getOperator(id: number) {
  const { data } = await apiClient.get<{ data: Operator }>(`/api/operators/${id}`)
  return data.data
}

export async function createOperator(payload: Partial<Operator>) {
  const { data } = await apiClient.post<{ data: Operator }>('/api/operators', payload)
  return data.data
}

export async function updateOperator(id: number, payload: Partial<Operator>) {
  const { data } = await apiClient.put<{ data: Operator }>(`/api/operators/${id}`, payload)
  return data.data
}

export async function deleteOperator(id: number) {
  await apiClient.delete(`/api/operators/${id}`)
}

export async function listHireJobs(params: ListParams = {}) {
  const { data } = await apiClient.get<Paginated<HireJob>>('/api/hire-jobs', {
    params: toQuery(params),
  })
  return data
}

export async function getHireJob(id: number) {
  const { data } = await apiClient.get<{ data: HireJob }>(`/api/hire-jobs/${id}`)
  return data.data
}

export async function createHireJob(payload: Record<string, unknown>) {
  const { data } = await apiClient.post<{ data: HireJob }>('/api/hire-jobs', payload)
  return data.data
}

export async function updateHireJob(id: number, payload: Record<string, unknown>) {
  const { data } = await apiClient.put<{ data: HireJob }>(`/api/hire-jobs/${id}`, payload)
  return data.data
}

export async function deleteHireJob(id: number) {
  await apiClient.delete(`/api/hire-jobs/${id}`)
}

export async function transitionHireJob(id: number, status: string, notes?: string) {
  const { data } = await apiClient.post<{ data: HireJob }>(`/api/hire-jobs/${id}/transition`, {
    status,
    notes,
  })
  return data.data
}

export async function createAssignment(hireJobId: number, payload: Record<string, unknown>) {
  const { data } = await apiClient.post<{ data: EquipmentAssignment }>(
    `/api/hire-jobs/${hireJobId}/assignments`,
    payload,
  )
  return data.data
}

export async function deleteAssignment(hireJobId: number, assignmentId: number) {
  await apiClient.delete(`/api/hire-jobs/${hireJobId}/assignments/${assignmentId}`)
}
