import { expect, test } from '@playwright/test'
import { capturar, ingresar, ingresarHastaInicio } from './utilidades'

test('el usuario común edita sus datos y cambia su contraseña con la actual', async ({ page }) => {
  await ingresarHastaInicio(page, 'DMoreira10')
  await page.getByRole('link', { name: 'Mis datos' }).click()
  await expect(page.getByRole('heading', { name: 'Mis datos', level: 1 })).toBeVisible()

  // La identificación y el usuario no son editables
  await expect(page.getByLabel('Identificación')).toHaveCount(0)
  await expect(page.getByLabel('Usuario', { exact: true })).toHaveCount(0)

  await page.getByLabel('Nombres').fill('Diana Carolina María')
  await page.getByRole('button', { name: 'Guardar cambios' }).click()
  await expect(page.getByText('Sus datos fueron actualizados.')).toBeVisible()

  await page.getByLabel('Nueva contraseña').fill('Nueva#Clave2026')
  await page.getByLabel('Confirmar contraseña').fill('Nueva#Clave2026')
  await page.getByRole('button', { name: 'Guardar cambios' }).click()
  await expect(page.getByText('Ingrese su contraseña actual para cambiarla.')).toBeVisible()
  await capturar(page, 'escritorio-11-mis-datos')

  await page.getByLabel('Contraseña actual').fill('Usuario#2026')
  await page.getByRole('button', { name: 'Guardar cambios' }).click()
  await expect(page.getByText('Sus datos y su contraseña fueron actualizados.')).toBeVisible()

  await page.getByRole('button', { name: 'Menú de usuario' }).click()
  await page.getByRole('menuitem', { name: 'Cerrar sesión' }).click()
  await page.getByRole('alertdialog').getByRole('button', { name: 'Cerrar sesión' }).click()
  await ingresar(page, 'DMoreira10', 'Nueva#Clave2026')
  await expect(page).toHaveURL(/\/inicio$/)
})
