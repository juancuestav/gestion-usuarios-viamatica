import { lazy } from 'react'

const cargar = (importar, nombre) => lazy(() => importar().then((modulo) => ({ default: modulo[nombre] })))

/**
 * Pantalla que dibuja cada opción del menú. El menú llega de la base de datos
 * según el rol; aquí solo se asocia cada ruta con su componente. Cada pantalla
 * se descarga recién cuando se abre.
 */
export const PANTALLAS = {
  '/inicio': cargar(() => import('@/pages/inicio/Bienvenida'), 'Bienvenida'),
  '/dashboard': cargar(() => import('@/pages/dashboard/Dashboard'), 'Dashboard'),
  '/usuarios': cargar(() => import('@/pages/usuarios/Usuarios'), 'Usuarios'),
  '/carga-masiva': cargar(() => import('@/pages/carga-masiva/CargaMasiva'), 'CargaMasiva'),
  '/mis-datos': cargar(() => import('@/pages/usuarios/MisDatos'), 'MisDatos'),
}
