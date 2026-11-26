import { api } from '@/api/cliente'

export const obtenerDashboard = (signal) => api('/dashboard', { signal })
