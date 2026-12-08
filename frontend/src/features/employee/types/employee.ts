import type { User } from '@/features/auth/types/user'
import type { Company } from '@/features/company/types/company'
import type { Department } from '@/features/company/types/department'
import type { Position } from '@/features/company/types/position'

export interface Employee {
  uuid: string
  employee_no: string
  company_uuid?: string
  department_uuid?: string
  position_uuid?: string
  employment_type?: 'regular' | 'contractual' | 'probationary'
  hire_date?: string
  termination_date?: string
  status?: 'active' | 'inactive' | 'terminated'
  created_at: string
  updated_at: string
  user?: User
  company?: Company
  department?: Department
  position?: Position
}
