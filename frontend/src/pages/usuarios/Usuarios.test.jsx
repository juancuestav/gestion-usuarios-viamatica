import { screen, waitFor, within } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { describe, expect, it, vi } from 'vitest'
import { Usuarios } from '@/pages/usuarios/Usuarios'
import { renderizar, respuestaJson, sesionFalsa } from '@/test/utilidades'

const PERMISOS_NINGUNO = { editar: false, eliminar: false, desbloquear: false, revocar_sesion: false }
const PERMISOS_COMUN = { editar: true, eliminar: true, desbloquear: true, revocar_sesion: true }

function usuario(id, cambios = {}) {
  return {
    id,
    user_name: `Usuario${id}A`,
    mail: `usuario${id}@mail.com`,
    status: 'ACTIVO',
    intentos_fallidos: 0,
    sesion_activa: false,
    es_administrador: false,
    roles: ['USUARIO'],
    persona: { nombres: 'Juan Alberto', apellidos: 'Piguave Loor', identificacion: `120357490${id}`, fecha_nacimiento: '1990-05-14' },
    permisos: PERMISOS_COMUN,
    ...cambios,
  }
}

function simularApi(lista) {
  return vi.spyOn(globalThis, 'fetch').mockImplementation(() =>
    respuestaJson(200, {
      data: lista,
      meta: { current_page: 1, last_page: 1, per_page: 10, from: lista.length ? 1 : null, to: lista.length, total: lista.length },
    }),
  )
}

describe('mantenimiento de usuarios', () => {
  it('lista los usuarios con su estado y la paginación del servidor', async () => {
    simularApi([usuario(1), usuario(2, { status: 'BLOQUEADO' })])

    renderizar(<Usuarios />, { sesion: sesionFalsa({ usuario: { id: 99, es_administrador: true } }) })

    // Mientras carga, la tabla muestra filas de esqueleto: se espera a los datos
    await screen.findByText('Bloqueado')
    const tabla = screen.getByRole('table', { name: 'Usuarios registrados' })
    expect(within(tabla).getAllByRole('row')).toHaveLength(3)
    expect(screen.getByText('1–2 de 2')).toBeInTheDocument()
  })

  it('las filas de otros administradores no tienen acciones y explican por qué', async () => {
    simularApi([usuario(5, { es_administrador: true, roles: ['ADMINISTRADOR'], permisos: PERMISOS_NINGUNO })])

    renderizar(<Usuarios />, { sesion: sesionFalsa({ usuario: { id: 99, es_administrador: true } }) })

    const boton = await screen.findByRole('button', { name: /Acciones para Usuario5A/ })
    expect(boton).toBeDisabled()
    expect(boton).toHaveAccessibleName('Acciones para Usuario5A: No se puede modificar a otro administrador.')
  })

  it('ofrece desbloquear solo a las cuentas bloqueadas', async () => {
    simularApi([usuario(2, { status: 'BLOQUEADO' })])
    const interaccion = userEvent.setup()

    renderizar(<Usuarios />, { sesion: sesionFalsa({ usuario: { id: 99, es_administrador: true } }) })
    await interaccion.click(await screen.findByRole('button', { name: 'Acciones para Usuario2A' }))

    expect(await screen.findByRole('menuitem', { name: 'Desbloquear' })).toBeInTheDocument()
    expect(screen.queryByRole('menuitem', { name: 'Cerrar sesión activa' })).not.toBeInTheDocument()
  })

  it('a una cuenta inactiva le genera un enlace de registro nuevo y lo muestra', async () => {
    const inactivo = usuario(3, { status: 'INACTIVO', permisos: { ...PERMISOS_COMUN, generar_enlace: true } })
    const lista = simularApi([inactivo])
    lista.mockImplementation((url, opciones) =>
      opciones?.method === 'POST'
        ? respuestaJson(200, { data: { ...inactivo, status: 'PENDIENTE' }, enlace_registro: 'http://localhost/completar-registro?token=abc' })
        : respuestaJson(200, { data: [inactivo], meta: { current_page: 1, last_page: 1, per_page: 10, from: 1, to: 1, total: 1 } }),
    )
    const interaccion = userEvent.setup()

    renderizar(<Usuarios />, { sesion: sesionFalsa({ usuario: { id: 99, es_administrador: true } }) })
    expect(await screen.findByText('Inactivo')).toBeInTheDocument()
    await interaccion.click(screen.getByRole('button', { name: 'Acciones para Usuario3A' }))
    await interaccion.click(await screen.findByRole('menuitem', { name: 'Generar enlace de registro' }))
    await interaccion.click(within(await screen.findByRole('alertdialog')).getByRole('button', { name: 'Generar enlace' }))

    const dialogo = await screen.findByRole('dialog', { name: 'Enlace de registro' })
    expect(within(dialogo).getByLabelText('Enlace de registro')).toHaveValue('http://localhost/completar-registro?token=abc')
    const envio = lista.mock.calls.find(([, opciones]) => opciones?.method === 'POST')
    expect(String(envio[0])).toContain('/usuarios/3/enlace-registro')
  })

  it('envía filtros, orden y paginación al servidor', async () => {
    const fetch = simularApi([usuario(1)])

    renderizar(<Usuarios />, {
      sesion: sesionFalsa({ usuario: { id: 99, es_administrador: true } }),
      ruta: '/usuarios?estado=BLOQUEADO&orden=mail&direccion=desc&page=2',
    })

    await screen.findByRole('table')
    const url = new URL(fetch.mock.calls[0][0])
    expect(Object.fromEntries(url.searchParams)).toMatchObject({
      estado: 'BLOQUEADO',
      orden: 'mail',
      direccion: 'desc',
      page: '2',
    })
    expect(screen.getByRole('columnheader', { name: /Correo/ })).toHaveAttribute('aria-sort', 'descending')
  })

  it('al cambiar el orden vuelve a la primera página', async () => {
    const fetch = simularApi([usuario(1)])
    const interaccion = userEvent.setup()

    renderizar(<Usuarios />, {
      sesion: sesionFalsa({ usuario: { id: 99, es_administrador: true } }),
      ruta: '/usuarios?page=2',
    })
    await screen.findByText('Usuario1A')
    await interaccion.click(screen.getByRole('button', { name: /^Usuario/ }))

    await waitFor(() => expect(fetch).toHaveBeenCalledTimes(2))
    const url = new URL(fetch.mock.calls[1][0])
    expect(url.searchParams.get('orden')).toBe('user_name')
    expect(url.searchParams.get('page') ?? '1').toBe('1')
  })

  it('sin resultados para los filtros ofrece limpiarlos', async () => {
    simularApi([])

    renderizar(<Usuarios />, {
      sesion: sesionFalsa({ usuario: { id: 99, es_administrador: true } }),
      ruta: '/usuarios?buscar=zzz',
    })

    expect(await screen.findByText('Ningún usuario coincide con los filtros')).toBeInTheDocument()
    expect(screen.getByRole('button', { name: 'Limpiar filtros' })).toBeInTheDocument()
  })
})
