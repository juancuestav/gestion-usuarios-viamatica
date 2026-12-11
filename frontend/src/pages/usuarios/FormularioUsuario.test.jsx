import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { FormularioUsuario } from '@/pages/usuarios/FormularioUsuario'
import { renderizar, respuestaJson } from '@/test/utilidades'

const EXISTENTE = {
  id: 7,
  user_name: 'JPiguave01',
  mail: 'jpiguavel@mail.com',
  persona: { nombres: 'Juan', apellidos: 'Piguave Loor', identificacion: '1203574901', fecha_nacimiento: '1990-05-14' },
}

function renderizarFormulario(props) {
  const onGuardado = vi.fn()
  renderizar(
    <>
      <FormularioUsuario id="f" onGuardado={onGuardado} {...props} />
      <button type="submit" form="f">
        Enviar
      </button>
    </>,
  )
  return { onGuardado, interaccion: userEvent.setup() }
}

describe('formulario de usuario', () => {
  it('al crear aplica las reglas del enunciado y no pide el usuario ni la contraseña', async () => {
    const { interaccion } = renderizarFormulario({ modo: 'crear' })

    expect(screen.queryByLabelText('Usuario')).not.toBeInTheDocument()
    expect(screen.queryByLabelText('Contraseña')).not.toBeInTheDocument()

    await interaccion.type(screen.getByLabelText('Nombres'), 'Juan Alberto')
    await interaccion.type(screen.getByLabelText('Apellidos'), 'Piguave Loor')
    await interaccion.type(screen.getByLabelText('Identificación'), '0912222234')
    await interaccion.click(screen.getByRole('button', { name: 'Enviar' }))

    expect(await screen.findByText('La identificación no puede tener cuatro dígitos iguales consecutivos.')).toBeInTheDocument()
    expect(screen.getByText('Ingrese una fecha de nacimiento válida.')).toBeInTheDocument()
  })

  it('al crear entrega el enlace de registro que devuelve la API', async () => {
    vi.spyOn(globalThis, 'fetch').mockReturnValue(
      respuestaJson(201, { data: EXISTENTE, enlace_registro: 'http://localhost/completar-registro?token=abc' }),
    )
    const { onGuardado, interaccion } = renderizarFormulario({ modo: 'crear' })

    await interaccion.type(screen.getByLabelText('Nombres'), 'Juan')
    await interaccion.type(screen.getByLabelText('Apellidos'), 'Piguave Loor')
    await interaccion.type(screen.getByLabelText('Identificación'), '1203574901')
    await interaccion.type(screen.getByLabelText('Fecha de nacimiento'), '1990-05-14')
    await interaccion.click(screen.getByRole('button', { name: 'Enviar' }))

    await waitFor(() => expect(onGuardado).toHaveBeenCalled())
    expect(onGuardado.mock.calls[0][2]).toBe('http://localhost/completar-registro?token=abc')
  })

  it('muestra en cada campo los errores que devuelve el servidor', async () => {
    vi.spyOn(globalThis, 'fetch').mockReturnValue(
      respuestaJson(422, {
        mensaje: 'Los datos enviados no son válidos.',
        codigo: 'VALIDACION',
        errores: { identificacion: ['La identificación ya está registrada.'] },
      }),
    )
    const { interaccion } = renderizarFormulario({ modo: 'editar', usuario: EXISTENTE })

    await interaccion.click(screen.getByRole('button', { name: 'Enviar' }))

    expect(await screen.findByText('La identificación ya está registrada.')).toBeInTheDocument()
    expect(screen.getByLabelText('Identificación')).toHaveAttribute('aria-invalid', 'true')
  })

  it('en sus propios datos solo envía los campos permitidos y omite la contraseña vacía', async () => {
    const fetch = vi.spyOn(globalThis, 'fetch').mockReturnValue(respuestaJson(200, { data: EXISTENTE }))
    const { onGuardado, interaccion } = renderizarFormulario({ modo: 'propio', usuario: EXISTENTE })

    expect(screen.queryByLabelText('Identificación')).not.toBeInTheDocument()
    expect(screen.queryByLabelText('Usuario')).not.toBeInTheDocument()

    await interaccion.clear(screen.getByLabelText('Nombres'))
    await interaccion.type(screen.getByLabelText('Nombres'), 'Juan Alberto')
    await interaccion.click(screen.getByRole('button', { name: 'Enviar' }))

    await waitFor(() => expect(onGuardado).toHaveBeenCalled())
    expect(JSON.parse(fetch.mock.calls[0][1].body)).toEqual({
      nombres: 'Juan Alberto',
      apellidos: 'Piguave Loor',
      fecha_nacimiento: '1990-05-14',
    })
  })

  it('para cambiar su contraseña pide la actual', async () => {
    const { interaccion } = renderizarFormulario({ modo: 'propio', usuario: EXISTENTE })

    await interaccion.type(screen.getByLabelText('Nueva contraseña'), 'Nueva#Clave2026')
    await interaccion.type(screen.getByLabelText('Confirmar contraseña'), 'Nueva#Clave2026')
    await interaccion.click(screen.getByRole('button', { name: 'Enviar' }))

    expect(await screen.findByText('Ingrese su contraseña actual para cambiarla.')).toBeInTheDocument()
  })
})
