import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Route, Routes } from 'react-router'
import { describe, expect, it, vi } from 'vitest'
import { AppLayout } from '@/layouts/AppLayout'
import { renderizar, sesionFalsa } from '@/test/utilidades'

const MENU_ADMIN = [
  { nombre: 'Usuarios', ruta: '/usuarios', icono: 'users', orden: 30 },
  { nombre: 'Carga masiva', ruta: '/carga-masiva', icono: 'upload', orden: 40 },
]

function renderizarLayout(sesion) {
  return renderizar(null, {
    sesion,
    ruta: '/usuarios',
    rutas: (
      <Routes>
        <Route element={<AppLayout />}>
          <Route path="/usuarios" element={<h1>Usuarios</h1>} />
        </Route>
      </Routes>
    ),
  })
}

describe('layout con el menú del rol', () => {
  it('dibuja las opciones que llegan de la base de datos y marca la actual', () => {
    renderizarLayout(sesionFalsa({ menu: MENU_ADMIN }))

    const menu = within(screen.getByRole('navigation', { name: 'Menú principal' }))
    expect(menu.getByRole('link', { name: 'Usuarios' })).toHaveAttribute('aria-current', 'page')
    expect(menu.getByRole('link', { name: 'Carga masiva' })).toHaveAttribute('href', '/carga-masiva')
  })

  it('no muestra opciones que el rol no tiene', () => {
    renderizarLayout(sesionFalsa({ menu: [{ nombre: 'Mis datos', ruta: '/mis-datos', icono: 'user-round', orden: 50 }] }))

    const menu = within(screen.getByRole('navigation', { name: 'Menú principal' }))
    expect(menu.queryByRole('link', { name: 'Usuarios' })).not.toBeInTheDocument()
    expect(menu.getByRole('link', { name: 'Mis datos' })).toBeInTheDocument()
  })

  it('cierra la sesión desde el menú de usuario después de confirmar', async () => {
    const salir = vi.fn()
    const interaccion = userEvent.setup()
    renderizarLayout(sesionFalsa({ menu: MENU_ADMIN, salir }))

    await interaccion.click(screen.getByRole('button', { name: 'Admin2026, menú de usuario' }))
    await interaccion.click(await screen.findByRole('menuitem', { name: 'Cerrar sesión' }))
    expect(salir).not.toHaveBeenCalled()

    const dialogo = within(await screen.findByRole('alertdialog', { name: 'Cerrar sesión' }))
    await interaccion.click(dialogo.getByRole('button', { name: 'Cerrar sesión' }))

    expect(salir).toHaveBeenCalled()
  })
})
