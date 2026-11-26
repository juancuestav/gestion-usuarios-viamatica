import { useQuery } from '@tanstack/react-query'
import { ShieldAlert, ShieldCheck } from 'lucide-react'
import { obtenerBienvenida } from '@/api/bienvenida'
import { EncabezadoPagina } from '@/components/EncabezadoPagina'
import { ErrorCarga } from '@/components/ErrorCarga'
import { InsigniaEstado } from '@/components/InsigniaEstado'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { formatearFechaHora, formatearNumero } from '@/lib/formato'
import { cn } from '@/lib/utils'

const MOTIVOS_DE_CIERRE = {
  LOGOUT: 'Cerró la sesión',
  EXPIRADA: 'Expiró por tiempo',
  REVOCADA: 'Cerrada por un administrador o por un cambio en la cuenta',
  REEMPLAZADA: 'Reemplazada por un ingreso desde otro equipo',
}

const RESULTADOS = {
  CREDENCIALES_INVALIDAS: 'Contraseña incorrecta',
  CUENTA_BLOQUEADA: 'Cuenta bloqueada',
}

/**
 * Pantalla de bienvenida para todos los roles: datos del usuario, última sesión e
 * intentos fallidos de ingreso a su cuenta.
 */
export function Bienvenida() {
  const consulta = useQuery({
    queryKey: ['bienvenida'],
    queryFn: ({ signal }) => obtenerBienvenida(signal),
  })
  const datos = consulta.data?.data

  return (
    <div className="space-y-6">
      <EncabezadoPagina
        titulo="Inicio"
        descripcion={datos ? `Le damos la bienvenida, ${datos.usuario.persona.nombres}.` : 'Resumen de su cuenta.'}
      />

      {consulta.isError && <ErrorCarga error={consulta.error} onReintentar={consulta.refetch} />}

      {consulta.isPending && (
        <div className="grid gap-4 lg:grid-cols-2">
          <Skeleton className="h-48" />
          <Skeleton className="h-48" />
          <Skeleton className="h-40 lg:col-span-2" />
        </div>
      )}

      {datos && (
        <div className="grid gap-4 lg:grid-cols-2">
          <DatosDelUsuario usuario={datos.usuario} />
          <UltimaSesion anterior={datos.ultima_sesion} actual={datos.sesion_actual} />
          <IntentosFallidos intentos={datos.intentos_fallidos} hayAnterior={datos.ultima_sesion !== null} />
        </div>
      )}
    </div>
  )
}

function DatosDelUsuario({ usuario }) {
  return (
    <Card>
      <CardHeader>
        <CardTitle>Sus datos</CardTitle>
      </CardHeader>
      <CardContent>
        <dl className="grid gap-4 text-sm sm:grid-cols-2">
          <Dato etiqueta="Nombre">
            {usuario.persona.nombres} {usuario.persona.apellidos}
          </Dato>
          <Dato etiqueta="Identificación" mono>
            {usuario.persona.identificacion}
          </Dato>
          <Dato etiqueta="Usuario">{usuario.user_name}</Dato>
          <Dato etiqueta="Correo" mono>
            {usuario.mail}
          </Dato>
          <Dato etiqueta="Rol">{usuario.es_administrador ? 'Administrador' : 'Usuario'}</Dato>
          <Dato etiqueta="Estado">
            <InsigniaEstado estado={usuario.status} />
          </Dato>
        </dl>
      </CardContent>
    </Card>
  )
}

function UltimaSesion({ anterior, actual }) {
  return (
    <Card>
      <CardHeader>
        <CardTitle>Última sesión</CardTitle>
        <CardDescription>
          Sesión actual iniciada el {formatearFechaHora(actual.fecha_ingreso)}
          {actual.ip && ` desde la dirección ${actual.ip}`}
        </CardDescription>
      </CardHeader>
      <CardContent>
        {anterior ? (
          <dl className="grid gap-4 text-sm sm:grid-cols-2">
            <Dato etiqueta="Ingreso">{formatearFechaHora(anterior.fecha_ingreso)}</Dato>
            <Dato etiqueta="Cierre">{formatearFechaHora(anterior.fecha_cierre)}</Dato>
            <Dato etiqueta="Cómo terminó">{MOTIVOS_DE_CIERRE[anterior.motivo_cierre] ?? '—'}</Dato>
            <Dato etiqueta="Dirección IP" mono>
              {anterior.ip ?? '—'}
            </Dato>
          </dl>
        ) : (
          <p className="text-sm text-muted-foreground">Este es su primer ingreso al sistema.</p>
        )}
      </CardContent>
    </Card>
  )
}

function IntentosFallidos({ intentos, hayAnterior }) {
  const cantidad = intentos.desde_ultima_sesion
  const Icono = cantidad > 0 ? ShieldAlert : ShieldCheck

  return (
    <Card className="lg:col-span-2">
      <CardHeader>
        <CardTitle>Intentos fallidos de ingreso</CardTitle>
        <CardDescription>
          Ingresos a su cuenta con contraseña incorrecta o mientras estaba bloqueada.
        </CardDescription>
      </CardHeader>
      <CardContent className="space-y-5">
        <div className="flex items-start gap-3">
          <Icono className={cn('mt-0.5 size-5 shrink-0', cantidad > 0 ? 'text-alerta' : 'text-exito')} aria-hidden="true" />
          <p className="text-sm">
            <span className="font-semibold tabular-nums">{formatearNumero(cantidad)}</span>{' '}
            {cantidad === 1 ? 'intento fallido' : 'intentos fallidos'} {hayAnterior ? 'desde su ingreso anterior' : 'registrados'}.
            {cantidad > 0 && (
              <span className="text-muted-foreground">
                {cantidad === 1 ? ' Si no lo reconoce, cambie su contraseña.' : ' Si no los reconoce, cambie su contraseña.'}
              </span>
            )}
          </p>
        </div>

        {intentos.recientes.length > 0 && (
          <div className="space-y-2">
            <h2 id="titulo-intentos-recientes" className="text-sm font-medium">
              Últimos intentos registrados
            </h2>
            <div className="overflow-x-auto rounded-md border">
              <Table aria-labelledby="titulo-intentos-recientes">
                <TableHeader>
                  <TableRow>
                    <TableHead>Fecha</TableHead>
                    <TableHead>Dirección IP</TableHead>
                    <TableHead>Motivo</TableHead>
                  </TableRow>
                </TableHeader>
                <TableBody>
                  {intentos.recientes.map((intento, indice) => (
                    <TableRow key={`${intento.fecha}-${indice}`}>
                      <TableCell>{formatearFechaHora(intento.fecha)}</TableCell>
                      <TableCell className="font-mono text-xs">{intento.ip ?? '—'}</TableCell>
                      <TableCell>{RESULTADOS[intento.resultado] ?? intento.resultado}</TableCell>
                    </TableRow>
                  ))}
                </TableBody>
              </Table>
            </div>
          </div>
        )}
      </CardContent>
    </Card>
  )
}

function Dato({ etiqueta, mono, children }) {
  return (
    <div className="min-w-0">
      <dt className="text-muted-foreground">{etiqueta}</dt>
      <dd className={cn('mt-1 break-words', mono && 'font-mono')}>{children}</dd>
    </div>
  )
}
