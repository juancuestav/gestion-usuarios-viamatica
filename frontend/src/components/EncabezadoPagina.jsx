import { useEffect, useRef } from 'react'

/**
 * Título de la pantalla (el único h1), descripción y acciones. Actualiza el título
 * de la pestaña y, al abrir la pantalla, lleva el foco al h1 para que los lectores
 * de pantalla anuncien el cambio.
 */
export function EncabezadoPagina({ titulo, descripcion, acciones }) {
  const encabezado = useRef(null)

  useEffect(() => {
    encabezado.current?.focus()
  }, [])

  useEffect(() => {
    document.title = `${titulo} · Gestión de Usuarios`
  }, [titulo])

  return (
    <div className="flex flex-col gap-4 border-b pb-5 sm:flex-row sm:items-end sm:justify-between">
      <div className="space-y-1">
        <h1 ref={encabezado} tabIndex={-1} className="text-xl font-semibold outline-none">
          {titulo}
        </h1>
        {descripcion && <p className="text-sm text-muted-foreground">{descripcion}</p>}
      </div>
      {acciones && <div className="flex flex-wrap gap-2">{acciones}</div>}
    </div>
  )
}
