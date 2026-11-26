import { execSync } from 'node:child_process'
import path from 'node:path'

/**
 * Deja la base en un estado conocido: esquema desde cero, datos de demostración y
 * límites de tasa reiniciados. E2E_SIN_REINICIO=1 lo omite (por ejemplo, contra un
 * entorno que no es el de Docker de este repositorio).
 */
export default function preparacionGlobal() {
  if (process.env.E2E_SIN_REINICIO) {
    return
  }

  const raiz = path.resolve(import.meta.dirname, '../..')
  const artisan = (comando) => execSync(`docker compose exec -T api php artisan ${comando}`, { cwd: raiz, stdio: 'pipe' })

  artisan('migrate:fresh --seed --force')
  artisan('cache:clear')
}
