export function formatMoney(value: string | number | null | undefined): string {
  if (value === null || value === undefined || value === '') {
    return '—'
  }

  const amount = typeof value === 'string' ? Number(value) : value
  if (Number.isNaN(amount)) {
    return String(value)
  }

  return new Intl.NumberFormat('en-AU', {
    style: 'currency',
    currency: 'AUD',
    maximumFractionDigits: 0,
  }).format(amount)
}

export function formatDate(value: string | null | undefined): string {
  if (!value) {
    return '—'
  }

  return new Intl.DateTimeFormat('en-AU', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
  }).format(new Date(value))
}

export function formatStatus(value: string): string {
  return value.replaceAll('_', ' ')
}

export function validationMessage(error: unknown): string {
  if (
    typeof error === 'object' &&
    error !== null &&
    'response' in error &&
    typeof (error as { response?: { data?: { message?: string; errors?: Record<string, string[]> } } })
      .response?.data?.message === 'string'
  ) {
    const data = (error as { response: { data: { message?: string; errors?: Record<string, string[]> } } })
      .response.data
    const firstFieldError = data.errors ? Object.values(data.errors)[0]?.[0] : undefined
    return firstFieldError || data.message || 'Request failed.'
  }

  return 'Request failed.'
}
