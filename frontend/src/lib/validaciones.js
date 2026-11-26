import { z } from 'zod'

// La CSP del sitio no permite eval: zod no intenta compilar validadores con new Function
z.config({ jitless: true })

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

// Estructural: el correo se forma con la inicial del nombre y el apellido
const nombreOApellido = (campo) =>
  z
    .string()
    .trim()
    .min(1, `El campo ${campo} es obligatorio.`)
    .max(60, `El campo ${campo} no debe tener más de 60 caracteres.`)
    .regex(/\p{L}/u, `El campo ${campo} debe contener al menos una letra.`)

const fechaNacimiento = z.string().regex(/^\d{4}-\d{2}-\d{2}$/, 'Ingrese una fecha de nacimiento válida.')

// Al editar, la contraseña es opcional: si se escribe, debe cumplir las reglas
const passwordOpcional = z.string().superRefine((valor, contexto) => {
  if (valor === '') {
    return
  }

  const resultado = reglaPassword.safeParse(valor)
  if (!resultado.success) {
    resultado.error.issues.forEach((problema) => contexto.addIssue({ code: 'custom', message: problema.message }))
  }
})

const confirmacionCoincide = [
  (datos) => datos.password === datos.password_confirmation,
  { path: ['password_confirmation'], error: 'La confirmación de contraseña no coincide.' },
]

/**
 * crear: alta completa · editar: un administrador sobre un usuario común ·
 * propio: datos personales y contraseña propios (exige la contraseña actual para cambiarla).
 */
export function esquemaUsuario(modo) {
  const personales = {
    nombres: nombreOApellido('nombres'),
    apellidos: nombreOApellido('apellidos'),
    fecha_nacimiento: fechaNacimiento,
  }

  if (modo === 'crear') {
    return z
      .object({
        ...personales,
        identificacion: reglaIdentificacion,
        user_name: reglaUsuario,
        password: reglaPassword,
        password_confirmation: z.string(),
      })
      .refine(...confirmacionCoincide)
  }

  if (modo === 'editar') {
    return z
      .object({
        ...personales,
        identificacion: reglaIdentificacion,
        user_name: reglaUsuario,
        password: passwordOpcional,
        password_confirmation: z.string(),
      })
      .refine(...confirmacionCoincide)
  }

  return z
    .object({
      ...personales,
      password_actual: z.string(),
      password: passwordOpcional,
      password_confirmation: z.string(),
    })
    .refine(...confirmacionCoincide)
    .refine((datos) => datos.password === '' || datos.password_actual !== '', {
      path: ['password_actual'],
      error: 'Ingrese su contraseña actual para cambiarla.',
    })
}

export const esquemaRestablecer = z
  .object({
    password: reglaPassword,
    password_confirmation: z.string(),
  })
  .refine((datos) => datos.password === datos.password_confirmation, {
    path: ['password_confirmation'],
    error: 'La confirmación de contraseña no coincide.',
  })
