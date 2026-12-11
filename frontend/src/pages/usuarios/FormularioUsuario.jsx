import { useState } from 'react'
import { zodResolver } from '@hookform/resolvers/zod'
import { useForm, useWatch } from 'react-hook-form'
import { actualizarUsuario, crearUsuario } from '@/api/usuarios'
import { CampoFormulario } from '@/components/CampoFormulario'
import { CampoPassword } from '@/components/CampoPassword'
import { ReglasPassword } from '@/components/ReglasPassword'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { FieldGroup, FieldLegend, FieldSet } from '@/components/ui/field'
import { Input } from '@/components/ui/input'
import { aplicarErroresDelServidor } from '@/lib/errores'
import { esquemaUsuario } from '@/lib/validaciones'

const CAMPOS_POR_MODO = {
  crear: ['nombres', 'apellidos', 'identificacion', 'fecha_nacimiento'],
  editar: ['nombres', 'apellidos', 'identificacion', 'fecha_nacimiento', 'user_name', 'password', 'password_confirmation'],
  propio: ['nombres', 'apellidos', 'fecha_nacimiento', 'password_actual', 'password', 'password_confirmation'],
}

/**
 * Formulario del usuario en tres modos:
 * - crear: alta de un usuario común (administrador). El usuario y el correo los genera la API, y la
 *   contraseña la define el usuario con el enlace de registro que devuelve.
 * - editar: un administrador sobre un usuario común.
 * - propio: el usuario sobre su propia cuenta (datos personales y contraseña).
 *
 * Solo envía los campos que el modo permite; la API aplica la misma lista blanca.
 */
export function FormularioUsuario({ id, modo, usuario, onGuardado, onEnviando }) {
  const [errorGeneral, setErrorGeneral] = useState(null)
  const campos = CAMPOS_POR_MODO[modo]

  const { register, handleSubmit, control, setError, formState } = useForm({
    resolver: zodResolver(esquemaUsuario(modo)),
    defaultValues: {
      nombres: usuario?.persona?.nombres ?? '',
      apellidos: usuario?.persona?.apellidos ?? '',
      identificacion: usuario?.persona?.identificacion ?? '',
      fecha_nacimiento: usuario?.persona?.fecha_nacimiento ?? '',
      user_name: usuario?.user_name ?? '',
      password_actual: '',
      password: '',
      password_confirmation: '',
    },
  })
  const errores = formState.errors
  const password = useWatch({ control, name: 'password' })

  async function enviar(datos) {
    setErrorGeneral(null)
    onEnviando?.(true)

    const carga = Object.fromEntries(campos.map((campo) => [campo, datos[campo]]))
    if (modo !== 'crear' && carga.password === '') {
      delete carga.password
      delete carga.password_confirmation
      delete carga.password_actual
    }

    try {
      const respuesta = modo === 'crear' ? await crearUsuario(carga) : await actualizarUsuario(usuario.id, carga)
      onGuardado(respuesta.data, carga, respuesta.enlace_registro)
    } catch (e) {
      if (!aplicarErroresDelServidor(e, setError, campos)) {
        setErrorGeneral(e.message)
      }
    } finally {
      onEnviando?.(false)
    }
  }

  const campo = (nombre, etiqueta, control, extra = {}) => (
    <CampoFormulario id={`${id}-${nombre}`} etiqueta={etiqueta} error={errores[nombre]?.message} {...extra}>
      {(aria) => control({ ...aria, ...register(nombre) })}
    </CampoFormulario>
  )

  return (
    <form id={id} onSubmit={handleSubmit(enviar)} noValidate className="space-y-6">
      {errorGeneral && (
        <Alert variant="destructive">
          <AlertDescription>{errorGeneral}</AlertDescription>
        </Alert>
      )}

      <FieldGroup className="grid gap-5 sm:grid-cols-2">
        {campo('nombres', 'Nombres', (props) => <Input {...props} autoComplete="given-name" />)}
        {campo('apellidos', 'Apellidos', (props) => <Input {...props} autoComplete="family-name" />)}
        {modo !== 'propio' &&
          campo('identificacion', 'Identificación', (props) => (
            <Input {...props} inputMode="numeric" maxLength={10} className="font-mono" />
          ))}
        {campo('fecha_nacimiento', 'Fecha de nacimiento', (props) => <Input {...props} type="date" />)}
        {modo === 'editar' && (
          <div className="sm:col-span-2">
            {campo('user_name', 'Usuario', (props) => <Input {...props} autoComplete="off" />, {
              descripcion: 'Entre 8 y 20 letras o números, con al menos una mayúscula y un número.',
            })}
          </div>
        )}
      </FieldGroup>

      {modo !== 'crear' && (
        <FieldSet>
          <FieldLegend variant="label">Cambiar contraseña (opcional)</FieldLegend>
          <FieldGroup className="grid gap-5 sm:grid-cols-2">
            {modo === 'propio' && (
              <div className="sm:col-span-2 sm:max-w-[calc(50%-0.625rem)]">
                {campo('password_actual', 'Contraseña actual', (props) => (
                  <CampoPassword {...props} autoComplete="current-password" />
                ))}
              </div>
            )}
            {campo('password', 'Nueva contraseña', (props) => (
              <CampoPassword {...props} autoComplete="new-password" />
            ), { descripcion: <ReglasPassword valor={password} /> })}
            {campo('password_confirmation', 'Confirmar contraseña', (props) => (
              <CampoPassword {...props} autoComplete="new-password" />
            ))}
          </FieldGroup>
        </FieldSet>
      )}
    </form>
  )
}
