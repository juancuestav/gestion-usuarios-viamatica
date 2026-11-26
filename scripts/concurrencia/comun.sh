#!/usr/bin/env bash
# Funciones compartidas por los scripts de concurrencia. Corren contra el stack de
# Docker (nginx + php-fpm), que atiende solicitudes en paralelo; `php artisan serve`
# no sirve para esto porque atiende una a la vez.
set -euo pipefail

API="${API:-http://localhost:8088/api/v1}"
MAILPIT="${MAILPIT:-http://localhost:8025}"
ADMIN_USUARIO="${ADMIN_USUARIO:-Soporte2026}"
ADMIN_CLAVE="${ADMIN_CLAVE:-Soporte#2026}"
CLAVE_PRUEBA='Concurrencia#2026'

for herramienta in curl jq xargs; do
    command -v "$herramienta" >/dev/null || { echo "Falta $herramienta" >&2; exit 1; }
done

TEMPORAL="$(mktemp -d)"
trap 'rm -rf "$TEMPORAL"' EXIT

json() { curl -s -H 'Accept: application/json' -H 'Content-Type: application/json' "$@"; }

# Token del administrador (forzar: cierra una sesión previa de esa cuenta)
token_admin() {
    json -X POST "$API/auth/login" \
        -d "{\"identificador\":\"$ADMIN_USUARIO\",\"password\":\"$ADMIN_CLAVE\",\"forzar\":true}" | jq -r '.data.token'
}

# Identificación de 10 dígitos sin cuatro dígitos iguales seguidos
identificacion_aleatoria() {
    local valor
    while :; do
        valor="$(printf '%010d' "$(( (RANDOM * 32768 + RANDOM) * 10 + RANDOM % 10 ))" | cut -c1-10)"
        if ! grep -qE '([0-9])\1{3}' <<<"$valor"; then
            echo "$valor"
            return
        fi
    done
}

# Usuario único de 8 a 20 caracteres con mayúscula y número
usuario_aleatorio() { echo "Conc$(date +%s%N | tail -c 9)$((RANDOM % 10))"; }

# crear_usuario <token> <nombres> <apellidos> → imprime la respuesta JSON
crear_usuario() {
    local token=$1 nombres=$2 apellidos=$3
    json -X POST "$API/usuarios" -H "Authorization: Bearer $token" -d "$(jq -n \
        --arg n "$nombres" --arg a "$apellidos" --arg i "$(identificacion_aleatoria)" --arg u "$(usuario_aleatorio)" --arg p "$CLAVE_PRUEBA" \
        '{nombres:$n, apellidos:$a, identificacion:$i, fecha_nacimiento:"1990-01-01", user_name:$u, password:$p, password_confirmation:$p}')"
}

verificar() {
    local descripcion=$1 obtenido=$2 esperado=$3
    if [[ "$obtenido" == "$esperado" ]]; then
        echo "  OK     $descripcion: $obtenido"
    else
        echo "  FALLA  $descripcion: se obtuvo [$obtenido], se esperaba [$esperado]"
        FALLAS=$(( ${FALLAS:-0} + 1 ))
    fi
}

terminar() {
    if (( ${FALLAS:-0} > 0 )); then
        echo "Resultado: ${FALLAS} comprobación(es) fallida(s)."
        exit 1
    fi
    echo "Resultado: todas las comprobaciones se cumplen."
}
