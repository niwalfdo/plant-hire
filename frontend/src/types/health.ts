export interface HealthResponse {
  status: 'ok' | 'degraded' | string
  service: string
  checks?: {
    database?: string
  }
}

export type HealthLoadState = 'idle' | 'loading' | 'success' | 'error'
