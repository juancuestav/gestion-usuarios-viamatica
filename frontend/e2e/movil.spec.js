import { expect, test } from '@playwright/test'
import { SESION_ADMIN, capturar } from './utilidades'

test('el login se adapta al ancho de un teléfono', async ({ page }) => {
  await page.goto('/login')
  await expect(page.getByRole('button', { name: 'Ingresar' })).toBeVisible()
  await capturar(page, 'movil-01-login')
})

test.describe('administrador en un teléfono', () => {
  test.use({ storageState: SESION_ADMIN })

  test('el menú se abre como panel lateral y lleva a cada sección', async ({ page }) => {
    await page.goto('/inicio')
    await capturar(page, 'movil-02-inicio')

    await page.getByRole('button', { name: 'Mostrar u ocultar el menú' }).click()
    const menu = page.getByRole('dialog')
    await expect(menu.getByRole('link', { name: 'Usuarios' })).toBeVisible()
    await capturar(page, 'movil-03-menu')

    await menu.getByRole('link', { name: 'Usuarios' }).click()
    await expect(page).toHaveURL(/\/usuarios/)
    await expect(page.getByRole('table', { name: 'Usuarios registrados' })).toBeVisible()
    await capturar(page, 'movil-04-usuarios')
  })

  test('el dashboard apila sus indicadores', async ({ page }) => {
    await page.goto('/dashboard')
    await expect(page.getByRole('heading', { name: 'Cuentas' })).toBeVisible()
    await capturar(page, 'movil-05-dashboard')
  })
})
