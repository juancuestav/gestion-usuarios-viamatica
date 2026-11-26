import { Navigate, Route, Routes } from 'react-router'
import { RequireAuth } from '@/auth/RequireAuth'
import { RequireOpcion } from '@/auth/RequireOpcion'
import { RutaInicial } from '@/auth/RutaInicial'
import { AppLayout } from '@/layouts/AppLayout'
import { AuthLayout } from '@/layouts/AuthLayout'
import { Login } from '@/pages/auth/Login'
import { PANTALLAS } from '@/rutas'

export default function App() {
  return (
    <Routes>
      <Route element={<AuthLayout />}>
        <Route path="/login" element={<Login />} />
      </Route>

      <Route element={<RequireAuth />}>
        <Route element={<AppLayout />}>
          <Route index element={<RutaInicial />} />
          {Object.entries(PANTALLAS).map(([ruta, Pantalla]) => (
            <Route
              key={ruta}
              path={ruta}
              element={
                <RequireOpcion ruta={ruta}>
                  <Pantalla />
                </RequireOpcion>
              }
            />
          ))}
        </Route>
      </Route>

      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  )
}
