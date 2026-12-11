import { useRef, useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Download, LoaderCircle, Upload } from 'lucide-react'
import { toast } from 'sonner'
import { cargarUsuarios } from '@/api/cargaMasiva'
import { CampoFormulario } from '@/components/CampoFormulario'
import { EncabezadoPagina } from '@/components/EncabezadoPagina'
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardFooter, CardHeader, CardTitle } from '@/components/ui/card'
import { Input } from '@/components/ui/input'
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select'
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table'
import { formatearNumero } from '@/lib/formato'
import { cn } from '@/lib/utils'

const COLUMNAS = ['identificacion', 'nombres', 'apellidos', 'fecha_nacimiento']
const EXTENSIONES = ['csv', 'xlsx']

const ESTADOS = {
  CREADA: { texto: 'Creada', clase: '' },
  OMITIDA: { texto: 'Omitida', clase: 'text-muted-foreground' },
  ERROR: { texto: 'Con error', clase: 'border-destructive/40 text-destructive' },
}

const TODAS = 'TODAS'

/**
 * Carga masiva de usuarios comunes desde un CSV o XLSX, con el resultado de cada fila.
 */
export function CargaMasiva() {
  const consultas = useQueryClient()
  const entrada = useRef(null)
  const [archivo, setArchivo] = useState(null)
  const [errorArchivo, setErrorArchivo] = useState(null)
  const carga = useMutation({
    mutationFn: cargarUsuarios,
    onSuccess: ({ data }) => {
      const { creadas, omitidas, con_error: conError } = data.resumen
      toast.success(`Carga procesada: ${creadas} creadas, ${omitidas} omitidas y ${conError} con error.`)
      consultas.invalidateQueries({ queryKey: ['usuarios'] })
      consultas.invalidateQueries({ queryKey: ['dashboard'] })
    },
    onError: (error) => {
      if (error.errores?.archivo) {
        setErrorArchivo(error.errores.archivo[0])
      }
    },
  })

  function alElegir(evento) {
    const elegido = evento.target.files?.[0] ?? null
    setArchivo(elegido)
    setErrorArchivo(null)
    carga.reset()
  }

  function alEnviar(evento) {
    evento.preventDefault()

    if (!archivo) {
      setErrorArchivo('Seleccione un archivo.')
      entrada.current?.focus()
      return
    }

    if (!EXTENSIONES.includes(archivo.name.split('.').pop().toLowerCase())) {
      setErrorArchivo('El archivo debe ser CSV o XLSX.')
      entrada.current?.focus()
      return
    }

    carga.mutate(archivo)
  }

  // Un rechazo del archivo completo (columnas, filas) se muestra aparte del error del campo
  const rechazo = carga.isError && !carga.error.errores?.archivo ? carga.error : null

  return (
    <div className="space-y-6">
      <EncabezadoPagina titulo="Carga masiva" descripcion="Cree usuarios comunes desde un archivo CSV o XLSX." />

      <Card>
        <CardHeader>
          <CardTitle>
            <h2>Archivo</h2>
          </CardTitle>
          <CardDescription>
            La primera fila debe tener los encabezados de las columnas. Cada fila se valida con las mismas reglas del
            formulario de usuarios.
          </CardDescription>
        </CardHeader>
        <CardContent className="space-y-5">
          <div className="space-y-2 text-sm">
            <p className="font-medium">Columnas</p>
            <ul className="flex flex-wrap gap-2" aria-label="Columnas del archivo">
              {COLUMNAS.map((columna) => (
                <li key={columna}>
                  <code className="rounded-sm border bg-muted px-1.5 py-0.5 font-mono text-xs">{columna}</code>
                </li>
              ))}
            </ul>
            <ul className="list-disc space-y-1 pl-5 text-muted-foreground">
              <li>Fecha de nacimiento como AAAA-MM-DD o DD/MM/AAAA. El usuario y el correo se generan automáticamente.</li>
              <li>Cada usuario creado recibe un enlace de registro para definir su contraseña: compártalo con él.</li>
              <li>
                Las filas cuya identificación ya está registrada se omiten: puede volver a subir el mismo archivo sin
                duplicar usuarios.
              </li>
              <li>Hasta 1 000 filas y 5 MB por archivo.</li>
            </ul>
            <div className="flex flex-wrap gap-2 pt-1">
              <Button variant="outline" size="sm" asChild>
                <a href="/plantillas/usuarios.xlsx" download>
                  <Download aria-hidden="true" />
                  Plantilla XLSX
                </a>
              </Button>
              <Button variant="outline" size="sm" asChild>
                <a href="/plantillas/usuarios.csv" download>
                  <Download aria-hidden="true" />
                  Plantilla CSV
                </a>
              </Button>
            </div>
          </div>

          <form id="formulario-carga" onSubmit={alEnviar} noValidate>
            <CampoFormulario
              id="archivo"
              etiqueta="Archivo a procesar"
              error={errorArchivo}
              descripcion="Formatos aceptados: CSV (separado por coma o punto y coma) y XLSX."
            >
              {(accesibilidad) => (
                <Input
                  {...accesibilidad}
                  ref={entrada}
                  type="file"
                  accept=".csv,.xlsx"
                  onChange={alElegir}
                  disabled={carga.isPending}
                  className="max-w-md"
                />
              )}
            </CampoFormulario>
          </form>
        </CardContent>
        <CardFooter className="flex-wrap justify-end gap-3">
          {carga.isPending && (
            <p className="text-sm text-muted-foreground" role="status">
              Procesando el archivo. Un archivo de 1 000 filas tarda alrededor de un minuto.
            </p>
          )}
          <Button type="submit" form="formulario-carga" disabled={carga.isPending}>
            {carga.isPending ? <LoaderCircle className="animate-spin" aria-hidden="true" /> : <Upload aria-hidden="true" />}
            Procesar archivo
          </Button>
        </CardFooter>
      </Card>

      {rechazo && (
        <Alert variant="destructive">
          <AlertTitle>No se procesó el archivo</AlertTitle>
          <AlertDescription>
            <p>{rechazo.message}</p>
            {rechazo.referencia && <p className="font-mono text-xs">Referencia: {rechazo.referencia}</p>}
          </AlertDescription>
        </Alert>
      )}

      {carga.isSuccess && <Resultado datos={carga.data.data} />}
    </div>
  )
}

function Resultado({ datos }) {
  const [filtro, setFiltro] = useState(TODAS)
  const { resumen } = datos
  const filas = filtro === TODAS ? datos.filas : datos.filas.filter((fila) => fila.estado === filtro)

  return (
    <Card>
      <CardHeader>
        <CardTitle>
          <h2>Resultado</h2>
        </CardTitle>
        <CardDescription>Las filas se numeran como en la hoja: la fila 1 es el encabezado.</CardDescription>
      </CardHeader>
      <CardContent className="space-y-5">
        <dl className="grid grid-cols-2 gap-px overflow-hidden rounded-md border bg-border sm:grid-cols-4">
          <Cifra etiqueta="Filas procesadas" valor={resumen.total} />
          <Cifra etiqueta="Creadas" valor={resumen.creadas} />
          <Cifra etiqueta="Omitidas" valor={resumen.omitidas} />
          <Cifra etiqueta="Con error" valor={resumen.con_error} destacar={resumen.con_error > 0} />
        </dl>

        <div className="flex items-center gap-3">
          <label htmlFor="filtro-resultado" className="text-sm text-muted-foreground">
            Mostrar
          </label>
          <Select value={filtro} onValueChange={setFiltro}>
            <SelectTrigger id="filtro-resultado" className="w-44">
              <SelectValue />
            </SelectTrigger>
            <SelectContent>
              <SelectItem value={TODAS}>Todas las filas</SelectItem>
              <SelectItem value="ERROR">Con error</SelectItem>
              <SelectItem value="OMITIDA">Omitidas</SelectItem>
              <SelectItem value="CREADA">Creadas</SelectItem>
            </SelectContent>
          </Select>
        </div>

        <div className="overflow-x-auto rounded-md border">
          <Table aria-label="Resultado por fila">
            <TableHeader>
              <TableRow>
                <TableHead className="w-16">Fila</TableHead>
                <TableHead>Identificación</TableHead>
                <TableHead>Usuario</TableHead>
                <TableHead>Resultado</TableHead>
                <TableHead>Detalle</TableHead>
              </TableRow>
            </TableHeader>
            <TableBody>
              {filas.length === 0 && (
                <TableRow>
                  <TableCell colSpan={5} className="py-6 text-center text-muted-foreground">
                    No hay filas con este resultado.
                  </TableCell>
                </TableRow>
              )}
              {filas.map((fila) => (
                <TableRow key={fila.fila} className="align-top">
                  <TableCell className="tabular-nums">{fila.fila}</TableCell>
                  <TableCell className="font-mono text-xs">{fila.identificacion || '—'}</TableCell>
                  <TableCell>{fila.usuario || '—'}</TableCell>
                  <TableCell>
                    <Badge variant="outline" className={cn('font-normal', ESTADOS[fila.estado]?.clase)}>
                      {ESTADOS[fila.estado]?.texto ?? fila.estado}
                    </Badge>
                  </TableCell>
                  <TableCell className="whitespace-normal">
                    {/* min-width no aplica a una celda: el ancho mínimo va en su contenido */}
                    <div className="min-w-72">
                      <Detalle fila={fila} />
                    </div>
                  </TableCell>
                </TableRow>
              ))}
            </TableBody>
          </Table>
        </div>
      </CardContent>
    </Card>
  )
}

function Detalle({ fila }) {
  if (fila.estado === 'CREADA') {
    return (
      <div className="space-y-1">
        <div>
          Correo asignado: <span className="font-mono text-xs">{fila.correo}</span>
        </div>
        <div>
          Enlace de registro: <span className="font-mono text-xs break-all select-all">{fila.enlace_registro}</span>
        </div>
      </div>
    )
  }

  if (fila.errores) {
    return (
      <ul className="space-y-1">
        {Object.entries(fila.errores).map(([columna, mensajes]) => (
          <li key={columna}>
            <code className="font-mono text-xs">{columna}</code>: {mensajes.join(' ')}
          </li>
        ))}
      </ul>
    )
  }

  return <span className="text-muted-foreground">{fila.mensaje}</span>
}

function Cifra({ etiqueta, valor, destacar = false }) {
  return (
    <div className="flex flex-col gap-1 bg-card p-4">
      <dt className="text-sm text-muted-foreground">{etiqueta}</dt>
      <dd className={cn('text-2xl font-semibold tabular-nums', destacar && 'text-destructive')}>{formatearNumero(valor)}</dd>
    </div>
  )
}
