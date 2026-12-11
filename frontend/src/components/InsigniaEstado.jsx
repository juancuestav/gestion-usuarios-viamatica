import { Badge } from '@/components/ui/badge'
import { cn } from '@/lib/utils'

const ESTADOS = {
  ACTIVO: { texto: 'Activo', punto: 'bg-exito' },
  BLOQUEADO: { texto: 'Bloqueado', punto: 'bg-destructive' },
  PENDIENTE: { texto: 'Pendiente', punto: 'bg-alerta' },
  INACTIVO: { texto: 'Inactivo', punto: 'bg-muted-foreground' },
}

export function InsigniaEstado({ estado }) {
  const { texto, punto } = ESTADOS[estado] ?? { texto: estado, punto: 'bg-muted-foreground' }

  return (
    <Badge variant="outline" className={cn('gap-1.5 font-normal', estado === 'BLOQUEADO' && 'text-destructive')}>
      <span className={cn('size-1.5 rounded-full', punto)} aria-hidden="true" />
      {texto}
    </Badge>
  )
}
