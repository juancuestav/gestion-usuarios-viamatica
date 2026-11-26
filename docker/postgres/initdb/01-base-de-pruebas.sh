#!/bin/sh
# Se ejecuta una sola vez, al crear el volumen de datos.
# Crea la base que usan las pruebas automatizadas junto a la principal.
set -e

psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<-EOSQL
    CREATE DATABASE ${POSTGRES_DB}_test OWNER "$POSTGRES_USER";
EOSQL
