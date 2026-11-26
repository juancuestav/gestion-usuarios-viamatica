#!/usr/bin/env bash
# Sesión única: 10 ingresos simultáneos con las mismas credenciales.
# Esperado: exactamente 1 respuesta 200 y 9 respuestas 409 (sesión activa).
source "$(dirname "$0")/comun.sh"

echo "== 10 ingresos simultáneos de la misma cuenta"
usuario="$(crear_usuario "$(token_admin)" 'Carlos Andrés' 'Vera Mendoza' | jq -r '.data.user_name')"

seq 10 | xargs -P 10 -I{} curl -s -o /dev/null -w '%{http_code}\n' -X POST "$API/auth/login" \
    -H 'Accept: application/json' -H 'Content-Type: application/json' \
    -d "{\"identificador\":\"$usuario\",\"password\":\"$CLAVE_PRUEBA\"}" > "$TEMPORAL/codigos"

verificar "respuestas 200" "$(grep -c '^200$' "$TEMPORAL/codigos")" 1
verificar "respuestas 409" "$(grep -c '^409$' "$TEMPORAL/codigos")" 9
terminar
