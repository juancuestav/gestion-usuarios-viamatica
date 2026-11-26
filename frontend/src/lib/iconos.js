import { Circle, CircleHelp, House, LayoutDashboard, Upload, UserRound, Users } from 'lucide-react'

/**
 * La columna rol_opciones.icono guarda el nombre de un ícono de Lucide. El mapa es
 * estático para que el empaquetador incluya solo los íconos que se usan.
 */
const ICONOS = {
  house: House,
  'layout-dashboard': LayoutDashboard,
  users: Users,
  'user-round': UserRound,
  upload: Upload,
  'circle-help': CircleHelp,
}

export function iconoDe(nombre) {
  return ICONOS[nombre] ?? Circle
}
