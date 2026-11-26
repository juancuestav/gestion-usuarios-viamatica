import { Navigate, Outlet, useLocation } from 'react-router'
import { useAuth } from '@/auth/contexto'
import { PantallaCargando } from '@/components/PantallaCargando'

/**
 * Rutas que exigen sesión. Sin sesión se va al login recordando a dónde se quería ir
 * y, si la sesión se perdió, el motivo (expirada, revocada o reemplazada).
 */
export function RequireAuth() {
  const { fase, motivo } = useAuth()
  const ubicacion = useLocation()

  if (fase === 'cargando') {
    return <PantallaCargando />
  }

  if (fase === 'anonimo') {
    return <Navigate to="/login" replace state={{ desde: ubicacion.pathname + ubicacion.search, motivo }} />
  }

  return <Outlet />
}
