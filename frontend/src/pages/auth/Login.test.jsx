import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { ApiError } from '@/api/cliente'
import { Login } from '@/pages/auth/Login'
import { renderizar, sesionFalsa } from '@/test/utilidades'

function renderizarLogin({ ingresar = vi.fn(), estado } = {}) {
  const sesion = sesionFalsa({ fase: 'anonimo', ingresar })
  const resultado = renderizar(<Login />, { sesion, ruta: { pathname: '/login', state: estado } })

  return { ...resultado, ingresar, usuario: userEvent.setup() }
}

async function completar(usuario) {
  await usuario.type(screen.getByLabelText('Usuario o correo'), 'JPiguave01')
  await usuario.type(screen.getByLabelText('Contraseña'), 'Clave#2026')
  await usuario.click(screen.getByRole('button', { name: 'Ingresar' }))
}

describe('pantalla de ingreso', () => {
  it('valida que los campos estén completos antes de enviar', async () => {
    const { usuario, ingresar } = renderizarLogin()

    await usuario.click(screen.getByRole('button', { name: 'Ingresar' }))

    expect(await screen.findByText('Ingrese su usuario o correo.')).toBeInTheDocument()
    expect(screen.getByText('Ingrese su contraseña.')).toBeInTheDocument()
    expect(ingresar).not.toHaveBeenCalled()
  })

  it('muestra el mensaje del servidor ante credenciales inválidas', async () => {
    const ingresar = vi.fn().mockRejectedValue(
      new ApiError(401, { mensaje: 'Usuario, correo o contraseña incorrectos.', codigo: 'CREDENCIALES_INVALIDAS' }),
    )
    const { usuario } = renderizarLogin({ ingresar })

    await completar(usuario)

    expect(await screen.findByText('Usuario, correo o contraseña incorrectos.')).toBeInTheDocument()
  })

  it('informa la cuenta bloqueada', async () => {
    const ingresar = vi.fn().mockRejectedValue(
      new ApiError(423, {
        mensaje: 'Su cuenta está bloqueada por intentos fallidos. Comuníquese con un administrador.',
        codigo: 'CUENTA_BLOQUEADA',
      }),
    )
    const { usuario } = renderizarLogin({ ingresar })

    await completar(usuario)

    expect(await screen.findByText(/Su cuenta está bloqueada/)).toBeInTheDocument()
  })

  it('con una sesión activa ofrece cerrarla y vuelve a ingresar forzando', async () => {
    const ingresar = vi
      .fn()
      .mockRejectedValueOnce(
        new ApiError(409, {
          mensaje: 'Ya existe una sesión activa para esta cuenta.',
          codigo: 'SESION_ACTIVA',
          datos: { sesion: { fecha_ingreso: '2026-11-25T18:40:00+00:00', ip: '192.168.1.10' } },
        }),
      )
      .mockResolvedValueOnce(undefined)
    const { usuario } = renderizarLogin({ ingresar })

    await completar(usuario)

    expect(await screen.findByRole('alertdialog')).toHaveTextContent('192.168.1.10')
    await usuario.click(screen.getByRole('button', { name: 'Cerrar la otra sesión e ingresar' }))

    await waitFor(() =>
      expect(ingresar).toHaveBeenLastCalledWith({ identificador: 'JPiguave01', password: 'Clave#2026', forzar: true }),
    )
  })

  it('explica por qué volvió al ingreso cuando la sesión expiró', () => {
    renderizarLogin({ estado: { motivo: 'SESION_EXPIRADA' } })

    expect(screen.getByText('Su sesión expiró. Ingrese nuevamente.')).toBeInTheDocument()
  })

  it('explica cuando la sesión fue reemplazada desde otro dispositivo', () => {
    renderizarLogin({ estado: { motivo: 'SESION_REEMPLAZADA' } })

    expect(screen.getByText(/se inició sesión desde otro navegador o dispositivo/)).toBeInTheDocument()
  })
})
