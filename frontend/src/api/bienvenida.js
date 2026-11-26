import { api } from '@/api/cliente'

export const obtenerBienvenida = (signal) => api('/bienvenida', { signal })
