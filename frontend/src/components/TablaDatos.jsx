import { ArrowDown, ArrowUp, ArrowUpDown } from 'lucide-react'
import { EstadoVacio } from '@/components/EstadoVacio'
import { Skeleton } from '@/components/ui/skeleton'
import { Table, TableBody, TableCaption, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { cn } from '@/lib/utils'

/**
 * Tabla con encabezados ordenables (aria-sort), estado de carga y estado vacío.
 *
 * columnas: [{ clave, titulo, ordenable?, className?, celda(fila) }]
 * orden: { campo, direccion } · onOrdenar(campo)
 */
export function TablaDatos({ titulo, columnas, filas, claveFila, orden, onOrdenar, cargando, vacio }) {
  return (
    <Table>
      <TableCaption className="sr-only">{titulo}</TableCaption>
      <TableHeader>
        <TableRow className="hover:bg-transparent">
          {columnas.map((columna) => (
            <TableHead
              key={columna.clave}
              scope="col"
              className={columna.className}
              aria-sort={orden?.campo === columna.clave ? (orden.direccion === 'desc' ? 'descending' : 'ascending') : undefined}
            >
              {columna.ordenable ? (
                <BotonOrden columna={columna} orden={orden} onOrdenar={onOrdenar} />
              ) : (
                columna.titulo
              )}
            </TableHead>
          ))}
        </TableRow>
      </TableHeader>

      <TableBody>
        {cargando &&
          Array.from({ length: 5 }, (_, indice) => (
            <TableRow key={`cargando-${indice}`}>
              {columnas.map((columna) => (
                <TableCell key={columna.clave}>
                  <Skeleton className="h-4 w-full max-w-40" />
                </TableCell>
              ))}
            </TableRow>
          ))}

        {!cargando && filas.length === 0 && (
          <TableRow className="hover:bg-transparent">
            <TableCell colSpan={columnas.length}>
              <EstadoVacio {...vacio} />
            </TableCell>
          </TableRow>
        )}

        {!cargando &&
          filas.map((fila) => (
            <TableRow key={claveFila(fila)}>
              {columnas.map((columna) => (
                <TableCell key={columna.clave} className={columna.className}>
                  {columna.celda(fila)}
                </TableCell>
              ))}
            </TableRow>
          ))}
      </TableBody>
    </Table>
  )
}

function BotonOrden({ columna, orden, onOrdenar }) {
  const activa = orden?.campo === columna.clave
  const Icono = !activa ? ArrowUpDown : orden.direccion === 'desc' ? ArrowDown : ArrowUp

  return (
    <button
      type="button"
      onClick={() => onOrdenar(columna.clave)}
      className={cn(
        '-mx-1 inline-flex items-center gap-1 rounded px-1 py-0.5 font-medium hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none',
        activa ? 'text-foreground' : 'text-muted-foreground',
      )}
    >
      {columna.titulo}
      <Icono className="size-3.5" aria-hidden="true" />
      <span className="sr-only">(ordenar)</span>
    </button>
  )
}
