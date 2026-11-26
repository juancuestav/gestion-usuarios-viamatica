#!/usr/bin/env bash
# Bloqueo: 5 intentos fallidos simultáneos sobre la misma cuenta.
# Esperado: el contador no pierde incrementos ni pasa de 3, y la cuenta queda bloqueada.
source "$(dirname "$0")/comun.sh"

echo "== 5 intentos fallidos simultáneos"
token="$(token_admin)"
creado="$(crear_usuario "$token" 'Lucía Fernanda' 'Intriago Solórzano')"
id="$(jq -r '.data.id' <<<"$creado")"
usuario="$(jq -r '.data.user_name' <<<"$creado")"

seq 5 | xargs -P 5 -I{} curl -s -o /dev/null -w '%{http_code}\n' -X POST "$API/auth/login" \
    -H 'Accept: application/json' -H 'Content-Type: application/json' \
    -d "{\"identificador\":\"$usuario\",\"password\":\"Incorrecta#1\"}" > "$TEMPORAL/codigos"

cuenta="$(json "$API/usuarios/$id" -H "Authorization: Bearer $token")"
verificar "respuestas 401" "$(grep -c '^401$' "$TEMPORAL/codigos")" 5
verificar "intentos fallidos" "$(jq -r '.data.intentos_fallidos' <<<"$cuenta")" 3
verificar "estado" "$(jq -r '.data.status' <<<"$cuenta")" BLOQUEADO
terminar
