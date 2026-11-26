import { screen } from '@testing-library/react'
import { Route, Routes } from 'react-router'
import { describe, expect, it } from 'vitest'
import { RequireAuth } from '@/auth/RequireAuth'
import { RequireOpcion } from '@/auth/RequireOpcion'
import { renderizar, sesionFalsa, UbicacionActual } from '@/test/utilidades'

function rutasProtegidas() {
  return (
    <Routes>
      <Route path="/login" element={<UbicacionActual />} />
      <Route path="/" element={<UbicacionActual />} />
      <Route element={<RequireAuth />}>
        <Route
          path="/usuarios"
          element={
            <RequireOpcion ruta="/usuarios">
              <p>Pantalla de usuarios</p>
            </RequireOpcion>
          }
        />
      </Route>
    </Routes>
  )
}

describe('rutas protegidas', () => {
  it('sin sesión lleva al login', () => {
    renderizar(null, { sesion: sesionFalsa({ fase: 'anonimo' }), ruta: '/usuarios', rutas: rutasProtegidas() })

    expect(screen.getByTestId('ubicacion')).toHaveTextContent('/login')
  })

  it('mientras se verifica la sesión muestra la pantalla de carga', () => {
    renderizar(null, { sesion: sesionFalsa({ fase: 'cargando' }), ruta: '/usuarios', rutas: rutasProtegidas() })

    expect(screen.getByRole('status')).toHaveTextContent('Cargando')
  })

  it('muestra la pantalla si su ruta está en el menú del rol', () => {
    const sesion = sesionFalsa({ menu: [{ nombre: 'Usuarios', ruta: '/usuarios', icono: 'users', orden: 30 }] })

    renderizar(null, { sesion, ruta: '/usuarios', rutas: rutasProtegidas() })

    expect(screen.getByText('Pantalla de usuarios')).toBeInTheDocument()
  })

  it('si la ruta no está en el menú del rol, redirige al inicio', () => {
    const sesion = sesionFalsa({ menu: [{ nombre: 'Mis datos', ruta: '/mis-datos', icono: 'user-round', orden: 50 }] })

    renderizar(null, { sesion, ruta: '/usuarios', rutas: rutasProtegidas() })

    expect(screen.queryByText('Pantalla de usuarios')).not.toBeInTheDocument()
    expect(screen.getByTestId('ubicacion')).toHaveTextContent('/')
  })
})
