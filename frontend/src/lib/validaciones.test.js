import { describe, expect, it } from 'vitest'
import { reglaIdentificacion, reglaPassword, reglaUsuario } from '@/lib/validaciones'

const mensajes = (regla, valor) => {
  const resultado = regla.safeParse(valor)
  return resultado.success ? [] : resultado.error.issues.map((problema) => problema.message)
}

describe('reglas del enunciado en el formulario', () => {
  it('usuario: 8 a 20 alfanuméricos, una mayúscula y un número', () => {
    expect(mensajes(reglaUsuario, 'JPiguave01')).toEqual([])
    expect(mensajes(reglaUsuario, 'Corto1A')).toContain('El usuario debe tener entre 8 y 20 caracteres, solo letras y números.')
    expect(mensajes(reglaUsuario, 'Usuario_2026')).toContain('El usuario debe tener entre 8 y 20 caracteres, solo letras y números.')
    expect(mensajes(reglaUsuario, 'usuario2026')).toContain('El usuario debe tener al menos una letra mayúscula.')
    expect(mensajes(reglaUsuario, 'UsuarioNuevo')).toContain('El usuario debe tener al menos un número.')
  })

  it('contraseña: 8 o más, una mayúscula, un signo y sin espacios', () => {
    expect(mensajes(reglaPassword, 'Usuario#2026')).toEqual([])
    expect(mensajes(reglaPassword, 'Corta#1')).toContain('La contraseña debe tener al menos 8 caracteres.')
    expect(mensajes(reglaPassword, 'sinmayuscula#1')).toContain('La contraseña debe tener al menos una letra mayúscula.')
    expect(mensajes(reglaPassword, 'SinSigno2026')).toContain('La contraseña debe tener al menos un signo, por ejemplo # $ % & *.')
    expect(mensajes(reglaPassword, 'Con Espacio#1')).toContain('La contraseña no debe contener espacios.')
  })

  it('identificación: 10 dígitos sin cuatro iguales seguidos (acepta la cédula del enunciado)', () => {
    expect(mensajes(reglaIdentificacion, '1203574901')).toEqual([])
    expect(mensajes(reglaIdentificacion, '120357490')).toContain('La identificación debe tener exactamente 10 dígitos.')
    expect(mensajes(reglaIdentificacion, '0912222234')).toContain(
      'La identificación no puede tener cuatro dígitos iguales consecutivos.',
    )
  })
})
