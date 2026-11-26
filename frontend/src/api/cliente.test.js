import { describe, expect, it, vi } from 'vitest'
import { alPerderSesion, api, ApiError } from '@/api/cliente'
import { respuestaJson } from '@/test/utilidades'

describe('cliente de la API', () => {
  it('envía la cookie de sesión y la cabecera AJAX, y devuelve el cuerpo', async () => {
    const fetch = vi.spyOn(globalThis, 'fetch').mockReturnValue(respuestaJson(200, { data: { id: 1 } }))

    const datos = await api('/usuarios', { parametros: { buscar: 'piguave', estado: '' } })

    expect(datos).toEqual({ data: { id: 1 } })
    const [url, opciones] = fetch.mock.calls[0]
    expect(url.toString()).toBe('http://localhost:3000/api/v1/usuarios?buscar=piguave')
    expect(opciones.credentials).toBe('include')
    expect(opciones.headers['X-Requested-With']).toBe('XMLHttpRequest')
  })

  it('convierte una respuesta de error en ApiError con el código y los errores por campo', async () => {
    vi.spyOn(globalThis, 'fetch').mockReturnValue(
      respuestaJson(422, {
        mensaje: 'Los datos enviados no son válidos.',
        codigo: 'VALIDACION',
        errores: { user_name: ['El usuario ya está registrado.'] },
        referencia: 'abc',
      }),
    )

    const error = await api('/usuarios', { metodo: 'POST', cuerpo: {} }).catch((e) => e)

    expect(error).toBeInstanceOf(ApiError)
    expect(error.status).toBe(422)
    expect(error.codigo).toBe('VALIDACION')
    expect(error.errores.user_name).toEqual(['El usuario ya está registrado.'])
  })

  it('avisa cuando la sesión expira, pero no ante credenciales inválidas', async () => {
    const manejador = vi.fn()
    alPerderSesion(manejador)

    vi.spyOn(globalThis, 'fetch').mockReturnValueOnce(
      respuestaJson(401, { mensaje: 'Usuario, correo o contraseña incorrectos.', codigo: 'CREDENCIALES_INVALIDAS' }),
    )
    await api('/auth/login', { metodo: 'POST', cuerpo: {} }).catch(() => {})
    expect(manejador).not.toHaveBeenCalled()

    vi.spyOn(globalThis, 'fetch').mockReturnValueOnce(
      respuestaJson(401, { mensaje: 'Su sesión expiró. Ingrese nuevamente.', codigo: 'SESION_EXPIRADA' }),
    )
    await api('/usuarios').catch(() => {})
    expect(manejador).toHaveBeenCalledWith(expect.objectContaining({ codigo: 'SESION_EXPIRADA' }))
  })

  it('informa un error de conexión con un mensaje entendible', async () => {
    vi.spyOn(globalThis, 'fetch').mockRejectedValue(new TypeError('Failed to fetch'))

    const error = await api('/menu').catch((e) => e)

    expect(error.codigo).toBe('SIN_CONEXION')
    expect(error.message).toMatch(/No se pudo conectar/)
  })

  it('devuelve null en las respuestas sin contenido', async () => {
    vi.spyOn(globalThis, 'fetch').mockReturnValue(Promise.resolve(new Response(null, { status: 204 })))

    expect(await api('/auth/logout', { metodo: 'POST' })).toBeNull()
  })
})
