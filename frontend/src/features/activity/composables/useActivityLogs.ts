import { useQuery } from '@tanstack/vue-query'
import apiAxios from '@/lib/axios'
import type { ActivityLog } from '@/features/activity/types/activityLog'

type ActivityLogFilters = {
  user_id?: number
  action?: string
  subject_type?: string
  page?: number
}

type ActivityLogResponse = {
  data: ActivityLog[]
  meta?: {
    pagination?: {
      current_page: number
      last_page: number
      per_page: number
      total: number
      from: number | null
      to: number | null
    }
  }
}

export function useActivityLogs(filters?: ActivityLogFilters | number) {
  const params = typeof filters === 'number' ? { page: filters } : filters

  return useQuery({
    queryKey: ['activity-logs', params],
    queryFn: async () => {
      const response = await apiAxios.get<ActivityLogResponse>('/activity-logs', { params })
      return {
        data: response.data.data,
        meta: response.data.meta?.pagination,
      }
    },
  })
}
