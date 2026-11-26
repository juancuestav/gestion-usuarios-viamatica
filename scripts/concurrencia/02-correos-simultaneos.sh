#!/usr/bin/env bash
# Correo único: 10 altas simultáneas de personas con el mismo nombre.
# Esperado: 10 altas, 10 correos distintos con la misma base y sufijos consecutivos.
source "$(dirname "$0")/comun.sh"

echo "== 10 altas simultáneas de María José Pincay Tomalá"
token="$(token_admin)"
export -f crear_usuario json identificacion_aleatoria usuario_aleatorio
export API CLAVE_PRUEBA

seq 10 | xargs -P 10 -I{} bash -c "crear_usuario '$token' 'María José' 'Pincay Tomalá' | jq -r '.data.mail // .mensaje'" > "$TEMPORAL/correos"

verificar "altas con correo" "$(grep -c '@mail.com$' "$TEMPORAL/correos")" 10
verificar "correos distintos" "$(sort -u "$TEMPORAL/correos" | wc -l | tr -d ' ')" 10
verificar "misma base (mpincayt)" "$(grep -cE '^mpincayt[0-9]*@mail\.com$' "$TEMPORAL/correos")" 10

# Sufijos consecutivos: entre el menor y el mayor no hay huecos
sed -E 's/^mpincayt([0-9]*)@.*/\1/; s/^$/0/' "$TEMPORAL/correos" | sort -n > "$TEMPORAL/sufijos"
menor="$(head -1 "$TEMPORAL/sufijos")"; mayor="$(tail -1 "$TEMPORAL/sufijos")"
verificar "sufijos consecutivos" "$(( mayor - menor + 1 ))" 10
echo "  Correos: $(tr '\n' ' ' < "$TEMPORAL/correos")"
terminar
