import { screen, within } from '@testing-library/react'
import { describe, expect, it, vi } from 'vitest'
import { Dashboard } from '@/pages/dashboard/Dashboard'
import { renderizar, respuestaJson } from '@/test/utilidades'

function simularDashboard(cambios = {}) {
  return vi.spyOn(globalThis, 'fetch').mockReturnValue(
    respuestaJson(200, {
      data: {
        periodos: { hoy_desde: '2026-11-25T05:00:00+00:00', semana_desde: '2026-11-19T05:00:00+00:00' },
        cuentas: { total: 1250, activas: 1240, bloqueadas: 10, eliminadas: 3 },
        sesiones: { activas: 4, hoy: 18, semana: 96 },
        intentos_fallidos: { hoy: 2, semana: 11 },
        ...cambios,
      },
    }),
  )
}

function valorDe(grupo, etiqueta) {
  const seccion = screen.getByRole('heading', { name: grupo }).closest('[data-slot="card"]')
  const termino = within(seccion).getByText(etiqueta, { selector: 'dt' })
  return termino.nextElementSibling.textContent
}

describe('dashboard', () => {
  it('muestra los indicadores calculados por el servidor', async () => {
    simularDashboard()

    renderizar(<Dashboard />)

    await screen.findByRole('heading', { name: 'Cuentas' })
    expect(valorDe('Cuentas', 'Total')).toBe('1.250')
    expect(valorDe('Cuentas', 'Bloqueadas')).toBe('10')
    expect(valorDe('Sesiones', 'Activas ahora')).toBe('4')
    expect(valorDe('Intentos fallidos', 'Últimos 7 días')).toBe('11')
    expect(screen.getByText(/Los últimos 7 días cuentan desde el 19 nov 2026/)).toBeInTheDocument()
  })

  it('enlaza las cuentas bloqueadas con el listado filtrado solo si hay alguna', async () => {
    simularDashboard()
    renderizar(<Dashboard />)

    expect(await screen.findByRole('link', { name: 'Ver cuentas bloqueadas' })).toHaveAttribute(
      'href',
      '/usuarios?estado=BLOQUEADO',
    )
  })

  it('sin cuentas bloqueadas no muestra el enlace', async () => {
    simularDashboard({ cuentas: { total: 5, activas: 5, bloqueadas: 0, eliminadas: 0 } })
    renderizar(<Dashboard />)

    await screen.findByRole('heading', { name: 'Cuentas' })
    expect(screen.queryByRole('link', { name: 'Ver cuentas bloqueadas' })).not.toBeInTheDocument()
  })
})
