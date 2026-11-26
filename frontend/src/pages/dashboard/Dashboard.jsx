import { useQuery } from '@tanstack/react-query'
import { RotateCw } from 'lucide-react'
import { Link } from 'react-router'
import { obtenerDashboard } from '@/api/dashboard'
import { EncabezadoPagina } from '@/components/EncabezadoPagina'
import { ErrorCarga } from '@/components/ErrorCarga'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { formatearDiaLocal, formatearFechaHora, formatearNumero } from '@/lib/formato'
import { cn } from '@/lib/utils'

/**
 * Indicadores calculados en el servidor. No hay gráficos: son pocas cifras y se
 * leen mejor como números.
 */
export function Dashboard() {
  const consulta = useQuery({
    queryKey: ['dashboard'],
    queryFn: ({ signal }) => obtenerDashboard(signal),
  })
  const datos = consulta.data?.data

  return (
    <div className="space-y-6">
      <EncabezadoPagina
        titulo="Dashboard"
        descripcion={
          datos
            ? `Datos al ${formatearFechaHora(new Date(consulta.dataUpdatedAt).toISOString())}`
            : 'Indicadores de cuentas, sesiones e intentos fallidos.'
        }
        acciones={
          <Button variant="outline" onClick={() => consulta.refetch()} disabled={consulta.isFetching}>
            <RotateCw className={cn(consulta.isFetching && 'animate-spin')} aria-hidden="true" />
            Actualizar
          </Button>
        }
      />

      {consulta.isError && <ErrorCarga error={consulta.error} onReintentar={consulta.refetch} />}

      {consulta.isPending && (
        <div className="space-y-4">
          <Skeleton className="h-36" />
          <div className="grid gap-4 lg:grid-cols-2">
            <Skeleton className="h-36" />
            <Skeleton className="h-36" />
          </div>
        </div>
      )}

      {datos && (
        <div className="space-y-4">
          <Grupo titulo="Cuentas" descripcion="Cuentas de usuario registradas en el sistema.">
            <Indicador etiqueta="Total" valor={datos.cuentas.total} />
            <Indicador etiqueta="Activas" valor={datos.cuentas.activas} />
            <Indicador
              etiqueta="Bloqueadas"
              valor={datos.cuentas.bloqueadas}
              destacar={datos.cuentas.bloqueadas > 0}
              enlace={datos.cuentas.bloqueadas > 0 ? { a: '/usuarios?estado=BLOQUEADO', texto: 'Ver cuentas bloqueadas' } : null}
            />
            <Indicador etiqueta="Eliminadas" valor={datos.cuentas.eliminadas} />
          </Grupo>

          <div className="grid gap-4 lg:grid-cols-2">
            <Grupo titulo="Sesiones" descripcion={descripcionPeriodo(datos.periodos)}>
              <Indicador etiqueta="Activas ahora" valor={datos.sesiones.activas} />
              <Indicador etiqueta="Iniciadas hoy" valor={datos.sesiones.hoy} />
              <Indicador etiqueta="Últimos 7 días" valor={datos.sesiones.semana} />
            </Grupo>
            <Grupo titulo="Intentos fallidos" descripcion="Contraseña incorrecta o cuenta bloqueada al ingresar.">
              <Indicador etiqueta="Hoy" valor={datos.intentos_fallidos.hoy} />
              <Indicador etiqueta="Últimos 7 días" valor={datos.intentos_fallidos.semana} />
            </Grupo>
          </div>
        </div>
      )}
    </div>
  )
}

function descripcionPeriodo({ semana_desde: desde }) {
  return `Los últimos 7 días cuentan desde el ${formatearDiaLocal(desde)}.`
}

function Grupo({ titulo, descripcion, children }) {
  return (
    <Card>
      <CardHeader>
        <CardTitle>
          <h2>{titulo}</h2>
        </CardTitle>
        <CardDescription>{descripcion}</CardDescription>
      </CardHeader>
      <CardContent>
        <dl className="grid grid-cols-2 gap-px overflow-hidden rounded-md border bg-border max-sm:[&>*:last-child:nth-child(odd)]:col-span-2 sm:auto-cols-fr sm:grid-flow-col sm:grid-cols-none">
          {children}
        </dl>
      </CardContent>
    </Card>
  )
}

function Indicador({ etiqueta, valor, destacar = false, enlace = null }) {
  return (
    <div className="flex flex-col gap-1 bg-card p-4">
      <dt className="text-sm text-muted-foreground">{etiqueta}</dt>
      <dd className={cn('text-2xl font-semibold tabular-nums', destacar && 'text-destructive')}>
        {formatearNumero(valor)}
      </dd>
      {enlace && (
        <dd>
          <Link to={enlace.a} className="text-xs underline underline-offset-2 hover:text-primary">
            {enlace.texto}
          </Link>
        </dd>
      )}
    </div>
  )
}
