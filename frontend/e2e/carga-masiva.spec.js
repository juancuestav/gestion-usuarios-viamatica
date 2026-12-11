import { expect, test } from '@playwright/test'
import { SESION_ADMIN, capturar, csv } from './utilidades'

test.use({ storageState: SESION_ADMIN })

const ARCHIVO = {
  name: 'usuarios.csv',
  mimeType: 'text/csv',
  buffer: csv([
    ['1309475862', 'Rosa Elena', 'Chóez Mendoza', '12/04/1991'],
    ['0926384751', 'Pedro', 'Anchundia Pin', '1987-09-30'],
    ['0911112222', 'Ana', 'Zambrano', '31/02/1990'],
    ['1203574901', 'Juan Alberto', 'Piguave Loor', '1990-05-14'],
  ]),
}

const resumen = (pagina, etiqueta) => pagina.locator('dt', { hasText: etiqueta }).locator('+ dd')

test('valida cada fila, reporta los errores y no duplica al reprocesar', async ({ page }) => {
  await page.goto('/carga-masiva')
  await expect(page.getByRole('link', { name: 'Plantilla XLSX' })).toHaveAttribute('href', '/plantillas/usuarios.xlsx')

  await page.getByLabel('Archivo a procesar').setInputFiles(ARCHIVO)
  await page.getByRole('button', { name: 'Procesar archivo' }).click()

  const tabla = page.getByRole('table', { name: 'Resultado por fila' })
  await expect(tabla).toBeVisible()
  await expect(resumen(page, 'Creadas')).toHaveText('2')
  await expect(resumen(page, 'Omitidas')).toHaveText('1')
  await expect(resumen(page, 'Con error')).toHaveText('1')
  await expect(tabla.getByRole('cell', { name: 'RChoez01' })).toBeVisible()
  await expect(tabla.getByText('rchoezm@mail.com')).toBeVisible()
  await expect(tabla.getByText(/\/completar-registro\?token=/)).toHaveCount(2)
  await expect(tabla.getByText('La identificación no puede tener cuatro dígitos iguales consecutivos.')).toBeVisible()
  await capturar(page, 'escritorio-12-carga-masiva')

  // Reprocesar el mismo archivo no crea nada nuevo
  await page.getByLabel('Archivo a procesar').setInputFiles(ARCHIVO)
  await page.getByRole('button', { name: 'Procesar archivo' }).click()
  await expect(resumen(page, 'Creadas')).toHaveText('0')
  await expect(resumen(page, 'Omitidas')).toHaveText('3')

  await page.getByRole('combobox', { name: 'Mostrar' }).click()
  await page.getByRole('option', { name: 'Con error' }).click()
  await expect(tabla.getByRole('row')).toHaveCount(2)
})

test('rechaza un archivo sin las columnas esperadas', async ({ page }) => {
  await page.goto('/carga-masiva')
  await page.getByLabel('Archivo a procesar').setInputFiles({
    name: 'otro.csv',
    mimeType: 'text/csv',
    buffer: Buffer.from('cedula;nombre\n1203574901;Juan\n'),
  })
  await page.getByRole('button', { name: 'Procesar archivo' }).click()

  await expect(page.getByText('No se procesó el archivo')).toBeVisible()
  await expect(page.getByText(/Al archivo le faltan columnas: identificacion, nombres/)).toBeVisible()
})
