import { api } from '@/api/cliente'

export const obtenerSesion = () => api('/auth/sesion')

export const iniciarSesion = ({ identificador, password, forzar = false }) =>
  api('/auth/login', { metodo: 'POST', cuerpo: { identificador, password, forzar } })

export const cerrarSesion = () => api('/auth/logout', { metodo: 'POST' })

export const obtenerMenu = () => api('/menu')

export const solicitarRecuperacion = ({ identificador }) =>
  api('/auth/recuperar', { metodo: 'POST', cuerpo: { identificador } })

export const restablecerPassword = ({ token, password, password_confirmation }) =>
  api('/auth/restablecer', { metodo: 'POST', cuerpo: { token, password, password_confirmation } })
