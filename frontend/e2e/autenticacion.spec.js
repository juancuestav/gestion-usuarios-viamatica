import { expect, test } from '@playwright/test'
import { capturar, ingresar, ingresarHastaInicio } from './utilidades'

test.describe('inicio de sesión', () => {
  test('ingresa con el usuario y con el correo generado', async ({ browser }) => {
    const porUsuario = await browser.newPage()
    await ingresarHastaInicio(porUsuario, 'LIntriago08')
    await porUsuario.close()

    const porCorreo = await browser.newPage()
    await ingresarHastaInicio(porCorreo, 'msantanab@mail.com')
    await porCorreo.close()
  })

  test('con credenciales incorrectas muestra un mensaje genérico', async ({ page }) => {
    await page.goto('/login')
    await capturar(page, 'escritorio-01-login')

    await ingresar(page, 'NoExiste2026', 'Cualquiera#1')
    await expect(page.getByText('Usuario, correo o contraseña incorrectos.')).toBeVisible()
    await expect(page).toHaveURL(/\/login$/)
  })

  test('el tercer intento fallido bloquea la cuenta', async ({ page }) => {
    for (let intento = 1; intento <= 3; intento++) {
      await ingresar(page, 'KMero16', 'Incorrecta#1')
      await expect(page.getByText('Usuario, correo o contraseña incorrectos.')).toBeVisible()
    }

    // Con la contraseña correcta se informa el bloqueo
    await ingresar(page, 'KMero16')
    await expect(page.getByText('Su cuenta está bloqueada por intentos fallidos. Comuníquese con un administrador.')).toBeVisible()
    await capturar(page, 'escritorio-02-cuenta-bloqueada')
  })

  test('la sesión es única: el segundo ingreso puede cerrar la otra sesión', async ({ browser }) => {
    const primero = await browser.newContext()
    const paginaPrimera = await primero.newPage()
    await ingresarHastaInicio(paginaPrimera, 'CVera05')

    const segundo = await browser.newContext()
    const paginaSegunda = await segundo.newPage()
    await ingresar(paginaSegunda, 'CVera05')
    await expect(paginaSegunda.getByRole('alertdialog', { name: 'Ya existe una sesión activa' })).toBeVisible()
    await capturar(paginaSegunda, 'escritorio-03-sesion-activa')

    await paginaSegunda.getByRole('button', { name: 'Cerrar la otra sesión e ingresar' }).click()
    await expect(paginaSegunda).toHaveURL(/\/inicio$/)

    // La sesión anterior queda cerrada: al navegar vuelve al login con el motivo
    await paginaPrimera.getByRole('link', { name: 'Mis datos' }).click()
    await expect(paginaPrimera).toHaveURL(/\/login$/)
    await expect(paginaPrimera.getByText('Su sesión se cerró porque se inició sesión desde otro navegador o dispositivo.')).toBeVisible()

    await primero.close()
    await segundo.close()
  })

  test('cerrar sesión vuelve al login y protege las rutas', async ({ page }) => {
    await ingresarHastaInicio(page, 'JAlcivar09')

    await page.getByRole('button', { name: 'Menú de usuario' }).click()
    await page.getByRole('menuitem', { name: 'Cerrar sesión' }).click()
    await page.getByRole('alertdialog').getByRole('button', { name: 'Cerrar sesión' }).click()
    await expect(page).toHaveURL(/\/login$/)

    await page.goto('/mis-datos')
    await expect(page).toHaveURL(/\/login$/)
  })
})
