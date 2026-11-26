import { screen, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { CargaMasiva } from '@/pages/carga-masiva/CargaMasiva'
import { renderizar, respuestaJson } from '@/test/utilidades'

const RESULTADO = {
  resumen: { total: 3, creadas: 1, omitidas: 1, con_error: 1 },
  filas: [
    { fila: 2, identificacion: '1203574901', usuario: 'JPiguave01', estado: 'CREADA', mensaje: 'Usuario creado.', correo: 'jpiguavel@mail.com' },
    { fila: 3, identificacion: '0912345678', usuario: 'MPincay02', estado: 'OMITIDA', mensaje: 'La identificación ya está registrada; la fila se omitió.' },
    {
      fila: 4,
      identificacion: '0911112222',
      usuario: 'azambrano',
      estado: 'ERROR',
      mensaje: 'La fila tiene datos no válidos.',
      errores: { identificacion: ['La identificación no puede tener cuatro dígitos iguales consecutivos.'] },
    },
  ],
}

const archivo = (nombre = 'usuarios.csv') => new File(['identificacion;nombres'], nombre, { type: 'text/csv' })

describe('carga masiva', () => {
  it('pide un archivo CSV o XLSX antes de enviar', async () => {
    const fetch = vi.spyOn(globalThis, 'fetch')
    const interaccion = userEvent.setup({ applyAccept: false })
    renderizar(<CargaMasiva />)

    await interaccion.click(screen.getByRole('button', { name: 'Procesar archivo' }))
    expect(screen.getByText('Seleccione un archivo.')).toBeInTheDocument()

    await interaccion.upload(screen.getByLabelText('Archivo a procesar'), archivo('usuarios.pdf'))
    await interaccion.click(screen.getByRole('button', { name: 'Procesar archivo' }))
    expect(screen.getByText('El archivo debe ser CSV o XLSX.')).toBeInTheDocument()
    expect(fetch).not.toHaveBeenCalled()
  })

  it('envía el archivo y muestra el resultado de cada fila', async () => {
    const fetch = vi.spyOn(globalThis, 'fetch').mockReturnValue(respuestaJson(200, { data: RESULTADO }))
    const interaccion = userEvent.setup()
    renderizar(<CargaMasiva />)

    await interaccion.upload(screen.getByLabelText('Archivo a procesar'), archivo())
    await interaccion.click(screen.getByRole('button', { name: 'Procesar archivo' }))

    const tabla = await screen.findByRole('table', { name: 'Resultado por fila' })
    expect(within(tabla).getAllByRole('row')).toHaveLength(4)
    expect(within(tabla).getByText('jpiguavel@mail.com')).toBeInTheDocument()
    expect(within(tabla).getByText(/cuatro dígitos iguales consecutivos/)).toBeInTheDocument()

    const [, opciones] = fetch.mock.calls[0]
    expect(opciones.method).toBe('POST')
    expect(opciones.body.get('archivo').name).toBe('usuarios.csv')
  })

  it('permite ver solo las filas con error', async () => {
    vi.spyOn(globalThis, 'fetch').mockReturnValue(respuestaJson(200, { data: RESULTADO }))
    const interaccion = userEvent.setup()
    renderizar(<CargaMasiva />)

    await interaccion.upload(screen.getByLabelText('Archivo a procesar'), archivo())
    await interaccion.click(screen.getByRole('button', { name: 'Procesar archivo' }))
    await screen.findByRole('table', { name: 'Resultado por fila' })

    await interaccion.click(screen.getByRole('combobox', { name: 'Mostrar' }))
    await interaccion.click(screen.getByRole('option', { name: 'Con error' }))

    const tabla = screen.getByRole('table', { name: 'Resultado por fila' })
    expect(within(tabla).getAllByRole('row')).toHaveLength(2)
    expect(within(tabla).getByText('0911112222')).toBeInTheDocument()
  })

  it('si el archivo completo se rechaza explica el motivo', async () => {
    vi.spyOn(globalThis, 'fetch').mockReturnValue(
      respuestaJson(422, {
        mensaje: 'Al archivo le faltan columnas: usuario, contrasena.',
        codigo: 'ARCHIVO_NO_VALIDO',
        referencia: 'abc',
      }),
    )
    const interaccion = userEvent.setup()
    renderizar(<CargaMasiva />)

    await interaccion.upload(screen.getByLabelText('Archivo a procesar'), archivo())
    await interaccion.click(screen.getByRole('button', { name: 'Procesar archivo' }))

    expect(await screen.findByText('No se procesó el archivo')).toBeInTheDocument()
    expect(screen.getByText('Al archivo le faltan columnas: usuario, contrasena.')).toBeInTheDocument()
  })
})
