#!/usr/bin/env bash
# Recuperación: el mismo enlace usado dos veces al mismo tiempo.
# Esperado: 1 respuesta 200 y 1 respuesta 422 (el token es de un solo uso).
source "$(dirname "$0")/comun.sh"

echo "== Token de recuperación usado dos veces en paralelo"
creado="$(crear_usuario "$(token_admin)" 'Pedro Pablo' 'Quiñónez Bravo')"
correo="$(jq -r '.data.mail' <<<"$creado")"
usuario="$(jq -r '.data.user_name' <<<"$creado")"

# Solo cuenta un correo recibido después de la solicitud: Mailpit puede guardar
# correos anteriores para la misma dirección (por ejemplo, tras reiniciar la base)
desde="$(date -u +%Y-%m-%dT%H:%M:%S)"
json -X POST "$API/auth/recuperar" -d "{\"identificador\":\"$usuario\"}" > /dev/null

# El correo se envía después de responder: se espera a que llegue a Mailpit
token=""
for _ in $(seq 20); do
    id_mensaje="$(curl -s "$MAILPIT/api/v1/search" --get --data-urlencode "query=to:\"$correo\"" \
        | jq -r --arg desde "$desde" '[.messages[] | select(.Created >= $desde)][0].ID // empty')"
    if [[ -n "$id_mensaje" ]]; then
        token="$(curl -s "$MAILPIT/api/v1/message/$id_mensaje" | jq -r '.Text' | grep -oE 'token=[A-Za-z0-9]+' | head -1 | cut -d= -f2)"
        break
    fi
    sleep 0.5
done
[[ -n "$token" ]] || { echo "No llegó el correo de recuperación a Mailpit" >&2; exit 1; }

cuerpo="{\"token\":\"$token\",\"password\":\"Nueva#Clave2026\",\"password_confirmation\":\"Nueva#Clave2026\"}"
seq 2 | xargs -P 2 -I{} curl -s -o /dev/null -w '%{http_code}\n' -X POST "$API/auth/restablecer" \
    -H 'Accept: application/json' -H 'Content-Type: application/json' -d "$cuerpo" > "$TEMPORAL/codigos"

verificar "respuestas 200" "$(grep -c '^200$' "$TEMPORAL/codigos")" 1
verificar "respuestas 422" "$(grep -c '^422$' "$TEMPORAL/codigos")" 1
terminar
