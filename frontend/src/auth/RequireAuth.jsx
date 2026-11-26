import { Navigate, Outlet, useLocation } from 'react-router'
import { useAuth } from '@/auth/contexto'
import { PantallaCargando } from '@/components/PantallaCargando'

/**
 * Rutas que exigen sesión. Sin sesión se va al login recordando a dónde se quería ir.
 */
export function RequireAuth() {
  const { fase } = useAuth()
  const ubicacion = useLocation()

  if (fase === 'cargando') {
    return <PantallaCargando />
  }

  if (fase === 'anonimo') {
    return <Navigate to="/login" replace state={{ desde: ubicacion.pathname + ubicacion.search }} />
  }

  return <Outlet />
}
