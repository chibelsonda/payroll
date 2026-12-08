import { ref } from 'vue'
import { useMutation, useQuery, useQueryClient } from '@tanstack/vue-query'
import axios, { clearAuthToken, setAuthToken } from '@/lib/axios'
import type { User } from '@/features/auth/types/user'
import type { LoginCredentials, RegisterData } from '@/features/auth/types/auth'

// Fetch current user from API
const fetchCurrentUser = async (): Promise<User | null> => {
  //try {
    const response = await axios.get('/user')
  return response.data.data
  // } catch (error: unknown) {
  //   // Return null if unauthorized (401) - user is not authenticated
  //   const axiosError = error as { response?: { status?: number }; config?: { url?: string } }
  //   if (axiosError?.response?.status === 401 && axiosError?.config?.url?.includes('/user')) {
  //     // Suppress console.error for this specific 401
  //     return null
  //   }
  //   throw error
  // }
}

// Login through the bearer-token API (user and token are returned together).
const loginUser = async (credentials: LoginCredentials): Promise<User> => {
  const response = await axios.post('/auth/login', credentials)
  // The login endpoint returns the user data directly, use it instead of fetching
  const user = response.data.data?.user
  if (!user) {
    throw new Error('Failed to get user from login response')
  }
  setAuthToken(response.data.data?.token ?? null)
  return user
}

// Register through the bearer-token API and use the returned user data.
const registerUser = async (data: RegisterData): Promise<User | null> => {
  const response = await axios.post('/auth/register', data)

  // Backend may return no user payload for verification-first flow.
  const user = response.data.data?.user
  if (user) {
    setAuthToken(response.data.data?.token ?? null)
    return user
  }

  // Attempt to fetch current user if session was established.
  try {
    const me = await axios.get('/user')
    return me.data.data ?? null
  } catch {
    return null
  }
}

// Logout
const logoutUser = async (): Promise<void> => {
  try {
    await axios.post('/auth/logout')
  } finally {
    clearAuthToken()
  }
}

export const requestPasswordReset = async (email: string): Promise<void> => {
  await axios.post('/auth/forgot-password', { email })
}

export const resetPassword = async (data: {
  token: string
  email: string
  password: string
  password_confirmation: string
}): Promise<void> => {
  await axios.post('/auth/reset-password', data)
}

export const changePassword = async (data: {
  current_password: string
  password: string
  password_confirmation: string
}): Promise<void> => {
  await axios.post('/auth/password', data)
}

export const beginTwoFactorSetup = async () => {
  const response = await axios.post('/auth/2fa/setup')
  return response.data.data as { secret: string; otpauth_url: string }
}

export const confirmTwoFactorSetup = async (code: string) => {
  const response = await axios.post('/auth/2fa/confirm', { code })
  return response.data.data as { recovery_codes: string[] }
}

export const disableTwoFactor = async (password: string, code: string): Promise<void> => {
  await axios.post('/auth/2fa/disable', { password, code })
}

// Composables
export const useLogin = () => {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: loginUser,
    onSuccess: (user) => {
      // Set user data in cache so auth.user is available immediately
      queryClient.setQueryData(['user'], user)
    },
  })
}

export const useRegister = () => {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: registerUser,
    onSuccess: (user) => {
      if (user) {
        queryClient.setQueryData(['user'], user)
      } else {
        // Clear cached user to avoid stale state before verification/login
        queryClient.setQueryData(['user'], null)
      }
    },
  })
}

export const useLogout = () => {
  const queryClient = useQueryClient()

  return useMutation({
    mutationFn: logoutUser,
    onMutate: async () => {
      // Clear user immediately to disable all authenticated queries
      queryClient.setQueryData(['user'], null)
      // Cancel all in-flight queries before logout to prevent 401 errors
      await queryClient.cancelQueries()
    },
    onSuccess: () => {
      // Remove all queries (don't invalidate - that would trigger refetch during logout)
      queryClient.removeQueries()
      // Reset all query cache to ensure clean state
      queryClient.resetQueries()
    },
  })
}

export const useCurrentUser = () => {
  const isEnabled = ref(false)
  const queryClient = useQueryClient()

  // Get initial data from cache if available
  const cachedData = queryClient.getQueryData<User>(['user'])

  const query = useQuery({
    queryKey: ['user'],
    queryFn: fetchCurrentUser,
    retry: false,
    gcTime: 1000 * 60 * 60 * 24,
    enabled: isEnabled,
    // Use cached data as initial data so it's available immediately when query is enabled
    initialData: cachedData || undefined,
    // Also use as placeholder data for reactive updates
    placeholderData: () => queryClient.getQueryData<User>(['user']) || undefined,
  })

  return {
    ...query,
    enable: () => { isEnabled.value = true },
  }
}
