import { useEffect, useState } from 'react'
import { keepPreviousData, useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Copy, Link, LockOpen, LogOut, MoreHorizontal, Pencil, Plus, Search, Trash2, UserX } from 'lucide-react'
import { useSearchParams } from 'react-router'
import { toast } from 'sonner'
import { desbloquearUsuario, eliminarUsuario, generarEnlaceRegistro, listarUsuarios, revocarSesionDe } from '@/api/usuarios'
import { useAuth } from '@/auth/contexto'
import { DialogoConfirmacion } from '@/components/DialogoConfirmacion'
import { EncabezadoPagina } from '@/components/EncabezadoPagina'
import { ErrorCarga } from '@/components/ErrorCarga'
import { InsigniaEstado } from '@/components/InsigniaEstado'
import { Paginacion } from '@/components/Paginacion'
import { TablaDatos } from '@/components/TablaDatos'
import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogFooter,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu'
import { Input } from '@/components/ui/input'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Tooltip, TooltipContent, TooltipTrigger } from '@/components/ui/tooltip'
import { formatearNumero } from '@/lib/formato'
import { FormularioUsuario } from '@/pages/usuarios/FormularioUsuario'

const TODOS = 'todos'

const CONFIRMACIONES = {
  eliminar: {
    titulo: 'Eliminar usuario',
    descripcion: (u) =>
      `Se eliminará la cuenta ${u.user_name} y se cerrará su sesión si tiene una abierta. La identificación, el usuario y el correo no podrán volver a usarse.`,
    texto: 'Eliminar',
    exito: 'Usuario eliminado.',
    accion: (u) => eliminarUsuario(u.id),
    destructivo: true,
  },
  desbloquear: {
    titulo: 'Desbloquear cuenta',
    descripcion: (u) => `La cuenta ${u.user_name} volverá a estar activa y su contador de intentos fallidos se reiniciará.`,
    texto: 'Desbloquear',
    exito: 'Cuenta desbloqueada.',
    accion: (u) => desbloquearUsuario(u.id),
  },
  revocar: {
    titulo: 'Cerrar sesión activa',
    descripcion: (u) => `Se cerrará la sesión abierta de ${u.user_name}. Deberá ingresar nuevamente.`,
    texto: 'Cerrar sesión',
    exito: 'Sesión cerrada.',
    accion: (u) => revocarSesionDe(u.id),
  },
  enlace: {
    titulo: 'Generar enlace de registro',
    descripcion: (u) =>
      `La cuenta ${u.user_name} volverá a quedar pendiente y se generará un enlace nuevo para que defina su contraseña.`,
    texto: 'Generar enlace',
    exito: 'Enlace de registro generado.',
    accion: (u) => generarEnlaceRegistro(u.id),
  },
}

export function Usuarios() {
  const { usuario: actual, actualizarUsuario } = useAuth()
  const consultas = useQueryClient()
  const [parametros, setParametros] = useSearchParams()
  const [busqueda, setBusqueda] = useState(parametros.get('buscar') ?? '')
  const [formulario, setFormulario] = useState(null)
  const [guardando, setGuardando] = useState(false)
  const [confirmacion, setConfirmacion] = useState(null)
  const [registro, setRegistro] = useState(null)

  const filtros = {
    buscar: parametros.get('buscar') ?? '',
    estado: parametros.get('estado') ?? '',
    rol: parametros.get('rol') ?? '',
    orden: parametros.get('orden') ?? 'apellidos',
    direccion: parametros.get('direccion') ?? 'asc',
    page: Number(parametros.get('page') ?? 1),
    por_pagina: Number(parametros.get('por_pagina') ?? 10),
  }

  const consulta = useQuery({
    queryKey: ['usuarios', filtros],
    queryFn: ({ signal }) => listarUsuarios(filtros, signal),
    placeholderData: keepPreviousData,
  })

  function cambiarFiltros(cambios, reiniciarPagina = true) {
    setParametros((actuales) => {
      const nuevos = new URLSearchParams(actuales)
      Object.entries(cambios).forEach(([clave, valor]) => {
        if (valor) {
          nuevos.set(clave, valor)
        } else {
          nuevos.delete(clave)
        }
      })
      if (reiniciarPagina) {
        nuevos.delete('page')
      }
      return nuevos
    })
  }

  // La búsqueda se envía cuando se deja de escribir (sin llenar el historial)
  useEffect(() => {
    const espera = setTimeout(() => {
      const termino = busqueda.trim()

      setParametros(
        (actuales) => {
          if ((actuales.get('buscar') ?? '') === termino) {
            return actuales
          }
          const nuevos = new URLSearchParams(actuales)
          if (termino) {
            nuevos.set('buscar', termino)
          } else {
            nuevos.delete('buscar')
          }
          nuevos.delete('page')
          return nuevos
        },
        { replace: true },
      )
    }, 350)

    return () => clearTimeout(espera)
  }, [busqueda, setParametros])

  function ordenar(campo) {
    const direccion = filtros.orden === campo && filtros.direccion === 'asc' ? 'desc' : 'asc'
    // Con otro orden, la página actual deja de tener sentido: se vuelve a la primera
    cambiarFiltros({ orden: campo, direccion })
  }

  const accion = useMutation({
    mutationFn: ({ tipo, usuario }) => CONFIRMACIONES[tipo].accion(usuario),
    onSuccess: (respuesta, { tipo, usuario }) => {
      toast.success(CONFIRMACIONES[tipo].exito)
      setConfirmacion(null)
      if (tipo === 'enlace') {
        setRegistro({ usuario: usuario.user_name, enlace: respuesta.enlace_registro })
      }
      consultas.invalidateQueries({ queryKey: ['usuarios'] })
    },
    onError: (error) => {
      toast.error(error.message)
      setConfirmacion(null)
      consultas.invalidateQueries({ queryKey: ['usuarios'] })
    },
  })

  function alGuardar(guardado, _carga, enlaceRegistro) {
    const creado = formulario.modo === 'crear'
    toast.success(creado ? `Usuario creado: ${guardado.user_name}. Correo asignado: ${guardado.mail}` : 'Cambios guardados.')
    if (creado) {
      setRegistro({ usuario: guardado.user_name, enlace: enlaceRegistro })
    }
    if (guardado.id === actual.id) {
      actualizarUsuario(guardado)
    }
    setFormulario(null)
    consultas.invalidateQueries({ queryKey: ['usuarios'] })
  }

  async function copiarEnlace() {
    try {
      await navigator.clipboard.writeText(registro.enlace)
      toast.success('Enlace copiado.')
    } catch {
      toast.error('No se pudo copiar. Seleccione el enlace y cópielo.')
    }
  }

  const hayFiltros = filtros.buscar || filtros.estado || filtros.rol
  const total = consulta.data?.meta?.total

  const columnas = [
    {
      clave: 'identificacion',
      titulo: 'Identificación',
      ordenable: true,
      celda: (u) => <span className="font-mono text-[0.8125rem]">{u.persona.identificacion}</span>,
    },
    {
      clave: 'apellidos',
      titulo: 'Nombre',
      ordenable: true,
      celda: (u) => (
        <span className="font-medium">
          {u.persona.apellidos}, {u.persona.nombres}
        </span>
      ),
    },
    { clave: 'user_name', titulo: 'Usuario', ordenable: true, celda: (u) => u.user_name },
    {
      clave: 'mail',
      titulo: 'Correo',
      ordenable: true,
      celda: (u) => <span className="font-mono text-[0.8125rem] text-muted-foreground">{u.mail}</span>,
    },
    { clave: 'rol', titulo: 'Rol', celda: (u) => (u.es_administrador ? 'Administrador' : 'Usuario') },
    {
      clave: 'status',
      titulo: 'Estado',
      ordenable: true,
      celda: (u) => (
        <div className="flex flex-col items-start gap-1">
          <InsigniaEstado estado={u.status} />
          {u.sesion_activa && <span className="text-xs text-muted-foreground">Con sesión activa</span>}
        </div>
      ),
    },
    {
      clave: 'acciones',
      titulo: <span className="sr-only">Acciones</span>,
      className: 'w-12 text-right',
      celda: (u) => (
        <AccionesFila
          usuario={u}
          esActual={u.id === actual.id}
          onEditar={() => setFormulario({ modo: u.id === actual.id ? 'propio' : 'editar', usuario: u })}
          onConfirmar={(tipo) => setConfirmacion({ tipo, usuario: u })}
        />
      ),
    },
  ]

  const detalle = confirmacion && CONFIRMACIONES[confirmacion.tipo]

  return (
    <div className="space-y-6">
      <EncabezadoPagina
        titulo="Usuarios"
        descripcion={total === undefined ? 'Cuentas registradas en el sistema.' : total === 1 ? '1 cuenta encontrada.' : `${formatearNumero(total)} cuentas encontradas.`}
        acciones={
          <Button onClick={() => setFormulario({ modo: 'crear' })}>
            <Plus aria-hidden="true" />
            Nuevo usuario
          </Button>
        }
      />

      <div className="flex flex-col gap-3 md:flex-row md:items-center" role="search" aria-label="Filtros de usuarios">
        <div className="relative md:w-80">
          <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden="true" />
          <Input
            type="search"
            value={busqueda}
            onChange={(evento) => setBusqueda(evento.target.value)}
            placeholder="Nombre, identificación, usuario o correo"
            aria-label="Buscar usuarios"
            className="pl-8"
          />
        </div>

        <Select value={filtros.estado || TODOS} onValueChange={(valor) => cambiarFiltros({ estado: valor === TODOS ? '' : valor })}>
          <SelectTrigger className="md:w-44" aria-label="Filtrar por estado">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value={TODOS}>Todos los estados</SelectItem>
            <SelectItem value="ACTIVO">Activos</SelectItem>
            <SelectItem value="BLOQUEADO">Bloqueados</SelectItem>
            <SelectItem value="PENDIENTE">Pendientes</SelectItem>
            <SelectItem value="INACTIVO">Inactivos</SelectItem>
          </SelectContent>
        </Select>

        <Select value={filtros.rol || TODOS} onValueChange={(valor) => cambiarFiltros({ rol: valor === TODOS ? '' : valor })}>
          <SelectTrigger className="md:w-44" aria-label="Filtrar por rol">
            <SelectValue />
          </SelectTrigger>
          <SelectContent>
            <SelectItem value={TODOS}>Todos los roles</SelectItem>
            <SelectItem value="ADMINISTRADOR">Administradores</SelectItem>
            <SelectItem value="USUARIO">Usuarios</SelectItem>
          </SelectContent>
        </Select>

        {hayFiltros && (
          <Button
            variant="ghost"
            onClick={() => {
              setBusqueda('')
              cambiarFiltros({ buscar: '', estado: '', rol: '' })
            }}
          >
            Limpiar filtros
          </Button>
        )}
      </div>

      {consulta.isError ? (
        <ErrorCarga error={consulta.error} onReintentar={consulta.refetch} />
      ) : (
        <div className="rounded border">
          <TablaDatos
            titulo="Usuarios registrados"
            columnas={columnas}
            filas={consulta.data?.data ?? []}
            claveFila={(u) => u.id}
            orden={{ campo: filtros.orden, direccion: filtros.direccion }}
            onOrdenar={ordenar}
            cargando={consulta.isPending}
            vacio={
              hayFiltros
                ? {
                    icono: UserX,
                    titulo: 'Ningún usuario coincide con los filtros',
                    descripcion: 'Pruebe con otro texto o limpie los filtros.',
                  }
                : { icono: UserX, titulo: 'Todavía no hay usuarios registrados' }
            }
          />
        </div>
      )}

      <Paginacion
        meta={consulta.data?.meta}
        onPagina={(pagina) => cambiarFiltros({ page: String(pagina) }, false)}
        onTamano={(tamano) => cambiarFiltros({ por_pagina: String(tamano) })}
      />

      <Dialog open={formulario !== null} onOpenChange={(abierto) => !abierto && !guardando && setFormulario(null)}>
        <DialogContent className="max-h-[90svh] overflow-y-auto sm:max-w-xl">
          <DialogHeader>
            <DialogTitle>{formulario?.modo === 'crear' ? 'Nuevo usuario' : 'Editar usuario'}</DialogTitle>
            <DialogDescription>
              {formulario?.modo === 'crear'
                ? 'El usuario y el correo se generan automáticamente. Al crear la cuenta se genera un enlace para que el usuario defina su contraseña.'
                : `Correo: ${formulario?.usuario?.mail ?? ''}`}
            </DialogDescription>
          </DialogHeader>
          {formulario && (
            <FormularioUsuario
              id="formulario-usuario"
              modo={formulario.modo}
              usuario={formulario.usuario}
              onGuardado={alGuardar}
              onEnviando={setGuardando}
            />
          )}
          <DialogFooter>
            <Button variant="outline" onClick={() => setFormulario(null)} disabled={guardando}>
              Cancelar
            </Button>
            <Button type="submit" form="formulario-usuario" disabled={guardando}>
              {formulario?.modo === 'crear' ? 'Crear usuario' : 'Guardar cambios'}
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <Dialog open={registro !== null} onOpenChange={(abierto) => !abierto && setRegistro(null)}>
        <DialogContent className="sm:max-w-lg">
          <DialogHeader>
            <DialogTitle>Enlace de registro</DialogTitle>
            <DialogDescription>
              Comparta este enlace con {registro?.usuario} para que defina su contraseña y complete su registro. Es de
              un solo uso y tiene un tiempo de vigencia limitado.
            </DialogDescription>
          </DialogHeader>
          <Input
            readOnly
            value={registro?.enlace ?? ''}
            aria-label="Enlace de registro"
            className="font-mono text-xs"
            onFocus={(evento) => evento.target.select()}
          />
          <DialogFooter>
            <Button variant="outline" onClick={() => setRegistro(null)}>
              Cerrar
            </Button>
            <Button onClick={copiarEnlace}>
              <Copy aria-hidden="true" />
              Copiar enlace
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      <DialogoConfirmacion
        abierto={confirmacion !== null}
        titulo={detalle?.titulo}
        descripcion={confirmacion && detalle?.descripcion(confirmacion.usuario)}
        textoConfirmar={detalle?.texto}
        destructivo={detalle?.destructivo}
        procesando={accion.isPending}
        onConfirmar={() => accion.mutate(confirmacion)}
        onCancelar={() => setConfirmacion(null)}
      />
    </div>
  )
}

/**
 * Acciones según los permisos que calcula la API con la misma policy que la protege.
 */
function AccionesFila({ usuario, esActual, onEditar, onConfirmar }) {
  const { permisos } = usuario
  const disponibles = {
    editar: permisos.editar,
    desbloquear: permisos.desbloquear && usuario.status === 'BLOQUEADO',
    revocar: permisos.revocar_sesion && usuario.sesion_activa,
    enlace: permisos.generar_enlace && usuario.status === 'INACTIVO',
    eliminar: permisos.eliminar,
  }

  if (!Object.values(disponibles).some(Boolean)) {
    const motivo = usuario.es_administrador && !esActual
      ? 'No se puede modificar a otro administrador.'
      : 'No hay acciones disponibles.'

    return (
      <Tooltip>
        <TooltipTrigger asChild>
          <span tabIndex={0} className="inline-flex rounded focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none">
            <Button variant="ghost" size="icon-sm" disabled aria-label={`Acciones para ${usuario.user_name}: ${motivo}`}>
              <MoreHorizontal aria-hidden="true" />
            </Button>
          </span>
        </TooltipTrigger>
        <TooltipContent>{motivo}</TooltipContent>
      </Tooltip>
    )
  }

  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <Button variant="ghost" size="icon-sm" aria-label={`Acciones para ${usuario.user_name}`}>
          <MoreHorizontal aria-hidden="true" />
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end">
        {disponibles.editar && (
          <DropdownMenuItem onSelect={onEditar}>
            <Pencil aria-hidden="true" />
            Editar
          </DropdownMenuItem>
        )}
        {disponibles.desbloquear && (
          <DropdownMenuItem onSelect={() => onConfirmar('desbloquear')}>
            <LockOpen aria-hidden="true" />
            Desbloquear
          </DropdownMenuItem>
        )}
        {disponibles.enlace && (
          <DropdownMenuItem onSelect={() => onConfirmar('enlace')}>
            <Link aria-hidden="true" />
            Generar enlace de registro
          </DropdownMenuItem>
        )}
        {disponibles.revocar && (
          <DropdownMenuItem onSelect={() => onConfirmar('revocar')}>
            <LogOut aria-hidden="true" />
            Cerrar sesión activa
          </DropdownMenuItem>
        )}
        {disponibles.eliminar && (
          <>
            <DropdownMenuSeparator />
            <DropdownMenuItem variant="destructive" onSelect={() => onConfirmar('eliminar')}>
              <Trash2 aria-hidden="true" />
              Eliminar
            </DropdownMenuItem>
          </>
        )}
      </DropdownMenuContent>
    </DropdownMenu>
  )
}
