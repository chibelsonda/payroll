import type { Employee } from '@/features/employee/types/employee'

export interface User {
  uuid: string
  first_name: string
  last_name: string
  email: string
  avatar_url?: string
  has_company?: boolean
  role: 'owner' | 'admin' | 'hr' | 'payroll' | 'employee' | 'super-admin' | 'support'
  two_factor_enabled?: boolean
  email_verified_at?: string
  created_at: string
  updated_at: string
  employee?: Employee
}
