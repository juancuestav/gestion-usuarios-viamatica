import { useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { LoaderCircle } from 'lucide-react'
import { useForm } from 'react-hook-form'
import { Link, useLocation, useNavigate } from 'react-router'
import { useAuth } from '@/auth/contexto'
import { CampoFormulario } from '@/components/CampoFormulario'
import { CampoPassword } from '@/components/CampoPassword'
import { Alert, AlertDescription } from '@/components/ui/alert'
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from '@/components/ui/alert-dialog'
import { Button } from '@/components/ui/button'
import { FieldGroup } from '@/components/ui/field'
import { Input } from '@/components/ui/input'
import { aplicarErroresDelServidor } from '@/lib/errores'
import { formatearFechaHora } from '@/lib/formato'
import { esquemaLogin } from '@/lib/validaciones'

// Por qué se volvió al login (lo indica el código del 401 que cerró la sesión)
const MOTIVOS_DE_SALIDA = {
  SESION_EXPIRADA: 'Su sesión expiró. Ingrese nuevamente.',
  SESION_REVOCADA: 'Su sesión fue cerrada por un cambio en su cuenta o por un administrador.',
  SESION_REEMPLAZADA: 'Su sesión se cerró porque se inició sesión desde otro navegador o dispositivo.',
  NO_AUTENTICADO: 'Su sesión terminó. Ingrese nuevamente.',
}

export function Login() {
  const { ingresar } = useAuth()
  const navegar = useNavigate()
  const { state } = useLocation()
  const [error, setError] = useState(null)
  const [sesionActiva, setSesionActiva] = useState(null)

  const formulario = useForm({
    resolver: zodResolver(esquemaLogin),
    defaultValues: { identificador: '', password: '' },
  })
  const { register, handleSubmit, getValues, setError: marcarCampo, formState } = formulario
  const { errors: errores, isSubmitting: enviando } = formState

  async function enviar(datos, forzar = false) {
    setError(null)

    try {
      await ingresar({ ...datos, forzar })
      navegar(state?.desde ?? '/', { replace: true })
    } catch (e) {
      if (e.codigo === 'SESION_ACTIVA') {
        setSesionActiva(e.datos?.sesion ?? {})
      } else if (!aplicarErroresDelServidor(e, marcarCampo, ['identificador', 'password'])) {
        setError(e.message)
      }
    }
  }

  async function cerrarOtraSesion() {
    setSesionActiva(null)
    await enviar(getValues(), true)
  }

  const avisoDeSalida = MOTIVOS_DE_SALIDA[state?.motivo]

  return (
    <div className="space-y-6">
      <div className="space-y-1">
        <h1 className="text-xl font-semibold">Ingresar</h1>
        <p className="text-sm text-muted-foreground">Ingrese con su usuario o con su correo.</p>
      </div>

      {avisoDeSalida && !error && (
        <Alert>
          <AlertDescription>{avisoDeSalida}</AlertDescription>
        </Alert>
      )}

      {state?.mensaje && !error && (
        <Alert>
          <AlertDescription>{state.mensaje}</AlertDescription>
        </Alert>
      )}

      {error && (
        <Alert variant="destructive" aria-live="assertive">
          <AlertDescription>{error}</AlertDescription>
        </Alert>
      )}

      <form onSubmit={handleSubmit((datos) => enviar(datos))} noValidate className="space-y-6">
        <FieldGroup>
          <CampoFormulario id="identificador" etiqueta="Usuario o correo" error={errores.identificador?.message}>
            {(aria) => <Input {...aria} autoComplete="username" autoFocus {...register('identificador')} />}
          </CampoFormulario>

          <CampoFormulario id="password" etiqueta="Contraseña" error={errores.password?.message}>
            {(aria) => <CampoPassword {...aria} autoComplete="current-password" {...register('password')} />}
          </CampoFormulario>
        </FieldGroup>

        <div className="space-y-3">
          <Button type="submit" className="w-full" disabled={enviando}>
            {enviando && <LoaderCircle className="animate-spin" aria-hidden="true" />}
            Ingresar
          </Button>
          <p className="text-center text-sm">
            <Link to="/recuperar" className="text-primary underline-offset-4 hover:underline">
              ¿Olvidó su contraseña?
            </Link>
          </p>
        </div>
      </form>

      <AlertDialog open={sesionActiva !== null} onOpenChange={(abierto) => !abierto && setSesionActiva(null)}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>Ya existe una sesión activa</AlertDialogTitle>
            <AlertDialogDescription>
              Su cuenta tiene una sesión abierta
              {sesionActiva?.fecha_ingreso && <> desde el {formatearFechaHora(sesionActiva.fecha_ingreso)}</>}
              {sesionActiva?.ip && <> (dirección {sesionActiva.ip})</>}. Solo se permite una sesión a la vez. ¿Desea
              cerrarla e ingresar desde aquí?
            </AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Cancelar</AlertDialogCancel>
            <AlertDialogAction onClick={cerrarOtraSesion}>Cerrar la otra sesión e ingresar</AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </div>
  )
}
