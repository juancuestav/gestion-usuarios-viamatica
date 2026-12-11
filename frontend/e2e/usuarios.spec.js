import { expect, test } from '@playwright/test'
import { SESION_ADMIN, capturar, ingresarHastaInicio } from './utilidades'

test.use({ storageState: SESION_ADMIN })

const buscar = async (pagina, texto) => {
  await pagina.getByRole('searchbox', { name: 'Buscar usuarios' }).fill(texto)
  await expect(pagina).toHaveURL(new RegExp(`buscar=${encodeURIComponent(texto)}`))
}

const filas = (pagina) => pagina.getByRole('table', { name: 'Usuarios registrados' }).getByRole('row')

test.describe('mantenimiento de usuarios', () => {
  test.beforeEach(async ({ page }) => {
    await page.goto('/usuarios')
    await expect(filas(page)).toHaveCount(11)
  })

  test('lista con paginación, orden y filtros resueltos en el servidor', async ({ page }) => {
    await capturar(page, 'escritorio-08-usuarios')
    await expect(page.getByText('Página 1 de 3')).toBeVisible()

    await page.getByRole('button', { name: 'Página siguiente' }).click()
    await expect(page).toHaveURL(/page=2/)
    await expect(page.getByText('Página 2 de 3')).toBeVisible()

    await page.getByRole('button', { name: /^Usuario/ }).click()
    await expect(page.getByRole('columnheader', { name: /Usuario/ })).toHaveAttribute('aria-sort', 'ascending')
    await expect(page).not.toHaveURL(/page=2/)

    await page.getByRole('combobox', { name: 'Filtrar por estado' }).click()
    await page.getByRole('option', { name: /Bloquead/ }).click()
    // Otras pruebas pueden bloquear cuentas: se verifica que todas las filas estén bloqueadas
    await expect(page.getByRole('cell', { name: 'AZambrano03', exact: true })).toBeVisible()
    const tabla = page.getByRole('table', { name: 'Usuarios registrados' })
    await expect(tabla.getByText('Activo', { exact: true })).toHaveCount(0)
    await expect(tabla.getByText('Bloqueado', { exact: true })).toHaveCount((await filas(page).count()) - 1)
  })

  test('crea un usuario con el usuario y el correo generados, y el enlace de registro completa su alta', async ({
    page,
    browser,
  }) => {
    await page.getByRole('button', { name: 'Nuevo usuario' }).click()
    const dialogo = page.getByRole('dialog', { name: 'Nuevo usuario' })

    // Las reglas del enunciado se validan antes de enviar
    await dialogo.getByLabel('Identificación').fill('0911112222')
    await dialogo.getByRole('button', { name: 'Crear usuario' }).click()
    await expect(dialogo.getByText('La identificación no puede tener cuatro dígitos iguales consecutivos.')).toBeVisible()

    await dialogo.getByLabel('Nombres').fill('Juan Antonio')
    await dialogo.getByLabel('Apellidos').fill('Piguave Lino')
    await dialogo.getByLabel('Identificación').fill('1306728495')
    await dialogo.getByLabel('Fecha de nacimiento').fill('1991-06-15')
    await expect(dialogo.getByLabel('Usuario', { exact: true })).toHaveCount(0)
    await expect(dialogo.getByLabel('Contraseña', { exact: true })).toHaveCount(0)
    await capturar(page, 'escritorio-09-nuevo-usuario')
    await dialogo.getByRole('button', { name: 'Crear usuario' }).click()

    // JPiguave01 y 02, y jpiguavel y jpiguavel1, ya existen en los datos de demostración
    await expect(page.getByText('Usuario creado: JPiguave03. Correo asignado: jpiguavel2@mail.com')).toBeVisible()
    const registro = page.getByRole('dialog', { name: 'Enlace de registro' })
    const enlace = await registro.getByLabel('Enlace de registro').inputValue()
    expect(enlace).toContain('/completar-registro?token=')
    await registro.getByRole('button', { name: 'Cerrar' }).click()

    await buscar(page, 'JPiguave03')
    await expect(page.getByRole('cell', { name: 'jpiguavel2@mail.com' })).toBeVisible()
    await expect(page.getByRole('row', { name: /JPiguave03/ }).getByText('Pendiente')).toBeVisible()

    // El nuevo usuario abre el enlace, define su contraseña e ingresa
    const contexto = await browser.newContext({ storageState: { cookies: [], origins: [] } })
    const nuevo = await contexto.newPage()
    await nuevo.goto(enlace)
    await expect(nuevo.getByRole('heading', { name: 'Completar registro' })).toBeVisible()
    await nuevo.getByLabel('Contraseña', { exact: true }).fill('Registro#2026')
    await nuevo.getByLabel('Confirmar contraseña').fill('Registro#2026')
    await nuevo.getByRole('button', { name: 'Guardar contraseña' }).click()
    await expect(nuevo.getByText('Su registro está completo. Ya puede ingresar con su contraseña.')).toBeVisible()
    await ingresarHastaInicio(nuevo, 'JPiguave03', 'Registro#2026')
    await contexto.close()
  })

  test('no permite registrar una identificación existente', async ({ page }) => {
    await page.getByRole('button', { name: 'Nuevo usuario' }).click()
    const dialogo = page.getByRole('dialog', { name: 'Nuevo usuario' })
    await dialogo.getByLabel('Nombres').fill('Juan Alberto')
    await dialogo.getByLabel('Apellidos').fill('Piguave Loor')
    await dialogo.getByLabel('Identificación').fill('1203574901')
    await dialogo.getByLabel('Fecha de nacimiento').fill('1990-05-14')
    await dialogo.getByRole('button', { name: 'Crear usuario' }).click()

    await expect(dialogo.getByText('La identificación ya está registrada.')).toBeVisible()
  })

  test('edita los datos de un usuario común', async ({ page }) => {
    await buscar(page, 'GCantos18')
    await page.getByRole('button', { name: 'Acciones para GCantos18' }).click()
    await capturar(page, 'escritorio-10-acciones')
    await page.getByRole('menuitem', { name: 'Editar' }).click()

    const dialogo = page.getByRole('dialog', { name: 'Editar usuario' })
    await dialogo.getByLabel('Nombres').fill('Gloria María')
    await dialogo.getByRole('button', { name: 'Guardar cambios' }).click()

    await expect(page.getByText('Cambios guardados.')).toBeVisible()
    await expect(page.getByRole('cell', { name: /Gloria María/ })).toBeVisible()
  })

  test('desbloquea una cuenta bloqueada', async ({ page }) => {
    await buscar(page, 'AZambrano03')
    await page.getByRole('button', { name: 'Acciones para AZambrano03' }).click()
    await page.getByRole('menuitem', { name: 'Desbloquear' }).click()
    await page.getByRole('alertdialog').getByRole('button', { name: 'Desbloquear' }).click()

    await expect(page.getByText('Cuenta desbloqueada.')).toBeVisible()
    await expect(page.getByRole('row', { name: /AZambrano03/ }).getByText('Activo')).toBeVisible()
  })

  test('elimina un usuario común', async ({ page }) => {
    await buscar(page, 'FGarcia17')
    await page.getByRole('button', { name: 'Acciones para FGarcia17' }).click()
    await page.getByRole('menuitem', { name: 'Eliminar' }).click()
    await page.getByRole('alertdialog').getByRole('button', { name: 'Eliminar' }).click()

    await expect(page.getByText('Usuario eliminado.')).toBeVisible()
    await expect(page.getByText('Ningún usuario coincide con los filtros')).toBeVisible()
  })

  test('otro administrador queda en solo lectura', async ({ page }) => {
    await buscar(page, 'Soporte2026')
    await expect(page.getByRole('button', { name: /Acciones para Soporte2026/ })).toBeDisabled()
    await expect(page.getByRole('button', { name: /Acciones para Soporte2026/ })).toHaveAccessibleName(
      'Acciones para Soporte2026: No se puede modificar a otro administrador.',
    )
  })

  test('cierra la sesión activa de un usuario, que vuelve al login', async ({ page, browser }) => {
    const contexto = await browser.newContext()
    const otro = await contexto.newPage()
    await ingresarHastaInicio(otro, 'APonce11')

    await buscar(page, 'APonce11')
    await expect(page.getByRole('row', { name: /APonce11/ }).getByText('Con sesión activa')).toBeVisible()
    await page.getByRole('button', { name: 'Acciones para APonce11' }).click()
    await page.getByRole('menuitem', { name: 'Cerrar sesión activa' }).click()
    await page.getByRole('alertdialog').getByRole('button', { name: 'Cerrar sesión' }).click()
    await expect(page.getByText('Sesión cerrada.')).toBeVisible()

    await otro.getByRole('link', { name: 'Mis datos' }).click()
    await expect(otro).toHaveURL(/\/login$/)
    await expect(otro.getByText('Su sesión fue cerrada por un cambio en su cuenta o por un administrador.')).toBeVisible()
    await contexto.close()
  })
})
