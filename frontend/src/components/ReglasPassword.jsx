import { Check, Minus } from 'lucide-react'
import { REGLAS_PASSWORD } from '@/lib/validaciones'
import { cn } from '@/lib/utils'

/**
 * Lista de requisitos de la contraseña que se marca mientras se escribe.
 */
export function ReglasPassword({ valor = '', id }) {
  return (
    <ul id={id} className="grid gap-1 text-xs" aria-label="Requisitos de la contraseña">
      {REGLAS_PASSWORD.map(({ regla, texto }) => {
        const cumple = regla(valor)

        return (
          <li key={texto} className={cn('flex items-center gap-1.5', cumple ? 'text-exito' : 'text-muted-foreground')}>
            {cumple ? <Check className="size-3.5" aria-hidden="true" /> : <Minus className="size-3.5" aria-hidden="true" />}
            <span>
              {texto}
              <span className="sr-only">{cumple ? ': cumple' : ': pendiente'}</span>
            </span>
          </li>
        )
      })}
    </ul>
  )
}
