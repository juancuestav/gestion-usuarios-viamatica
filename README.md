# Gestión de Usuarios

API REST para autenticación y administración de usuarios (Laravel + PostgreSQL) y su interfaz web (React).

## Estructura

```
backend/    API REST (Laravel)
frontend/   Interfaz web (React + Vite)
docker/     Configuración de los contenedores
docs/       Documentación técnica, decisiones y evidencias
```

## Entorno de desarrollo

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
