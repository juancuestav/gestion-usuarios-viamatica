# Gestión de Usuarios

API REST para autenticación y administración de usuarios (Laravel 13 y PostgreSQL 17) con su interfaz web (React 19).

- **Autenticación.** Ingreso por usuario o por correo, sesión única con opción de cerrar la otra sesión, bloqueo al tercer intento fallido, expiración por inactividad y por tiempo máximo, revocación por un administrador y recuperación de contraseña con un enlace de un solo uso.
- **Usuarios.** Mantenimiento con búsqueda, filtros, orden y paginación en el servidor. Correo generado automáticamente y único aun con altas simultáneas. Carga masiva desde CSV o XLSX.
- **Pantallas.** Login, Bienvenida, Dashboard, Mantenimiento de usuarios (Mis datos para el usuario común) y Carga masiva. El menú se carga desde la base según el rol.
- **Controles.** Permisos por rol y propietario en el servidor, auditoría sin secretos, límites de tasa y respuestas que no revelan si una cuenta existe.

## Instalación con Docker

Requisitos: Docker con el plugin Compose v2. Puertos libres: 8088, 5432, 8025 y 1025 (se cambian en `.env`).

```bash
git clone <url-del-repositorio> gestion-usuarios
cd gestion-usuarios
./scripts/instalar.sh
```

El script verifica los requisitos, crea `.env`, genera la clave de la aplicación, construye y levanta los servicios, y aplica las migraciones con los datos de demostración. Se puede ejecutar de nuevo sin duplicar datos.

| Servicio | URL |
|---|---|
| Aplicación | http://localhost:8088 |
| Correos de prueba (Mailpit), para la recuperación de contraseña | http://localhost:8025 |

### Credenciales de demostración

| Usuario | Contraseña | Rol |
|---|---|---|
| `Admin2026` (gmoraa@mail.com) | `Admin#2026` | Administrador |
| `Soporte2026` (lcedenov@mail.com) | `Soporte#2026` | Administrador |
| `JPiguave01` (jpiguavel@mail.com) | `Usuario#2026` | Usuario común (ejemplo del enunciado) |
| `JPiguave02` (jpiguavel1@mail.com) | `Usuario#2026` | Usuario común (homónimo, correo con sufijo) |
| `AZambrano03` | `Usuario#2026` | Usuario común bloqueado |

Los otros 23 usuarios comunes de demostración también usan `Usuario#2026`. Se puede ingresar con el usuario o con el correo.

### Servicios

`db` (PostgreSQL 17), `api` (php-fpm), `scheduler` (tareas programadas), `web` (nginx con el frontend compilado, que pasa `/api` a php-fpm) y `mailpit`.

```bash
docker compose ps                                 # estado
docker compose logs -f api                        # logs de la API (también en storage/logs)
docker compose exec api php artisan usuarios:desbloquear <usuario>
docker compose down                               # detener; con -v también borra los datos
```

## Pruebas

| Qué | Comando |
|---|---|
| Backend: 181 pruebas contra PostgreSQL (base `gestion_usuarios_test`) | `docker compose exec api php artisan test` |
| Frontend: lint, 45 pruebas de componentes y compilación | `cd frontend && npm install && npm run lint && npm test && npm run build` |
| De punta a punta: 27 pruebas con Playwright y el Chrome instalado (reinician la base) | `cd frontend && npm run e2e` (con `CAPTURAS=1` guarda capturas) |
| Concurrencia: sesión única, correos, bloqueo y token en paralelo (requiere `curl` y `jq`) | `./scripts/concurrencia/ejecutar-todo.sh` |
| Colección de Postman | `postman collection run docs/api/gestion-usuarios.postman_collection.json` |
| Plan de ejecución del índice | `docker compose exec -T db psql -U gestion -d gestion_usuarios < backend/database/sql/04_explain_indice.sql` |

Las salidas de la última ejecución y las capturas de cada pantalla están en [docs/evidencias](docs/evidencias/README.md).

## Documentación

| Documento | Contenido |
|---|---|
| [Arquitectura](docs/arquitectura.md) | Capas del backend y del frontend, servicios de Docker, decisiones transversales |
| [Base de datos](docs/base-de-datos.md) | Traducción del diagrama propuesto, modelo, restricciones, índices con su plan de ejecución, función de correo y migración a MySQL o SQL Server |
| [Seguridad y concurrencia](docs/seguridad.md) | Contraseñas, sesiones, bloqueo, enumeración, recuperación, límites, permisos y auditoría |
| [API](docs/api.md) | Endpoints, contratos, códigos de error y colección de Postman |
| [Carga masiva](docs/carga-masiva.md) | Formato, validación por fila y estrategia de persistencia. Ejemplos en [docs/ejemplos](docs/ejemplos) |
| [Decisiones](docs/decisiones.md) | Registro de decisiones técnicas con sus alternativas |
| [Linux](docs/linux.md) | Instalación nativa, permisos, migraciones, tareas programadas y diagnóstico con logs |
| [Pruebas](docs/pruebas.md) | Qué cubre cada nivel y cómo ejecutarlo |
| [Riesgos y pendientes](docs/riesgos-y-pendientes.md) | Priorización, riesgos con su mitigación, limitaciones y trabajo pendiente |

Scripts SQL (esquema, función, datos y EXPLAIN): [backend/database/sql](backend/database/sql).

## Entorno de desarrollo

Para trabajar en el código sin reconstruir imágenes: la base y el correo en Docker, la API y el frontend en el equipo (PHP 8.4 con `pdo_pgsql`, `intl` y `zip`; Composer 2; Node 22 o superior).

```bash
cp .env.example .env
docker compose up -d db mailpit      # PostgreSQL en localhost:5432 (bases gestion_usuarios y gestion_usuarios_test)

cd backend
composer setup                       # dependencias, .env, clave, migraciones y datos de demostración
php artisan serve                    # http://localhost:8000
php artisan schedule:work            # en otra terminal: expiración de sesiones
php artisan test

cd ../frontend
npm install
npm run dev                          # http://localhost:5173 (pasa /api a localhost:8000)
npm test
```

## Estructura

```
backend/     API REST (Laravel): app, migraciones, seeders, scripts SQL y pruebas
frontend/    Interfaz web (React + Vite): src, pruebas de componentes y e2e (Playwright)
docker/      Dockerfiles y configuración de nginx, php y php-fpm
scripts/     instalación y escenarios de concurrencia
docs/        documentación técnica, ejemplos de carga, colección de Postman y evidencias
```
