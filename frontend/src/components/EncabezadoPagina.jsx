import { useEffect } from 'react'

/**
 * Título de la pantalla (el único h1), descripción y acciones. Actualiza el título
 * de la pestaña; el layout mueve el foco al h1 al cambiar de pantalla.
 */
export function EncabezadoPagina({ titulo, descripcion, acciones }) {
  useEffect(() => {
    document.title = `${titulo} · Gestión de Usuarios`
  }, [titulo])

  return (
    <div className="flex flex-col gap-4 border-b pb-5 sm:flex-row sm:items-end sm:justify-between">
      <div className="space-y-1">
        <h1 tabIndex={-1} className="text-xl font-semibold outline-none">
          {titulo}
        </h1>
        {descripcion && <p className="text-sm text-muted-foreground">{descripcion}</p>}
      </div>
      {acciones && <div className="flex flex-wrap gap-2">{acciones}</div>}
    </div>
  )
}
