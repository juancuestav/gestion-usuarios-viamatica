import { useState } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { LoaderCircle } from 'lucide-react'
import { toast } from 'sonner'
import { obtenerUsuario } from '@/api/usuarios'
import { useAuth } from '@/auth/contexto'
import { EncabezadoPagina } from '@/components/EncabezadoPagina'
import { ErrorCarga } from '@/components/ErrorCarga'
import { InsigniaEstado } from '@/components/InsigniaEstado'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardFooter, CardHeader, CardTitle } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { FormularioUsuario } from '@/pages/usuarios/FormularioUsuario'

/**
 * Mantenimiento de usuarios para el usuario común: solo su propia cuenta y solo
 * los datos que puede editar (datos personales y contraseña).
 */
export function MisDatos() {
  const { usuario: actual, actualizarUsuario } = useAuth()
  const consultas = useQueryClient()
  const [guardando, setGuardando] = useState(false)
  const [version, setVersion] = useState(0)
  const consulta = useQuery({
    queryKey: ['usuarios', 'detalle', actual.id],
    queryFn: ({ signal }) => obtenerUsuario(actual.id, signal),
  })
  const usuario = consulta.data?.data

  function alGuardar(guardado, enviado) {
    toast.success(enviado.password ? 'Sus datos y su contraseña fueron actualizados.' : 'Sus datos fueron actualizados.')
    actualizarUsuario(guardado)
    consultas.setQueryData(['usuarios', 'detalle', actual.id], { data: guardado })
    // Reinicia el formulario con los datos guardados y los campos de contraseña vacíos
    setVersion((anterior) => anterior + 1)
  }

  return (
    <div className="space-y-6">
      <EncabezadoPagina titulo="Mis datos" descripcion="Revise y actualice sus datos personales o su contraseña." />

      {consulta.isError && <ErrorCarga error={consulta.error} onReintentar={consulta.refetch} />}

      {consulta.isPending && (
        <div className="space-y-3">
          <Skeleton className="h-24 w-full" />
          <Skeleton className="h-64 w-full" />
        </div>
      )}

      {usuario && (
        <>
          <Card>
            <CardHeader>
              <CardTitle>Cuenta</CardTitle>
            </CardHeader>
            <CardContent>
              <dl className="grid gap-4 text-sm sm:grid-cols-2 lg:grid-cols-4">
                <Dato etiqueta="Identificación" valor={usuario.persona.identificacion} mono />
                <Dato etiqueta="Usuario" valor={usuario.user_name} />
                <Dato etiqueta="Correo" valor={usuario.mail} mono />
                <div>
                  <dt className="text-muted-foreground">Estado</dt>
                  <dd className="mt-1">
                    <InsigniaEstado estado={usuario.status} />
                  </dd>
                </div>
              </dl>
              <p className="mt-4 text-xs text-muted-foreground">
                La identificación, el usuario y el correo solo los puede cambiar un administrador.
              </p>
            </CardContent>
          </Card>

          <Card>
            <CardHeader>
              <CardTitle>Datos personales y contraseña</CardTitle>
            </CardHeader>
            <CardContent>
              <FormularioUsuario
                key={version}
                id="formulario-mis-datos"
                modo="propio"
                usuario={usuario}
                onGuardado={alGuardar}
                onEnviando={setGuardando}
              />
            </CardContent>
            <CardFooter className="justify-end">
              <Button type="submit" form="formulario-mis-datos" disabled={guardando}>
                {guardando && <LoaderCircle className="animate-spin" aria-hidden="true" />}
                Guardar cambios
              </Button>
            </CardFooter>
          </Card>
        </>
      )}
    </div>
  )
}

function Dato({ etiqueta, valor, mono }) {
  return (
    <div>
      <dt className="text-muted-foreground">{etiqueta}</dt>
      <dd className={mono ? 'mt-1 font-mono' : 'mt-1'}>{valor}</dd>
    </div>
  )
}
