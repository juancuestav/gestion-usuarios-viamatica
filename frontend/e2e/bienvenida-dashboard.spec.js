import { expect, test } from '@playwright/test'
import { SESION_ADMIN, SESION_COMUN, capturar } from './utilidades'

test.describe('bienvenida', () => {
  test.use({ storageState: SESION_COMUN })

  test('muestra los datos del usuario, la sesión anterior y los intentos fallidos', async ({ page }) => {
    await page.goto('/inicio')
    await expect(page.getByText('Le damos la bienvenida, Juan Alberto.')).toBeVisible()
    await expect(page.getByText('jpiguavel@mail.com').first()).toBeVisible()
    await expect(page.getByText('Última sesión')).toBeVisible()
    await expect(page.getByText('Cómo terminó')).toBeVisible()
    await expect(page.getByText('Intentos fallidos de ingreso')).toBeVisible()
    await capturar(page, 'escritorio-06-bienvenida')
  })
})

test.describe('dashboard', () => {
  test.use({ storageState: SESION_ADMIN })

  test('muestra indicadores calculados en el servidor', async ({ page }) => {
    await page.goto('/dashboard')
    const total = page.locator('dt', { hasText: 'Total' }).locator('+ dd')
    await expect(total).toHaveText(/^\d+$/)
    expect(Number(await total.textContent())).toBeGreaterThanOrEqual(27)
    await expect(page.getByRole('heading', { name: 'Sesiones' })).toBeVisible()
    await expect(page.getByRole('heading', { name: 'Intentos fallidos' })).toBeVisible()
    await capturar(page, 'escritorio-07-dashboard')
  })
})
