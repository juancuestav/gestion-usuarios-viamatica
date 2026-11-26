import { useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { LoaderCircle } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { Link } from 'react-router'
import { solicitarRecuperacion } from '@/api/autenticacion'
import { CampoFormulario } from '@/components/CampoFormulario'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { aplicarErroresDelServidor } from '@/lib/errores'
import { esquemaRecuperar } from '@/lib/validaciones'

export function RecuperarPassword() {
  const [enviado, setEnviado] = useState(null)
  const [error, setError] = useState(null)
  const { register, handleSubmit, setError: marcarCampo, formState } = useForm({
    resolver: zodResolver(esquemaRecuperar),
    defaultValues: { identificador: '' },
  })

  async function enviar(datos) {
    setError(null)

    try {
      const respuesta = await solicitarRecuperacion(datos)
      setEnviado(respuesta.mensaje)
    } catch (e) {
      if (!aplicarErroresDelServidor(e, marcarCampo, ['identificador'])) {
        setError(e.message)
      }
    }
  }

  return (
    <div className="space-y-6">
      <div className="space-y-1">
        <h1 className="text-xl font-semibold">Recuperar contraseña</h1>
        <p className="text-sm text-muted-foreground">
          Indique su usuario o su correo. Le enviaremos un enlace para definir una nueva contraseña.
        </p>
      </div>

      {error && (
        <Alert variant="destructive">
          <AlertDescription>{error}</AlertDescription>
        </Alert>
      )}

      {enviado ? (
        <Alert aria-live="polite">
          <AlertDescription>{enviado}</AlertDescription>
        </Alert>
      ) : (
        <form onSubmit={handleSubmit(enviar)} noValidate className="space-y-6">
          <CampoFormulario id="identificador" etiqueta="Usuario o correo" error={formState.errors.identificador?.message}>
            {(aria) => <Input {...aria} autoComplete="username" autoFocus {...register('identificador')} />}
          </CampoFormulario>

          <Button type="submit" className="w-full" disabled={formState.isSubmitting}>
            {formState.isSubmitting && <LoaderCircle className="animate-spin" aria-hidden="true" />}
            Enviar enlace
          </Button>
        </form>
      )}

      <p className="text-center text-sm">
        <Link to="/login" className="text-primary underline-offset-4 hover:underline">
          Volver al ingreso
        </Link>
      </p>
    </div>
  )
}
