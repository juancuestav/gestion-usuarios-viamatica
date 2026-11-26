import { QueryClient } from '@tanstack/react-query'
import { ApiError } from '@/api/cliente'

/**
 * Un error 4xx no mejora reintentando (permisos, validación, sesión): solo se
 * reintentan los fallos de red o del servidor.
 */
export function crearClienteConsultas() {
  return new QueryClient({
    defaultOptions: {
      queries: {
        retry: (fallos, error) => !(error instanceof ApiError && error.status >= 400 && error.status < 500) && fallos < 2,
        refetchOnWindowFocus: false,
        staleTime: 30_000,
      },
    },
  })
}
