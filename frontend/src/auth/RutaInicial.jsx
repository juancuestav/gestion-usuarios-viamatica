import { LayoutList } from 'lucide-react'
import { Navigate } from 'react-router'
import { useAuth } from '@/auth/contexto'
import { EstadoVacio } from '@/components/EstadoVacio'
import { PANTALLAS } from '@/rutas'

/**
 * La pantalla inicial es la primera opción del menú del usuario.
 */
export function RutaInicial() {
  const { menu } = useAuth()
  const destino = menu.find((opcion) => PANTALLAS[opcion.ruta])

  if (destino) {
    return <Navigate to={destino.ruta} replace />
  }

  return (
    <EstadoVacio
      icono={LayoutList}
      titulo="No hay secciones disponibles"
      descripcion="Su rol todavía no tiene opciones de menú asignadas."
    />
  )
}
