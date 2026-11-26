import { expect, test } from '@playwright/test'
import { SESION_ADMIN, SESION_COMUN } from './utilidades'

const opcionesDelMenu = (pagina) => pagina.getByRole('navigation', { name: 'Menú principal' }).getByRole('link')

test.describe('administrador', () => {
  test.use({ storageState: SESION_ADMIN })

  test('el menú se carga desde la base según el rol', async ({ page }) => {
    await page.goto('/')
    await expect(page).toHaveURL(/\/inicio$/)
    await expect(opcionesDelMenu(page)).toHaveText(['Inicio', 'Dashboard', 'Usuarios', 'Carga masiva'])
  })
})

test.describe('usuario común', () => {
  test.use({ storageState: SESION_COMUN })

  test('ve solo sus opciones', async ({ page }) => {
    await page.goto('/')
    await expect(opcionesDelMenu(page)).toHaveText(['Inicio', 'Mis datos'])
  })

  test('una ruta fuera de su menú lo devuelve al inicio con un aviso', async ({ page }) => {
    for (const ruta of ['/usuarios', '/dashboard', '/carga-masiva']) {
      await page.goto(ruta)
      await expect(page).toHaveURL(/\/inicio$/)
    }
    await expect(page.getByText(/No tiene acceso/)).toBeVisible()
  })
})
