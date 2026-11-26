const BASE = '/api/v1'

/**
 * Error con el formato común de la API: { mensaje, codigo, errores?, datos?, referencia }.
 */
export class ApiError extends Error {
  constructor(status, cuerpo) {
    super(cuerpo?.mensaje ?? 'No se pudo completar la solicitud.')
    this.name = 'ApiError'
    this.status = status
    this.codigo = cuerpo?.codigo ?? null
    this.errores = cuerpo?.errores ?? {}
    this.datos = cuerpo?.datos ?? null
    this.referencia = cuerpo?.referencia ?? null
  }
}

// Respuestas 401 que significan que la sesión ya no es válida
const CODIGOS_DE_SESION = new Set(['NO_AUTENTICADO', 'SESION_EXPIRADA', 'SESION_REVOCADA', 'SESION_REEMPLAZADA'])

let alPerderLaSesion = () => {}

/**
 * Registra quién se encarga de una sesión perdida (el AuthProvider).
 */
export function alPerderSesion(manejador) {
  alPerderLaSesion = manejador
}

/**
 * La cookie de sesión es HttpOnly: viaja sola con credentials: 'include' y el
 * código no puede leerla. X-Requested-With es obligatoria para modificar datos.
 */
export async function api(ruta, { metodo = 'GET', cuerpo, parametros, signal } = {}) {
  const url = new URL(`${BASE}${ruta}`, window.location.origin)

  Object.entries(parametros ?? {}).forEach(([clave, valor]) => {
    if (valor !== undefined && valor !== null && valor !== '') {
      url.searchParams.set(clave, valor)
    }
  })

  const esArchivo = cuerpo instanceof FormData
  let respuesta

  try {
    respuesta = await fetch(url, {
      method: metodo,
      credentials: 'include',
      signal,
      headers: {
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(cuerpo && !esArchivo ? { 'Content-Type': 'application/json' } : {}),
      },
      body: esArchivo ? cuerpo : cuerpo ? JSON.stringify(cuerpo) : undefined,
    })
  } catch (error) {
    if (error.name === 'AbortError') {
      throw error
    }

    throw new ApiError(0, {
      mensaje: 'No se pudo conectar con el servidor. Verifique su conexión e intente nuevamente.',
      codigo: 'SIN_CONEXION',
    })
  }

  if (respuesta.status === 204) {
    return null
  }

  const datos = await respuesta.json().catch(() => null)

  if (!respuesta.ok) {
    const error = new ApiError(respuesta.status, datos)

    if (respuesta.status === 401 && CODIGOS_DE_SESION.has(error.codigo)) {
      alPerderLaSesion(error)
    }

    throw error
  }

  return datos
}
