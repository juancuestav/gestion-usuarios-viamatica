import { z } from 'zod'

/*
 * Las mismas reglas que valida la API (app/Rules), para avisar mientras se escribe.
 * El servidor sigue siendo la autoridad: sus errores 422 se muestran campo por campo.
 */

export const REGLAS_PASSWORD = [
  { regla: (valor) => valor.length >= 8, texto: 'Al menos 8 caracteres' },
  { regla: (valor) => /\p{Lu}/u.test(valor), texto: 'Al menos una letra mayúscula' },
  { regla: (valor) => /[^\p{L}\p{N}\s]/u.test(valor), texto: 'Al menos un signo, por ejemplo # $ % & *' },
  { regla: (valor) => valor.length > 0 && !/\s/.test(valor), texto: 'Sin espacios' },
]

export const reglaPassword = z
  .string()
  .min(8, 'La contraseña debe tener al menos 8 caracteres.')
  .regex(/\p{Lu}/u, 'La contraseña debe tener al menos una letra mayúscula.')
  .regex(/[^\p{L}\p{N}\s]/u, 'La contraseña debe tener al menos un signo, por ejemplo # $ % & *.')
  .regex(/^\S*$/, 'La contraseña no debe contener espacios.')

export const reglaUsuario = z
  .string()
  .regex(/^[A-Za-z0-9]{8,20}$/, 'El usuario debe tener entre 8 y 20 caracteres, solo letras y números.')
  .regex(/[A-Z]/, 'El usuario debe tener al menos una letra mayúscula.')
  .regex(/[0-9]/, 'El usuario debe tener al menos un número.')

export const reglaIdentificacion = z
  .string()
  .regex(/^[0-9]{10}$/, 'La identificación debe tener exactamente 10 dígitos.')
  .refine((valor) => !/([0-9])\1{3}/.test(valor), 'La identificación no puede tener cuatro dígitos iguales consecutivos.')

const obligatorio = (mensaje) => z.string().trim().min(1, mensaje)

export const esquemaLogin = z.object({
  identificador: obligatorio('Ingrese su usuario o correo.'),
  password: z.string().min(1, 'Ingrese su contraseña.'),
})

export const esquemaRecuperar = z.object({
  identificador: obligatorio('Ingrese su usuario o correo.'),
})

export const esquemaRestablecer = z
  .object({
    password: reglaPassword,
    password_confirmation: z.string(),
  })
  .refine((datos) => datos.password === datos.password_confirmation, {
    path: ['password_confirmation'],
    error: 'La confirmación de contraseña no coincide.',
  })
