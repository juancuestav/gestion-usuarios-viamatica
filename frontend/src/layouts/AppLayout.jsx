import { LogOut } from 'lucide-react'
import { Outlet } from 'react-router'
import { useAuth } from '@/auth/contexto'
import { Button } from '@/components/ui/button'

/**
 * Pantallas con sesión.
 */
export function AppLayout() {
  const { usuario, salir } = useAuth()

  return (
    <div className="flex min-h-svh flex-col">
      <header className="border-b">
        <div className="flex h-14 items-center justify-between gap-4 px-6">
          <span className="text-xs font-medium tracking-[0.12em] text-muted-foreground uppercase">
            Gestión de Usuarios
          </span>
          <div className="flex items-center gap-3">
            <span className="text-sm">{usuario?.user_name}</span>
            <Button variant="ghost" size="sm" onClick={salir}>
              <LogOut aria-hidden="true" />
              Salir
            </Button>
          </div>
        </div>
      </header>

      <main id="contenido" className="flex-1 px-6 py-8">
        <Outlet />
      </main>
    </div>
  )
}
