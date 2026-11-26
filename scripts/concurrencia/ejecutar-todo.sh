#!/usr/bin/env bash
# Ejecuta los cuatro escenarios de concurrencia y termina con error si alguno falla.
set -uo pipefail
cd "$(dirname "$0")"

fallos=0
for script in 0*.sh; do
    bash "$script" || fallos=$((fallos + 1))
    echo
done

if (( fallos > 0 )); then
    echo "$fallos escenario(s) con fallas."
    exit 1
fi
echo "Los 4 escenarios cumplen lo esperado."
