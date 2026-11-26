// Las fechas llegan en UTC y se muestran en la hora de Ecuador continental
const ZONA_HORARIA = 'America/Guayaquil'

const fechaHora = new Intl.DateTimeFormat('es-EC', {
  dateStyle: 'medium',
  timeStyle: 'short',
  timeZone: ZONA_HORARIA,
})

const fechaLocal = new Intl.DateTimeFormat('es-EC', { dateStyle: 'medium', timeZone: ZONA_HORARIA })

const soloFecha = new Intl.DateTimeFormat('es-EC', { dateStyle: 'medium', timeZone: 'UTC' })

export function formatearFechaHora(iso) {
  return iso ? fechaHora.format(new Date(iso)) : '—'
}

/**
 * Día local de un instante (por ejemplo, el inicio de un periodo del dashboard).
 */
export function formatearDiaLocal(iso) {
  return iso ? fechaLocal.format(new Date(iso)) : '—'
}

/**
 * Fecha sin hora (AAAA-MM-DD), por ejemplo la fecha de nacimiento: no se convierte
 * de zona horaria para que no cambie de día.
 */
export function formatearFecha(fecha) {
  return fecha ? soloFecha.format(new Date(`${fecha}T00:00:00Z`)) : '—'
}

export function formatearNumero(valor) {
  return new Intl.NumberFormat('es-EC').format(valor ?? 0)
}
