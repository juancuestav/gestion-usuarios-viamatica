#!/bin/sh
set -e

# Solo se cachean las rutas. La configuración no se cachea: con config:cache,
# Laravel ignora las variables de phpunit.xml y las pruebas que se corren dentro
# del contenedor apuntarían a la base real.
php artisan route:cache --no-ansi -q

exec "$@"
