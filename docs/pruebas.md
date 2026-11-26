# Pruebas

| Nivel | Herramienta | Contra | Cantidad | Comando |
|---|---|---|---|---|
| Unitarias, de funcionalidad e integración del backend | PHPUnit 12 | PostgreSQL 17 real (base `gestion_usuarios_test`) | 181 | `docker compose exec api php artisan test` o, en local, `cd backend && php artisan test` |
| Componentes del frontend | Vitest y Testing Library | jsdom, API simulada | 45 | `cd frontend && npm test` |
| De punta a punta | Playwright con el Chrome instalado | Stack de Docker completo | 27 (escritorio y móvil) | `cd frontend && npm run e2e` |
| Concurrencia | curl y `xargs -P` | php-fpm del stack de Docker | 4 escenarios | `./scripts/concurrencia/ejecutar-todo.sh` |
| Contrato de la API | Postman CLI | Stack de Docker | 19 solicitudes, 35 aserciones | `postman collection run docs/api/gestion-usuarios.postman_collection.json` |
| Plan de ejecución | `EXPLAIN (ANALYZE, BUFFERS)` | PostgreSQL | 3 planes | `docker compose exec -T db psql -U gestion -d gestion_usuarios < backend/database/sql/04_explain_indice.sql` |

Las salidas de la última ejecución están en [evidencias/](evidencias/).

## Backend

`phpunit.xml` fuerza un entorno de prueba aislado: base `gestion_usuarios_test`, Argon2id con parámetros bajos, límites de tasa altos, correo en memoria. Usa `<server>` y no `<env>`, porque Laravel lee primero las variables del proceso y, dentro de Docker, `DB_DATABASE` apunta a la base principal. Como defensa adicional, `TestCase` aborta si la base configurada no termina en `_test`.

- **Unit** (`tests/Unit`): base del correo (tildes, ñ, partículas, conectores, sin segundo apellido), normalización de fechas de la carga.
- **Feature** (`tests/Feature`):
  - **Login.** Por usuario y por correo; respuesta idéntica para usuario inexistente y contraseña incorrecta; cookie HttpOnly y SameSite; registro de cada intento con su resultado.
  - **Bloqueo.** Bloquea al tercer intento consecutivo; un ingreso correcto reinicia el contador; 423 solo con la contraseña correcta; desbloqueo por un administrador (no sobre otro administrador) y por comando.
  - **Sesión única.** 409 con los datos de la sesión vigente; `forzar` la reemplaza; el token anterior recibe 401 `SESION_REEMPLAZADA`.
  - **Expiración.** Por inactividad y por tiempo máximo con `travel()`; extensión por actividad; sincronización de `session_active`.
  - **Cierre de sesión.** Logout y revocación.
  - **Recuperación.** Respuesta genérica, un solo uso, vencimiento, invalidación de tokens anteriores; cierra las sesiones y no desbloquea.
  - **Permisos.** Matriz por rol y propietario: un administrador no modifica a otro administrador, y un usuario común no ve ni edita a otro; lista blanca de campos propios; contraseña actual para cambiar la propia.
  - **Usuarios.** Duplicados de identificación y de usuario (sin distinguir mayúsculas); correo del enunciado (`jpiguavel@mail.com`) y con sufijo (`jpiguavel1@mail.com`); borrado lógico con unicidad global; paginación, filtros y orden; número de consultas constante (sin N+1).
  - **Carga masiva.** CSV de Excel en español (BOM, `;`, Windows-1252), XLSX con fechas nativas, errores por fila, reproceso idempotente, rechazo del archivo completo, auditoría sin contraseñas.
  - **Menú, bienvenida y dashboard.** Opciones por rol desde la base; sesión anterior e intentos desde entonces; indicadores con límites de día en hora local.
  - **Auditoría.** Las acciones administrativas quedan registradas y nunca guardan secretos.
  - **Errores y datos.** Formato uniforme; datos de demostración idempotentes.
- **Integration** (`tests/Integration`), contra la base sin pasar por HTTP:
  - la función de correo;
  - `EXCLUDE` rechaza sesiones solapadas;
  - los CHECK de estado e identificación;
  - **con dos conexiones**: mientras la conexión A genera un correo, `pg_try_advisory_xact_lock` devuelve falso en la B; y mientras A tiene bloqueado un usuario, `FOR UPDATE NOWAIT` falla en la B.

## Frontend

Esquemas de validación con las reglas del enunciado; manejo de 401 por sesión perdida en el cliente HTTP; rutas protegidas y redirección con motivo; login (401, 423, 409 con diálogo); restablecimiento; menú desde la API; listado de usuarios (filtros, orden, paginación, acciones según permisos); formulario en sus tres modos; bienvenida; dashboard; carga masiva.

## De punta a punta

Corren contra nginx, php-fpm y PostgreSQL, como en producción. Antes de cada corrida, `e2e/preparacion-global.js` reinicia la base con los datos de demostración. Se reutiliza una sesión por rol, y cada prueba que modifica datos usa una cuenta propia, porque la sesión única no permite compartir cuentas entre pruebas.

Escenarios: ingreso por usuario y por correo; mensaje genérico; bloqueo al tercer intento; sesión única con "Cerrar la otra sesión e ingresar" y aviso en la sesión reemplazada; cierre de sesión; recuperación con el enlace leído desde Mailpit y rechazo del segundo uso; menú por rol y rutas sin permiso; mantenimiento completo de usuarios; cierre de una sesión ajena con aviso en esa sesión; mis datos con contraseña actual; carga masiva con reproceso; bienvenida; dashboard; vista de 390 px con el menú en panel lateral.

Con `CAPTURAS=1`, la suite guarda las capturas de [evidencias/capturas](evidencias/capturas).

Durante su construcción, la suite encontró dos defectos que se corrigieron: el login no mostraba el motivo cuando la sesión se perdía, y cambiar el orden del listado conservaba la página actual.

## Concurrencia

| Escenario | Esperado |
|---|---|
| 10 ingresos simultáneos de la misma cuenta | 1×200 y 9×409 |
| 10 altas simultáneas con el mismo nombre | 10 correos distintos con sufijos consecutivos |
| 5 intentos fallidos simultáneos | Contador en 3 y cuenta bloqueada |
| Un token de recuperación usado dos veces en paralelo | 1×200 y 1×422 |

Cada script crea sus propios usuarios y sus comprobaciones son relativas, así que se pueden repetir sin reiniciar la base. Corren contra php-fpm porque `php artisan serve` atiende una solicitud a la vez.
