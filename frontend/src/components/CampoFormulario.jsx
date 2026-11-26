import { Field, FieldDescription, FieldError, FieldLabel } from '@/components/ui/field'

/**
 * Etiqueta, control, ayuda y error de un campo, con aria-invalid y
 * aria-describedby conectados para los lectores de pantalla.
 *
 * children recibe las propiedades de accesibilidad que debe llevar el control.
 */
export function CampoFormulario({ id, etiqueta, error, descripcion, children }) {
  const idError = `${id}-error`
  const idDescripcion = `${id}-descripcion`
  const describe = [descripcion && idDescripcion, error && idError].filter(Boolean).join(' ') || undefined

  return (
    <Field data-invalid={error ? true : undefined}>
      <FieldLabel htmlFor={id}>{etiqueta}</FieldLabel>
      {children({ id, 'aria-invalid': error ? true : undefined, 'aria-describedby': describe })}
      {descripcion &&
        (typeof descripcion === 'string' ? (
          <FieldDescription id={idDescripcion}>{descripcion}</FieldDescription>
        ) : (
          // Una ayuda con estructura (por ejemplo, una lista) no puede ir dentro de un <p>
          <div id={idDescripcion}>{descripcion}</div>
        ))}
      {error && <FieldError id={idError}>{error}</FieldError>}
    </Field>
  )
}
