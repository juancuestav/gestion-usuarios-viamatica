# Operación en Linux

## Opción 1: Docker (recomendada)

Requisitos: Docker Engine 24 o superior con el plugin Compose v2, y un usuario con permiso sobre Docker (grupo `docker`).

```bash
./scripts/instalar.sh        # idempotente: se puede volver a ejecutar
docker compose ps            # estado de los servicios
docker compose down          # detener; con -v también borra la base
```

El script verifica Docker y los puertos, crea `.env` con una `APP_KEY` nueva, construye las imágenes, espera los healthchecks y aplica migraciones y datos de demostración.

## Opción 2: instalación nativa (Ubuntu 24.04)

Probada con PHP 8.4 en el equipo y PostgreSQL 17 en Docker. Los comandos `apt` corresponden a una instalación limpia de Ubuntu.

### Paquetes

```bash
sudo apt install -y software-properties-common
sudo add-apt-repository -y ppa:ondrej/php
sudo apt install -y php8.4-fpm php8.4-cli php8.4-pgsql php8.4-intl php8.4-zip php8.4-mbstring php8.4-xml php8.4-curl \
                    nginx postgresql-17 postgresql-contrib-17 unzip
curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
# Node 22 o superior para compilar el frontend
```

PostgreSQL 17 viene del repositorio oficial (`apt.postgresql.org`). `postgresql-contrib` incluye `btree_gist`, que crea la migración.

### Base de datos

```bash
sudo -u postgres psql <<'SQL'
CREATE ROLE gestion LOGIN PASSWORD 'cambiar-esta-clave';
CREATE DATABASE gestion_usuarios OWNER gestion;
CREATE DATABASE gestion_usuarios_test OWNER gestion;   -- solo si se correrán las pruebas
SQL
```

El usuario es dueño de la base, así que puede crear la extensión `btree_gist` (es *trusted*) sin ser superusuario.

### Aplicación

```bash
sudo mkdir -p /var/www/gestion-usuarios && sudo chown "$USER": /var/www/gestion-usuarios
git clone <url-del-repositorio> /var/www/gestion-usuarios
cd /var/www/gestion-usuarios/backend
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
# Editar .env: APP_ENV=production, APP_DEBUG=false, DB_*, FRONTEND_URL, MAIL_*, SESION_COOKIE_SEGURA=true con HTTPS
php artisan migrate --seed --force
php artisan config:cache && php artisan route:cache

cd ../frontend && npm ci && npm run build      # genera frontend/dist
```

### Permisos

php-fpm corre como `www-data` y solo necesita escribir en `storage` y `bootstrap/cache`:

```bash
cd /var/www/gestion-usuarios/backend
sudo chown -R "$USER":www-data storage bootstrap/cache
sudo find storage bootstrap/cache -type d -exec chmod 2775 {} \;
sudo find storage bootstrap/cache -type f -exec chmod 664 {} \;
sudo chown "$USER":www-data .env && chmod 640 .env     # contiene la clave y la contraseña de la base
```

El resto del código queda de solo lectura para `www-data`.

### nginx y php-fpm

Se usa la misma configuración de `docker/web/nginx.conf`, cambiando `root` por `/var/www/gestion-usuarios/frontend/dist`, `fastcgi_pass` por `unix:/run/php/php8.4-fpm.sock` y `SCRIPT_FILENAME` por `/var/www/gestion-usuarios/backend/public/index.php`. En `/etc/php/8.4/fpm/pool.d/www.conf` se ajustan los valores de `docker/api/www.conf` (`pm.max_children = 20`), y en `php.ini` los de `docker/api/php.ini` (`upload_max_filesize = 5M`, `max_execution_time = 120`).

```bash
sudo nginx -t && sudo systemctl reload nginx php8.4-fpm
```

### Tareas programadas

`sesiones:sincronizar` debe correr cada minuto. Con cron:

```bash
echo '* * * * * www-data cd /var/www/gestion-usuarios/backend && php artisan schedule:run >> /dev/null 2>&1' | sudo tee /etc/cron.d/gestion-usuarios
```

## Migraciones

```bash
php artisan migrate:status          # qué migraciones están aplicadas
php artisan migrate --force         # aplicar pendientes en producción
php artisan migrate:fresh --seed    # SOLO en desarrollo: borra todo y vuelve a crear
docker compose exec api php artisan migrate:status    # lo mismo en Docker
```

## Comandos de operación

```bash
php artisan usuarios:desbloquear JPiguave01     # desbloquear una cuenta (incluido un administrador)
php artisan sesiones:sincronizar                # marcar como expiradas las sesiones vencidas
```

## Diagnóstico con logs

Cada respuesta lleva `X-Request-Id`, y el mismo valor aparece como `referencia` en los errores y como `request_id` en el log. Con la referencia que informa un usuario:

```bash
# Docker: logs de la API (también se escriben en storage/logs dentro del volumen logs-api)
docker compose logs --since 1h api | grep 7f8c2a7e-0d7e-4b4e-9a53-1f0c1b2d9e10
docker compose exec api sh -c 'grep -h "7f8c2a7e" storage/logs/laravel-*.log'

# Instalación nativa: un archivo por día, se conservan 14
tail -f storage/logs/laravel-$(date +%F).log
grep -n "production.ERROR" storage/logs/laravel-*.log | tail -20
journalctl -u php8.4-fpm --since "1 hour ago"
sudo tail -f /var/log/nginx/error.log

# PostgreSQL
docker compose logs --since 1h db
sudo tail -f /var/log/postgresql/postgresql-17-main.log
```

Consultas útiles en la base:

```sql
-- Intentos fallidos recientes de una cuenta
SELECT fecha, resultado, ip FROM intentos_login
 WHERE id_usuario = (SELECT id_usuario FROM usuarios WHERE user_name = 'JPiguave01')
 ORDER BY fecha DESC LIMIT 20;

-- Sesiones vigentes
SELECT u.user_name, s.fecha_ingreso, s.fecha_cierre AS expira, s.ip
  FROM sessions s JOIN usuarios u USING (id_usuario)
 WHERE s.fecha_cierre > now() AT TIME ZONE 'UTC';

-- Acciones administrativas de hoy
SELECT fecha, accion, entidad, id_entidad, datos FROM auditoria
 WHERE fecha >= date_trunc('day', now() AT TIME ZONE 'UTC') ORDER BY fecha DESC;
```
