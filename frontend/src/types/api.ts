export interface User {
  id: number
  name: string
  email: string
}

export interface Paginated<T> {
  data: T[]
  links: {
    first: string | null
    last: string | null
    prev: string | null
    next: string | null
  }
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface Customer {
  id: number
  code: string
  name: string
  trading_name: string | null
  email: string | null
  phone: string | null
  billing_address_line1: string | null
  billing_address_line2: string | null
  billing_city: string | null
  billing_state: string | null
  billing_postcode: string | null
  billing_country: string | null
  status: string
  notes: string | null
  hire_jobs_count?: number
  created_at?: string
  updated_at?: string
}

export interface Equipment {
  id: number
  asset_tag: string
  name: string
  category: string
  make: string | null
  model: string | null
  year: number | null
  serial_number: string | null
  status: string
  daily_rate: string | number
  notes: string | null
  created_at?: string
  updated_at?: string
}

export interface Operator {
  id: number
  employee_code: string
  first_name: string
  last_name: string
  full_name: string
  email: string | null
  phone: string | null
  licence_number: string | null
  status: string
  hired_on: string | null
  notes: string | null
  created_at?: string
  updated_at?: string
}

export interface EquipmentAssignment {
  id: number
  hire_job_id: number
  equipment_id: number
  operator_id: number | null
  assigned_from: string
  assigned_to: string | null
  daily_rate: string | number
  status: string
  notes: string | null
  equipment?: Equipment
  operator?: Operator | null
}

export interface HireJobStatusHistory {
  id: number
  from_status: string | null
  to_status: string
  changed_by: number | null
  notes: string | null
  created_at: string | null
  changer?: User | null
}

export interface HireJob {
  id: number
  reference: string
  customer_id: number
  site_name: string
  site_address_line1: string | null
  site_address_line2: string | null
  site_city: string | null
  site_state: string | null
  site_postcode: string | null
  site_country: string | null
  planned_start_date: string
  planned_end_date: string
  actual_start_at: string | null
  actual_end_at: string | null
  status: string
  allowed_transitions: string[]
  quoted_amount: string | number | null
  created_by: number | null
  notes: string | null
  customer?: Customer
  creator?: User
  assignments?: EquipmentAssignment[]
  status_histories?: HireJobStatusHistory[]
  created_at?: string
  updated_at?: string
}

export interface DashboardData {
  counts: {
    customers: number
    equipment: number
    operators: number
    hire_jobs: number
    equipment_available: number
    equipment_on_hire: number
    hire_jobs_active: number
  }
  recent_hire_jobs: HireJob[]
}
