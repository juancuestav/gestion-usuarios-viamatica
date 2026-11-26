# Gestión de Usuarios

API REST para autenticación y administración de usuarios (Laravel + PostgreSQL) y su interfaz web (React).

## Instalación con Docker

Requisitos: Docker con el plugin Compose v2. Puertos libres: 8088, 5432, 8025 y 1025 (se cambian en `.env`).

```bash
git clone <url-del-repositorio> gestion-usuarios
cd gestion-usuarios
./scripts/instalar.sh
```

El script crea `.env`, genera la clave de la aplicación, construye y levanta los servicios, y aplica las migraciones con los datos de demostración. Se puede ejecutar de nuevo sin duplicar datos.

| Servicio | URL |
|---|---|
| Aplicación | http://localhost:8088 |
| Correos de prueba (Mailpit) | http://localhost:8025 |

| Usuario | Contraseña | Rol |
|---|---|---|
| `Admin2026` | `Admin#2026` | Administrador |
| `Soporte2026` | `Soporte#2026` | Administrador |
| `JPiguave01` (jpiguavel@mail.com) | `Usuario#2026` | Usuario común |
| `AZambrano03` | `Usuario#2026` | Usuario común, bloqueado |

Los demás usuarios comunes de demostración también usan `Usuario#2026`.

Servicios: `db` (PostgreSQL 17), `api` (php-fpm), `scheduler` (tareas programadas), `web` (nginx con el frontend compilado, que pasa `/api` a php-fpm) y `mailpit`.

```bash
docker compose logs -f api                      # logs de la API (también en storage/logs)
docker compose exec api php artisan test        # pruebas del backend contra la base de pruebas
docker compose down                             # detener (con -v también borra los datos)
```

Pruebas de punta a punta (Playwright, con el Chrome instalado) contra el stack de Docker. Reinician la base con los datos de demostración antes de correr:

```bash
cd frontend
npm install
npm run e2e                     # CAPTURAS=1 npm run e2e guarda capturas en docs/evidencias/capturas
```

Concurrencia y plan de ejecución (con el stack de Docker levantado; requieren `curl` y `jq`):

```bash
./scripts/concurrencia/ejecutar-todo.sh       # sesión única, correos, bloqueo y token en paralelo
docker compose exec -T db psql -U gestion -d gestion_usuarios < backend/database/sql/04_explain_indice.sql
```

## Estructura

```
backend/    API REST (Laravel)
frontend/   Interfaz web (React + Vite)
docker/     Configuración de los contenedores
docs/       Documentación técnica, decisiones y evidencias
```

## Entorno de desarrollo

Para trabajar en el código sin reconstruir imágenes: la base y el correo en Docker, la API y el frontend en el equipo.

Base de datos (PostgreSQL 17) y servidor de correo de pruebas (Mailpit):

```bash
cp .env.example .env
docker compose up -d db mailpit
```

- PostgreSQL queda en `localhost:5432` con la base `gestion_usuarios` y la base de pruebas `gestion_usuarios_test`.
- Los correos que envía la aplicación se ven en http://localhost:8025.

API:

```bash
cd backend
composer setup        # instala dependencias, crea .env, genera la clave y migra
php artisan serve     # http://localhost:8000
php artisan test      # pruebas automatizadas
```

Frontend:

```bash
cd frontend
npm install
npm run dev           # http://localhost:5173 (pasa /api a localhost:8000)
npm test              # pruebas de componentes
```
