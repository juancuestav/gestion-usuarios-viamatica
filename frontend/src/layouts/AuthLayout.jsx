import { Outlet } from 'react-router'

/**
 * Pantallas sin sesión: ingreso y recuperación de contraseña.
 */
export function AuthLayout() {
  return (
    <div className="flex min-h-svh flex-col bg-muted/40">
      <header className="border-b bg-background">
        <div className="mx-auto flex h-14 w-full max-w-5xl items-center px-6">
          <span className="text-xs font-medium tracking-[0.12em] text-muted-foreground uppercase">
            Gestión de Usuarios
          </span>
        </div>
      </header>

      <main className="flex flex-1 items-start justify-center px-4 py-12 sm:items-center sm:py-16">
        <div className="w-full max-w-sm">
          <Outlet />
        </div>
      </main>
    </div>
  )
}
