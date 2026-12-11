import { api } from '@/api/cliente'

export const listarUsuarios = (parametros, signal) => api('/usuarios', { parametros, signal })

export const obtenerUsuario = (id, signal) => api(`/usuarios/${id}`, { signal })

export const crearUsuario = (datos) => api('/usuarios', { metodo: 'POST', cuerpo: datos })

export const actualizarUsuario = (id, datos) => api(`/usuarios/${id}`, { metodo: 'PATCH', cuerpo: datos })

export const eliminarUsuario = (id) => api(`/usuarios/${id}`, { metodo: 'DELETE' })

export const desbloquearUsuario = (id) => api(`/usuarios/${id}/desbloquear`, { metodo: 'POST' })

export const revocarSesionDe = (id) => api(`/usuarios/${id}/revocar-sesion`, { metodo: 'POST' })

export const generarEnlaceRegistro = (id) => api(`/usuarios/${id}/enlace-registro`, { metodo: 'POST' })
