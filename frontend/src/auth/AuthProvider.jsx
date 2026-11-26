import { useCallback, useEffect, useMemo, useRef, useState } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import { useNavigate } from 'react-router'
import { alPerderSesion } from '@/api/cliente'
import { cerrarSesion, iniciarSesion, obtenerMenu, obtenerSesion } from '@/api/autenticacion'
import { ContextoAuth } from '@/auth/contexto'

const ANONIMO = { fase: 'anonimo', usuario: null, sesion: null, menu: [] }

/**
 * Estado de la sesión: usuario, datos de la sesión y menú (que llega de la base
 * de datos según el rol). La cookie de sesión es HttpOnly, así que al abrir la
 * aplicación se pregunta al servidor si hay una sesión vigente.
 */
export function AuthProvider({ children }) {
  const navegar = useNavigate()
  const consultas = useQueryClient()
  const [estado, setEstado] = useState({ ...ANONIMO, fase: 'cargando' })
  const fase = useRef('cargando')

  const establecer = useCallback((nuevo) => {
    fase.current = nuevo.fase
    setEstado(nuevo)
  }, [])

  const limpiar = useCallback(
    (motivo = null) => {
      consultas.clear()
      establecer({ ...ANONIMO, motivo })
    },
    [consultas, establecer],
  )

  useEffect(() => {
    // Un 401 aquí solo significa que no hay sesión: el menú se pide únicamente si la hay
    obtenerSesion()
      .then(async ({ data }) => {
        const { data: menu } = await obtenerMenu()
        establecer({ fase: 'autenticado', usuario: data.usuario, sesion: data.sesion, menu })
      })
      .catch(() => establecer(ANONIMO))
  }, [establecer])

  // Sesión expirada, revocada o reemplazada: RequireAuth lleva al login con el
  // motivo. No se navega desde aquí: dos redirecciones simultáneas competirían y
  // el login podría perder el motivo.
  useEffect(() => {
    alPerderSesion((error) => {
      if (fase.current === 'autenticado') {
        limpiar(error.codigo)
      }
    })
  }, [limpiar])

  const ingresar = useCallback(
    async (credenciales) => {
      const { data } = await iniciarSesion(credenciales)
      const { data: menu } = await obtenerMenu()
      establecer({ fase: 'autenticado', usuario: data.usuario, sesion: data.sesion, menu })
    },
    [establecer],
  )

  const salir = useCallback(async () => {
    try {
      await cerrarSesion()
    } finally {
      limpiar()
      navegar('/login', { replace: true })
    }
  }, [limpiar, navegar])

  const actualizarUsuario = useCallback((usuario) => {
    setEstado((actual) => ({ ...actual, usuario: { ...actual.usuario, ...usuario } }))
  }, [])

  const valor = useMemo(
    () => ({ ...estado, ingresar, salir, actualizarUsuario }),
    [estado, ingresar, salir, actualizarUsuario],
  )

  return <ContextoAuth.Provider value={valor}>{children}</ContextoAuth.Provider>
}
