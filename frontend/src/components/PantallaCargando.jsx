import { LoaderCircle } from 'lucide-react'

export function PantallaCargando() {
  return (
    <div className="flex min-h-svh items-center justify-center" role="status" aria-live="polite">
      <LoaderCircle className="size-5 animate-spin text-muted-foreground" aria-hidden="true" />
      <span className="sr-only">Cargando</span>
    </div>
  )
}
