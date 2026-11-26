import { expect, test } from '@playwright/test'
import { capturar, ingresar, ultimoCorreoPara } from './utilidades'

test('recupera la contraseña con un enlace de un solo uso', async ({ page, request }) => {
  const desde = new Date(Date.now() - 1000)

  await page.goto('/login')
  await page.getByRole('link', { name: '¿Olvidó su contraseña?' }).click()
  await page.getByLabel('Usuario o correo').fill('VBermudez12')
  await page.getByRole('button', { name: 'Enviar enlace' }).click()
  await expect(page.getByText(/Si los datos corresponden a una cuenta registrada/)).toBeVisible()
  await capturar(page, 'escritorio-04-recuperar')

  // El correo llega a Mailpit con el enlace a la pantalla de restablecimiento
  const correo = await ultimoCorreoPara(request, 'vbermudezc@mail.com', desde)
  const enlace = (correo.Text ?? correo.HTML).match(/https?:\/\/[^\s"<>]+\/restablecer\?token=[^\s"<>&]+/)[0]
  const ruta = new URL(enlace)

  await page.goto(ruta.pathname + ruta.search)
  await page.getByLabel('Nueva contraseña').fill('Nueva#Clave2026')
  await page.getByLabel('Confirmar contraseña').fill('Nueva#Clave2026')
  await capturar(page, 'escritorio-05-restablecer')
  await page.getByRole('button', { name: 'Guardar contraseña' }).click()

  await expect(page).toHaveURL(/\/login$/)
  await expect(page.getByText('Su contraseña fue restablecida. Ya puede ingresar con la nueva contraseña.')).toBeVisible()

  await ingresar(page, 'VBermudez12', 'Nueva#Clave2026')
  await expect(page).toHaveURL(/\/inicio$/)

  // El mismo enlace no sirve dos veces (sin sesión, como quien abre el correo de nuevo)
  await page.context().clearCookies()
  await page.goto(ruta.pathname + ruta.search)
  await page.getByLabel('Nueva contraseña').fill('Otra#Clave2026')
  await page.getByLabel('Confirmar contraseña').fill('Otra#Clave2026')
  await page.getByRole('button', { name: 'Guardar contraseña' }).click()
  await expect(page.getByText('El enlace de recuperación no es válido o ya venció. Solicite uno nuevo.')).toBeVisible()
})
