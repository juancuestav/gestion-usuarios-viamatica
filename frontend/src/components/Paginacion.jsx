import { ChevronLeft, ChevronRight } from 'lucide-react'
import { Button } from '@/components/ui/button'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { formatearNumero } from '@/lib/formato'

const TAMANOS = ['10', '25', '50']

/**
 * Paginación resuelta en el servidor (usa el bloque meta de Laravel).
 */
export function Paginacion({ meta, onPagina, onTamano }) {
  if (!meta || meta.total === 0) {
    return null
  }

  const { current_page: pagina, last_page: ultima, per_page: porPagina, from, to, total } = meta

  return (
    <nav aria-label="Paginación" className="flex flex-col gap-3 text-sm sm:flex-row sm:items-center sm:justify-between">
      <p className="text-muted-foreground tabular-nums" aria-live="polite">
        {formatearNumero(from)}–{formatearNumero(to)} de {formatearNumero(total)}
      </p>

      <div className="flex items-center gap-3">
        <div className="flex items-center gap-2">
          <span className="text-muted-foreground" id="etiqueta-por-pagina">
            Por página
          </span>
          <Select value={String(porPagina)} onValueChange={(valor) => onTamano(Number(valor))}>
            <SelectTrigger size="sm" className="w-18" aria-labelledby="etiqueta-por-pagina">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              {TAMANOS.map((tamano) => (
                <SelectItem key={tamano} value={tamano}>
                  {tamano}
                </SelectItem>
              ))}
            </SelectContent>
          </Select>
        </div>

        <div className="flex items-center gap-1">
          <Button variant="outline" size="icon-sm" disabled={pagina <= 1} onClick={() => onPagina(pagina - 1)} aria-label="Página anterior">
            <ChevronLeft aria-hidden="true" />
          </Button>
          <span className="min-w-20 text-center tabular-nums">
            Página {pagina} de {ultima}
          </span>
          <Button variant="outline" size="icon-sm" disabled={pagina >= ultima} onClick={() => onPagina(pagina + 1)} aria-label="Página siguiente">
            <ChevronRight aria-hidden="true" />
          </Button>
        </div>
      </div>
    </nav>
  )
}
