import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import { MemoryRouter, Route, Routes, useLocation } from 'react-router'
import { vi } from 'vitest'
import { ContextoAuth } from '@/auth/contexto'
import { TooltipProvider } from '@/components/ui/tooltip'

export function sesionFalsa(cambios = {}) {
  return {
    fase: 'autenticado',
    usuario: { id: 1, user_name: 'Admin2026', mail: 'gmoraa@mail.com', roles: ['ADMINISTRADOR'], es_administrador: true },
    sesion: { fecha_ingreso: '2026-11-25T13:00:00+00:00', expira_en: '2026-11-25T13:30:00+00:00' },
    menu: [],
    ingresar: vi.fn(),
    salir: vi.fn(),
    actualizarUsuario: vi.fn(),
    ...cambios,
  }
}

/**
 * Muestra la ruta actual para verificar redirecciones.
 */
export function UbicacionActual() {
  const ubicacion = useLocation()

  return <output data-testid="ubicacion">{ubicacion.pathname}</output>
}

export function renderizar(elemento, { sesion = sesionFalsa(), ruta = '/', rutas = null } = {}) {
  const consultas = new QueryClient({ defaultOptions: { queries: { retry: false } } })

  return render(
    <QueryClientProvider client={consultas}>
      <ContextoAuth.Provider value={sesion}>
        <TooltipProvider>
          <MemoryRouter initialEntries={[ruta]}>
            {rutas ?? (
              <Routes>
                <Route path="*" element={elemento} />
              </Routes>
            )}
          </MemoryRouter>
        </TooltipProvider>
      </ContextoAuth.Provider>
    </QueryClientProvider>,
  )
}

export function respuestaJson(status, cuerpo) {
  return Promise.resolve(new Response(cuerpo === null ? null : JSON.stringify(cuerpo), {
    status,
    headers: { 'Content-Type': 'application/json' },
  }))
}
