import { useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { LoaderCircle } from 'lucide-react'
import { useForm, useWatch } from 'react-hook-form'
import { Link, useNavigate, useSearchParams } from 'react-router'
import { restablecerPassword } from '@/api/autenticacion'
import { CampoFormulario } from '@/components/CampoFormulario'
import { CampoPassword } from '@/components/CampoPassword'
import { ReglasPassword } from '@/components/ReglasPassword'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { FieldGroup } from '@/components/ui/field'
import { aplicarErroresDelServidor } from '@/lib/errores'
import { esquemaRestablecer } from '@/lib/validaciones'

export function RestablecerPassword() {
  const [parametros] = useSearchParams()
  const token = parametros.get('token')
  const navegar = useNavigate()
  const [error, setError] = useState(null)
  const { register, handleSubmit, control, setError: marcarCampo, formState } = useForm({
    resolver: zodResolver(esquemaRestablecer),
    defaultValues: { password: '', password_confirmation: '' },
  })
  const { errors: errores, isSubmitting: enviando } = formState
  const password = useWatch({ control, name: 'password' })

  async function enviar(datos) {
    setError(null)

    try {
      const respuesta = await restablecerPassword({ ...datos, token })
      navegar('/login', { replace: true, state: { mensaje: respuesta.mensaje } })
    } catch (e) {
      if (!aplicarErroresDelServidor(e, marcarCampo, ['password', 'password_confirmation'])) {
        setError(e)
      }
    }
  }

  if (!token || error?.codigo === 'TOKEN_INVALIDO') {
    return (
      <div className="space-y-6">
        <h1 className="text-xl font-semibold">Restablecer contraseña</h1>
        <Alert variant="destructive">
          <AlertDescription>
            {error?.message ?? 'El enlace de recuperación no es válido. Solicite uno nuevo.'}
          </AlertDescription>
        </Alert>
        <Button asChild className="w-full">
          <Link to="/recuperar">Solicitar un nuevo enlace</Link>
        </Button>
      </div>
    )
  }

  return (
    <div className="space-y-6">
      <div className="space-y-1">
        <h1 className="text-xl font-semibold">Restablecer contraseña</h1>
        <p className="text-sm text-muted-foreground">Defina la nueva contraseña de su cuenta.</p>
      </div>

      {error && (
        <Alert variant="destructive">
          <AlertDescription>{error.message}</AlertDescription>
        </Alert>
      )}

      <form onSubmit={handleSubmit(enviar)} noValidate className="space-y-6">
        <FieldGroup>
          <CampoFormulario
            id="password"
            etiqueta="Nueva contraseña"
            error={errores.password?.message}
            descripcion={<ReglasPassword valor={password} />}
          >
            {(aria) => <CampoPassword {...aria} autoComplete="new-password" autoFocus {...register('password')} />}
          </CampoFormulario>

          <CampoFormulario
            id="password_confirmation"
            etiqueta="Confirmar contraseña"
            error={errores.password_confirmation?.message}
          >
            {(aria) => <CampoPassword {...aria} autoComplete="new-password" {...register('password_confirmation')} />}
          </CampoFormulario>
        </FieldGroup>

        <Button type="submit" className="w-full" disabled={enviando}>
          {enviando && <LoaderCircle className="animate-spin" aria-hidden="true" />}
          Guardar contraseña
        </Button>
      </form>
    </div>
  )
}
