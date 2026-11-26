/**
 * Pasa los errores 422 de la API a los campos del formulario (React Hook Form).
 * Devuelve true si el error tenía errores por campo.
 */
export function aplicarErroresDelServidor(error, setError, campos) {
  const errores = Object.entries(error?.errores ?? {}).filter(([campo]) => campos.includes(campo))

  errores.forEach(([campo, mensajes], indice) => {
    setError(campo, { type: 'server', message: mensajes.join(' ') }, { shouldFocus: indice === 0 })
  })

  return errores.length > 0
}
