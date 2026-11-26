import { Suspense } from 'react'
import { LoaderCircle, LogOut } from 'lucide-react'
import { NavLink, Outlet, useLocation } from 'react-router'
import { useAuth } from '@/auth/contexto'
import { Button } from '@/components/ui/button'
import {
  Sidebar,
  SidebarContent,
  SidebarFooter,
  SidebarGroup,
  SidebarGroupContent,
  SidebarHeader,
  SidebarInset,
  SidebarMenu,
  SidebarMenuButton,
  SidebarMenuItem,
  SidebarProvider,
  SidebarTrigger,
  useSidebar,
} from '@/components/ui/sidebar'
import { iconoDe } from '@/lib/iconos'

/**
 * Pantallas con sesión. El menú se dibuja con las opciones que devuelve la API
 * (GET /menu), que las arma desde la base de datos según el rol.
 * En móvil el menú se abre como panel lateral. Al abrir una pantalla, su
 * encabezado recibe el foco (ver EncabezadoPagina).
 */
export function AppLayout() {
  return (
    <SidebarProvider>
      <a
        href="#contenido"
        className="sr-only z-50 rounded bg-background px-3 py-2 text-sm focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:ring-2 focus:ring-ring"
      >
        Saltar al contenido
      </a>

      <MenuLateral />

      <SidebarInset>
        <header className="flex h-14 items-center gap-3 border-b px-4 md:px-6">
          <SidebarTrigger aria-label="Mostrar u ocultar el menú" />
          <span className="text-xs font-medium tracking-[0.12em] text-muted-foreground uppercase md:hidden">
            Gestión de Usuarios
          </span>
        </header>

        <main id="contenido" className="flex-1 px-4 py-6 md:px-8 md:py-8">
          <div className="mx-auto w-full max-w-6xl">
            <Suspense fallback={<CargandoSeccion />}>
              <Outlet />
            </Suspense>
          </div>
        </main>
      </SidebarInset>
    </SidebarProvider>
  )
}

function CargandoSeccion() {
  return (
    <div className="flex justify-center py-16" role="status">
      <LoaderCircle className="size-5 animate-spin text-muted-foreground" aria-hidden="true" />
      <span className="sr-only">Cargando</span>
    </div>
  )
}

function MenuLateral() {
  const { usuario, menu, salir } = useAuth()
  const { pathname } = useLocation()
  const { isMobile, setOpenMobile } = useSidebar()
  const nombre = [usuario?.persona?.nombres, usuario?.persona?.apellidos].filter(Boolean).join(' ')

  return (
    <Sidebar>
      <SidebarHeader className="h-14 justify-center border-b px-4">
        <span className="text-xs font-medium tracking-[0.12em] text-muted-foreground uppercase">
          Gestión de Usuarios
        </span>
      </SidebarHeader>

      <SidebarContent>
        <SidebarGroup>
          <SidebarGroupContent>
            <nav aria-label="Menú principal">
              <SidebarMenu>
                {menu.map((opcion) => {
                  const Icono = iconoDe(opcion.icono)
                  const activa = pathname === opcion.ruta || pathname.startsWith(`${opcion.ruta}/`)

                  return (
                    <SidebarMenuItem key={opcion.ruta}>
                      <SidebarMenuButton asChild isActive={activa}>
                        <NavLink to={opcion.ruta} onClick={() => isMobile && setOpenMobile(false)}>
                          <Icono aria-hidden="true" />
                          <span>{opcion.nombre}</span>
                        </NavLink>
                      </SidebarMenuButton>
                    </SidebarMenuItem>
                  )
                })}
              </SidebarMenu>
            </nav>
          </SidebarGroupContent>
        </SidebarGroup>
      </SidebarContent>

      <SidebarFooter className="border-t p-3">
        <div className="space-y-0.5 px-1">
          <p className="truncate text-sm font-medium">{nombre || usuario?.user_name}</p>
          <p className="truncate font-mono text-xs text-muted-foreground">{usuario?.mail}</p>
        </div>
        <Button variant="ghost" size="sm" className="justify-start" onClick={salir}>
          <LogOut aria-hidden="true" />
          Cerrar sesión
        </Button>
      </SidebarFooter>
    </Sidebar>
  )
}
