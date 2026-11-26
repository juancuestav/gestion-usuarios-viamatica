import { RotateCw } from 'lucide-react'
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'

/**
 * Error al consultar la API, con opción de reintentar.
 */
export function ErrorCarga({ error, onReintentar, titulo = 'No se pudo cargar la información' }) {
  return (
    <Alert variant="destructive">
      <AlertTitle>{titulo}</AlertTitle>
      <AlertDescription className="space-y-3">
        <p>{error?.message ?? 'Ocurrió un error inesperado.'}</p>
        {error?.referencia && <p className="font-mono text-xs">Referencia: {error.referencia}</p>}
        {onReintentar && (
          <Button variant="outline" size="sm" onClick={onReintentar}>
            <RotateCw aria-hidden="true" />
            Reintentar
          </Button>
        )}
      </AlertDescription>
    </Alert>
  )
}
