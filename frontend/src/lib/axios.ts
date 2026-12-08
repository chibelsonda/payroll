import axios from 'axios'
import { useLoadingStore } from '@/stores/loading'

const apiBaseURL = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api/v1'

const AUTH_TOKEN_KEY = 'payroll_api_token'

const getAuthToken = () => {
  if (typeof window === 'undefined') return null
  return window.sessionStorage.getItem(AUTH_TOKEN_KEY)
}

export const setAuthToken = (token: string | null) => {
  if (typeof window === 'undefined') return
  if (token) {
    window.sessionStorage.setItem(AUTH_TOKEN_KEY, token)
  } else {
    window.sessionStorage.removeItem(AUTH_TOKEN_KEY)
  }
}

export const clearAuthToken = () => setAuthToken(null)

const commonConfig = {
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
    'X-Requested-With': 'XMLHttpRequest',
  },
  withCredentials: false,
}

// Helper function to setup loading interceptors
const setupLoadingInterceptors = (instance: ReturnType<typeof axios.create>) => {
  // Request interceptor - increment loading counter and add company header
  instance.interceptors.request.use(
    (config) => {
      const loadingStore = useLoadingStore()
      loadingStore.increment()
      
      const token = getAuthToken()
      if (token) {
        config.headers.Authorization = `Bearer ${token}`
      }

      // Add X-Company-ID header if active company is set
      // Get from localStorage directly to avoid circular dependencies
      const stored = localStorage.getItem('active_company_uuid')
      if (stored) {
        config.headers['X-Company-ID'] = stored
      }
      
      return config
    },
    (error) => {
      const loadingStore = useLoadingStore()
      loadingStore.decrement()
      return Promise.reject(error)
    }
  )

  // Response interceptor - decrement loading counter
  instance.interceptors.response.use(
    (response) => {
      const loadingStore = useLoadingStore()
      loadingStore.decrement()
      return response
    },
    (error) => {
      const loadingStore = useLoadingStore()
      loadingStore.decrement()
      return Promise.reject(error)
    }
  )
}

// API axios instance (for /api/v1 routes)
const apiAxios = axios.create({
  ...commonConfig,
  baseURL: apiBaseURL,
})

// Setup loading interceptors for the API instance
setupLoadingInterceptors(apiAxios)

export default apiAxios
