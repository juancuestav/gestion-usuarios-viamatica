import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it } from 'vitest'
import { RestablecerPassword } from '@/pages/auth/RestablecerPassword'
import { renderizar, sesionFalsa } from '@/test/utilidades'

const sinSesion = sesionFalsa({ fase: 'anonimo' })

describe('restablecer contraseña', () => {
  it('sin token en el enlace ofrece solicitar uno nuevo', () => {
    renderizar(<RestablecerPassword />, { sesion: sinSesion, ruta: '/restablecer' })

    expect(screen.getByText('El enlace de recuperación no es válido. Solicite uno nuevo.')).toBeInTheDocument()
    expect(screen.getByRole('link', { name: 'Solicitar un nuevo enlace' })).toHaveAttribute('href', '/recuperar')
  })

  it('en el registro pide la contraseña con el título de completar registro', () => {
    renderizar(<RestablecerPassword registro />, { sesion: sinSesion, ruta: '/completar-registro?token=abc' })

    expect(screen.getByRole('heading', { name: 'Completar registro' })).toBeInTheDocument()
    expect(screen.getByLabelText('Contraseña')).toBeInTheDocument()
    expect(screen.getByLabelText('Confirmar contraseña')).toBeInTheDocument()
  })

  it('exige las reglas de la contraseña y que la confirmación coincida', async () => {
    const usuario = userEvent.setup()
    renderizar(<RestablecerPassword />, { sesion: sinSesion, ruta: '/restablecer?token=abc' })

    await usuario.type(screen.getByLabelText('Nueva contraseña'), 'Nueva#Clave2026')
    await usuario.type(screen.getByLabelText('Confirmar contraseña'), 'Otra#Clave2026')
    await usuario.click(screen.getByRole('button', { name: 'Guardar contraseña' }))

    expect(await screen.findByText('La confirmación de contraseña no coincide.')).toBeInTheDocument()
  })

  it('marca los requisitos de la contraseña mientras se escribe', async () => {
    const usuario = userEvent.setup()
    renderizar(<RestablecerPassword />, { sesion: sinSesion, ruta: '/restablecer?token=abc' })

    await usuario.type(screen.getByLabelText('Nueva contraseña'), 'Abcdefgh')

    const requisitos = screen.getByRole('list', { name: 'Requisitos de la contraseña' })
    expect(requisitos).toHaveTextContent('Al menos 8 caracteres: cumple')
    expect(requisitos).toHaveTextContent('Al menos un signo, por ejemplo # $ % & *: pendiente')
  })
})
