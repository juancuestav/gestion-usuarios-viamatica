import { useState } from 'react'
import { useLocation, useNavigate } from 'react-router'
import { useAuth } from '@/auth/contexto'
import { Alert, AlertDescription } from '@/components/ui/alert'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { Label } from '@/components/ui/label'

export function Login() {
  const { ingresar } = useAuth()
  const navegar = useNavigate()
  const ubicacion = useLocation()
  const [error, setError] = useState(null)
  const [enviando, setEnviando] = useState(false)

  async function enviar(evento) {
    evento.preventDefault()
    const datos = new FormData(evento.currentTarget)
    setEnviando(true)
    setError(null)

    try {
      await ingresar({ identificador: datos.get('identificador'), password: datos.get('password') })
      navegar(ubicacion.state?.desde ?? '/', { replace: true })
    } catch (e) {
      setError(e.message)
    } finally {
      setEnviando(false)
    }
  }

  return (
    <form onSubmit={enviar} className="space-y-4">
      <h1 className="text-lg font-semibold">Ingresar</h1>
      {error && (
        <Alert variant="destructive">
          <AlertDescription>{error}</AlertDescription>
        </Alert>
      )}
      <div className="space-y-2">
        <Label htmlFor="identificador">Usuario o correo</Label>
        <Input id="identificador" name="identificador" autoComplete="username" />
      </div>
      <div className="space-y-2">
        <Label htmlFor="password">Contraseña</Label>
        <Input id="password" name="password" type="password" autoComplete="current-password" />
      </div>
      <Button type="submit" className="w-full" disabled={enviando}>
        Ingresar
      </Button>
    </form>
  )
}
