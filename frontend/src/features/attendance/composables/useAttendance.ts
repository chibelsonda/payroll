import type { Ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import axios from '@/lib/axios'
import type { Attendance } from '@/features/attendance/types/attendance'
import type { PaginationMeta } from '@/shared/types/pagination'

// API functions
const fetchAttendances = async (page = 1): Promise<{ data: Attendance[]; meta: PaginationMeta }> => {
  const response = await axios.get(`/attendances?page=${page}`)
  const paginationMeta = response.data.meta?.pagination || {}
  return {
    data: response.data.data || [],
    meta: {
      current_page: paginationMeta.current_page || page,
      from: paginationMeta.from ?? null,
      last_page: paginationMeta.last_page || 1,
      per_page: paginationMeta.per_page || 10,
      to: paginationMeta.to ?? null,
      total: paginationMeta.total || 0,
    },
  }
}

const fetchAttendance = async (uuid: string): Promise<Attendance> => {
  const response = await axios.get(`/attendances/${uuid}`)
  return response.data.data
}

const deleteAttendance = async (uuid: string): Promise<void> => {
  await axios.delete(`/attendances/${uuid}`)
}

// Composables
export const useAttendances = (page = 1, keepPreviousData = true) => {
  return useQuery({
    queryKey: ['attendances', page],
    queryFn: () => fetchAttendances(page),
    placeholderData: keepPreviousData ? (previousData) => previousData : undefined,
    retry: false,
    // refetchOnMount is true by default (set in main.ts)
  })
}

export const useAttendance = (uuid: string | Ref<string | null | undefined>) => {
  const uuidValue = typeof uuid === 'string' ? uuid : uuid.value
  return useQuery({
    queryKey: ['attendance', uuidValue],
    queryFn: () => fetchAttendance(uuidValue!),
    enabled: !!uuidValue,
    retry: false,
    // refetchOnMount is true by default (set in main.ts)
  })
}

export const useDeleteAttendance = () => {
  const queryClient = useQueryClient()
  return useMutation({
    mutationFn: deleteAttendance,
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['attendances'] })
    },
  })
}
