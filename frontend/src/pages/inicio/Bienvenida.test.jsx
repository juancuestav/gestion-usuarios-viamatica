import { screen, within } from '@testing-library/react'
import { describe, expect, it, vi } from 'vitest'
import { Bienvenida } from '@/pages/inicio/Bienvenida'
import { renderizar, respuestaJson } from '@/test/utilidades'

const USUARIO = {
  id: 7,
  user_name: 'JPiguave01',
  mail: 'jpiguavel@mail.com',
  status: 'ACTIVO',
  es_administrador: false,
  persona: { nombres: 'Juan Alberto', apellidos: 'Piguave Loor', identificacion: '1203574901' },
}

function simularBienvenida(cambios = {}) {
  return vi.spyOn(globalThis, 'fetch').mockReturnValue(
    respuestaJson(200, {
      data: {
        usuario: USUARIO,
        sesion_actual: { fecha_ingreso: '2026-11-25T14:00:00+00:00', expira_en: '2026-11-25T14:30:00+00:00', ip: '10.0.0.5' },
        ultima_sesion: {
          fecha_ingreso: '2026-11-24T13:00:00+00:00',
          fecha_cierre: '2026-11-24T13:40:00+00:00',
          motivo_cierre: 'EXPIRADA',
          ip: '10.0.0.4',
        },
        intentos_fallidos: {
          desde_ultima_sesion: 2,
          recientes: [
            { fecha: '2026-11-25T11:00:00+00:00', ip: '10.0.0.9', resultado: 'CUENTA_BLOQUEADA' },
            { fecha: '2026-11-25T10:59:00+00:00', ip: '10.0.0.9', resultado: 'CREDENCIALES_INVALIDAS' },
          ],
        },
        ...cambios,
      },
    }),
  )
}

describe('pantalla de bienvenida', () => {
  it('muestra los datos del usuario, la última sesión y los intentos fallidos', async () => {
    simularBienvenida()

    renderizar(<Bienvenida />)

    expect(await screen.findByText('Le damos la bienvenida, Juan Alberto.')).toBeInTheDocument()
    expect(screen.getByText('jpiguavel@mail.com')).toBeInTheDocument()
    expect(screen.getByText('Expiró por tiempo')).toBeInTheDocument()
    expect(screen.getByText(/intentos fallidos desde su ingreso anterior/)).toHaveTextContent('2 intentos fallidos')

    const tabla = screen.getByRole('table', { name: 'Últimos intentos registrados' })
    expect(within(tabla).getAllByRole('row')).toHaveLength(3)
    expect(within(tabla).getByText('Cuenta bloqueada')).toBeInTheDocument()
  })

  it('en el primer ingreso lo indica y no muestra la tabla de intentos', async () => {
    simularBienvenida({ ultima_sesion: null, intentos_fallidos: { desde_ultima_sesion: 0, recientes: [] } })

    renderizar(<Bienvenida />)

    expect(await screen.findByText('Este es su primer ingreso al sistema.')).toBeInTheDocument()
    expect(screen.getByText(/intentos fallidos registrados/)).toHaveTextContent('0 intentos fallidos')
    expect(screen.queryByRole('table')).not.toBeInTheDocument()
  })

  it('si la consulta falla ofrece reintentar', async () => {
    vi.spyOn(globalThis, 'fetch').mockReturnValue(
      respuestaJson(500, { mensaje: 'Ocurrió un error interno.', codigo: 'ERROR_INTERNO', referencia: 'abc' }),
    )

    renderizar(<Bienvenida />)

    expect(await screen.findByRole('button', { name: 'Reintentar' })).toBeInTheDocument()
  })
})
