import path from 'node:path'
import { expect } from '@playwright/test'

export const CLAVE_USUARIOS = 'Usuario#2026'
export const SESION_ADMIN = path.join(import.meta.dirname, '.auth/admin.json')
export const SESION_COMUN = path.join(import.meta.dirname, '.auth/comun.json')

const URL_MAILPIT = process.env.E2E_MAILPIT ?? 'http://localhost:8025'
const CARPETA_CAPTURAS = path.resolve(import.meta.dirname, '../../docs/evidencias/capturas')

export async function ingresar(pagina, usuario, clave = CLAVE_USUARIOS) {
  await pagina.goto('/login')
  await pagina.getByLabel('Usuario o correo').fill(usuario)
  await pagina.getByLabel('Contraseña', { exact: true }).fill(clave)
  await pagina.getByRole('button', { name: 'Ingresar' }).click()
}

export async function ingresarHastaInicio(pagina, usuario, clave = CLAVE_USUARIOS) {
  await ingresar(pagina, usuario, clave)
  await expect(pagina).toHaveURL(/\/inicio$/)
  await expect(pagina.getByText(/Le damos la bienvenida/)).toBeVisible()
}

/**
 * Captura para docs/evidencias/capturas, solo si se pidió con CAPTURAS=1.
 */
export async function capturar(pagina, nombre) {
  if (!process.env.CAPTURAS) {
    return
  }

  // Deja terminar animaciones de diálogos y notificaciones
  await pagina.waitForTimeout(400)
  await pagina.screenshot({ path: path.join(CARPETA_CAPTURAS, `${nombre}.png`), fullPage: true })
}

/**
 * Último correo recibido por una dirección en Mailpit. El envío es diferido (después
 * de la respuesta HTTP), así que se reintenta unos segundos.
 */
export async function ultimoCorreoPara(peticion, direccion, despuesDe) {
  let mensaje = null

  await expect
    .poll(
      async () => {
        const respuesta = await peticion.get(`${URL_MAILPIT}/api/v1/search`, { params: { query: `to:"${direccion}"` } })
        const { messages: mensajes = [] } = await respuesta.json()
        mensaje = mensajes.find((m) => new Date(m.Created) >= despuesDe) ?? null
        return mensaje !== null
      },
      { timeout: 15_000 },
    )
    .toBe(true)

  const detalle = await peticion.get(`${URL_MAILPIT}/api/v1/message/${mensaje.ID}`)
  return detalle.json()
}

export function csv(filas) {
  const encabezado = 'identificacion;nombres;apellidos;fecha_nacimiento;usuario;contrasena'
  return Buffer.from([encabezado, ...filas.map((fila) => fila.join(';'))].join('\n') + '\n', 'utf-8')
}
