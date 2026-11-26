import { test as preparar } from '@playwright/test'
import { SESION_ADMIN, SESION_COMUN, ingresarHastaInicio } from './utilidades'

// Una sesión por rol, reutilizada por las pruebas que no cambian de usuario. Ninguna
// otra prueba ingresa con estas cuentas: la sesión única invalidaría estos estados.

preparar('sesión del administrador', async ({ page }) => {
  await ingresarHastaInicio(page, 'Admin2026', 'Admin#2026')
  await page.context().storageState({ path: SESION_ADMIN })
})

preparar('sesión del usuario común', async ({ page }) => {
  await ingresarHastaInicio(page, 'JPiguave01')
  await page.context().storageState({ path: SESION_COMUN })
})
