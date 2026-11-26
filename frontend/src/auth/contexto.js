import { createContext, useContext } from 'react'

export const ContextoAuth = createContext(null)

export function useAuth() {
  const contexto = useContext(ContextoAuth)

  if (contexto === null) {
    throw new Error('useAuth debe usarse dentro de AuthProvider')
  }

  return contexto
}
