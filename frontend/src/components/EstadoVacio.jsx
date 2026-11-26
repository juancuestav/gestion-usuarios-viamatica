import { cn } from '@/lib/utils'

/**
 * Mensaje para listas o secciones sin contenido. La acción es opcional
 * (por ejemplo, limpiar filtros).
 */
export function EstadoVacio({ icono: Icono, titulo, descripcion, accion, className }) {
  return (
    <div className={cn('flex flex-col items-center justify-center gap-2 px-6 py-12 text-center', className)}>
      {Icono && <Icono className="size-5 text-muted-foreground" aria-hidden="true" />}
      <p className="text-sm font-medium">{titulo}</p>
      {descripcion && <p className="max-w-sm text-sm text-muted-foreground">{descripcion}</p>}
      {accion && <div className="mt-2">{accion}</div>}
    </div>
  )
}
