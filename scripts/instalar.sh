#!/usr/bin/env bash
# Instala y levanta el sistema completo con Docker. Se puede ejecutar varias veces:
# no sobrescribe el .env, conserva los datos y los seeders no duplican registros.
set -euo pipefail

cd "$(dirname "$0")/.."

error() { echo "Error: $*" >&2; exit 1; }
paso() { echo "==> $*"; }

paso "Verificando requisitos"
command -v docker >/dev/null || error "Docker no está instalado."
docker compose version >/dev/null 2>&1 || error "Falta el plugin docker compose (Docker Compose v2)."
docker info >/dev/null 2>&1 || error "No se puede conectar con Docker. ¿El servicio está iniciado y su usuario tiene permiso?"

if [[ ! -f .env ]]; then
    paso "Creando .env desde .env.example"
    cp .env.example .env
fi

if ! grep -qE '^APP_KEY=base64:.+' .env; then
    paso "Generando APP_KEY"
    clave="base64:$(head -c 32 /dev/urandom | base64)"
    if grep -q '^APP_KEY=' .env; then
        sed -i.bak "s|^APP_KEY=.*|APP_KEY=${clave}|" .env && rm -f .env.bak
    else
        echo "APP_KEY=${clave}" >> .env
    fi
fi

# Valor de una variable del .env, o el predeterminado
valor() { local v; v=$(grep -E "^$1=" .env | tail -1 | cut -d= -f2-); echo "${v:-$2}"; }

# Un puerto ocupado solo es un problema si no lo usa este mismo proyecto
verificar_puerto() {
    local servicio=$1 puerto=$2
    if [[ -n "$(docker compose ps -q "$servicio" 2>/dev/null)" ]]; then
        return
    fi
    if (exec 3<>"/dev/tcp/127.0.0.1/${puerto}") 2>/dev/null; then
        error "El puerto ${puerto} (${servicio}) está ocupado. Cámbielo en .env y vuelva a ejecutar."
    fi
}

verificar_puerto web "$(valor APP_PUERTO 8088)"
verificar_puerto db "$(valor DB_PUERTO 5432)"
verificar_puerto mailpit "$(valor MAILPIT_PUERTO_WEB 8025)"
verificar_puerto mailpit "$(valor MAILPIT_PUERTO_SMTP 1025)"

paso "Construyendo y levantando los servicios (la primera vez tarda unos minutos)"
docker compose up -d --build --wait

paso "Aplicando migraciones y datos de demostración"
docker compose exec -T api php artisan migrate --seed --force

puerto=$(valor APP_PUERTO 8088)
cat <<FIN

Listo.
  Aplicación:  http://localhost:${puerto}
  Correos:     http://localhost:$(valor MAILPIT_PUERTO_WEB 8025)  (Mailpit, recuperación de contraseña)

  Administrador:   Admin2026 / Admin#2026
  Administrador:   Soporte2026 / Soporte#2026
  Usuario común:   JPiguave01 / Usuario#2026

  Logs:     docker compose logs -f api
  Detener:  docker compose down      (agregue -v para borrar también los datos)
FIN
