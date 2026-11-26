import { useEffect } from 'react'
import { Navigate } from 'react-router'
import { toast } from 'sonner'
import { useAuth } from '@/auth/contexto'

/**
 * Una pantalla solo se muestra si su ruta está en el menú que el servidor
 * construyó para el rol del usuario. La API vuelve a verificar cada solicitud:
 * esto solo evita mostrar pantallas que no corresponden.
 */
export function RequireOpcion({ ruta, children }) {
  const { menu } = useAuth()
  const permitida = menu.some((opcion) => opcion.ruta === ruta)

  useEffect(() => {
    if (!permitida) {
      toast.error('No tiene acceso a esa sección.', { id: 'sin-acceso' })
    }
  }, [permitida])

  if (!permitida) {
    return <Navigate to="/" replace />
  }

  return children
}
