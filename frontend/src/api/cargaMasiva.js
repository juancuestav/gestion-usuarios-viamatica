import { api } from '@/api/cliente'

export function cargarUsuarios(archivo) {
  const datos = new FormData()
  datos.append('archivo', archivo)

  return api('/cargas-masivas', { metodo: 'POST', cuerpo: datos })
}
