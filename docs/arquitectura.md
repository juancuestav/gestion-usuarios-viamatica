# Arquitectura

## Vista general

```mermaid
flowchart LR
    navegador[Navegador] -->|HTTP :8088| web[web: nginx]
    web -->|archivos estáticos| spa[SPA React compilada]
    web -->|/api → FastCGI| api[api: php-fpm + Laravel]
    api --> db[(db: PostgreSQL 17)]
    api -->|SMTP| mailpit[mailpit]
    scheduler[scheduler: schedule:work] --> db
```

- **web** sirve el frontend compilado y pasa `/api` a php-fpm. El frontend y la API comparten origen, así que la cookie de sesión viaja sin CORS.
- **api** atiende la API REST. php-fpm admite hasta 20 procesos en paralelo, lo que permite probar la concurrencia con cargas reales.
- **scheduler** usa la misma imagen y ejecuta cada minuto `sesiones:sincronizar`.
- **mailpit** recibe los correos de recuperación en desarrollo.

## Backend (`backend/`)

Laravel 13 con PHP 8.4. Se usa MVC con una capa de servicios. El dominio es un solo contexto acotado (autenticación y usuarios), así que un DDD completo con agregados, repositorios y eventos agregaría ceremonia sin aportar aislamiento.

| Capa | Ubicación | Responsabilidad |
|---|---|---|
| Rutas | `routes/api.php` | Prefijo `/api/v1`, middleware de autenticación y límites de tasa |
| Controladores | `app/Http/Controllers/Api/V1` | Delgados: reciben el request validado, llaman a un servicio y devuelven un resource |
| Validación | `app/Http/Requests`, `app/Rules` | FormRequests. Las reglas del enunciado viven en `app/Rules` y las reutilizan el formulario y la carga masiva (`ReglasUsuario`) |
| Autorización | `app/Policies/UsuarioPolicy`, gate `ver-dashboard` | Permisos por rol y propietario, siempre en el servidor |
| Contratos de salida | `app/Http/Resources` | Forma estable de las respuestas. `UsuarioResource` incluye `permisos` calculados con la misma policy |
| Servicios | `app/Services` | Reglas de negocio y transacciones: `AutenticacionService`, `SesionService`, `BloqueoCuentaService`, `RecuperacionPasswordService`, `UsuarioService`, `GeneradorCorreo`, `CargaMasivaService`, `BienvenidaService`, `DashboardService`, `MenuService`, `AuditoriaService` |
| Persistencia específica del motor | `app/Persistencia` | SQL propio de PostgreSQL detrás de una interfaz (`ResolvedorCorreoUnico`). Cambiar de motor implica reemplazar esa implementación |
| Modelos | `app/Models` | Eloquent con casts propios para los `char(n)` del diagrama |
| Guard | `app/Auth/GuardSesion.php` | Autenticación por token opaco contra la tabla `sessions` |
| Errores | `app/Exceptions/FormatoDeError.php` | Un solo formato de error para toda la API |

### Decisiones transversales

- **Errores uniformes.** Toda respuesta de error tiene la forma `{mensaje, codigo, errores?, datos?, referencia}`. `referencia` es el `X-Request-Id` de la solicitud y aparece en el log, así que un error informado por un usuario se encuentra con un `grep`. Un 500 nunca expone detalles internos.
- **Transacciones.** Cada operación que escribe en más de una tabla corre en `DB::transaction`: alta de persona y usuario, cierre de sesión con su auditoría, bloqueo, etc. La auditoría se escribe en la misma transacción que el cambio.
- **Excepciones después del commit.** En el login, el intento fallido se registra y se confirma antes de lanzar el 401 o el 423. Así una excepción no revierte el registro.
- **Modo estricto.** Fuera de producción, `Model::shouldBeStrict()` hace que una carga diferida (N+1) o un atributo inexistente lance una excepción, y las pruebas lo detectan.
- **Reloj único.** Todo cálculo de tiempo usa el reloj de la aplicación, lo que permite que las pruebas de expiración usen `travel()`.
- **Fechas.** Se guardan en UTC. El "hoy" del dashboard y la presentación usan `America/Guayaquil` (`APP_ZONA_HORARIA_LOCAL`).

## Frontend (`frontend/`)

React 19 con JavaScript, Vite y Tailwind CSS 4. Los componentes base son de shadcn/ui (Radix), los íconos de lucide-react y las notificaciones de sonner.

| Carpeta | Contenido |
|---|---|
| `src/api` | Cliente `fetch` con `credentials: 'include'` y `X-Requested-With`. Convierte errores en `ApiError` y avisa cuando la sesión se pierde |
| `src/auth` | `AuthProvider` (sesión, usuario y menú), `RequireAuth` (exige sesión) y `RequireOpcion` (la ruta debe estar en el menú del rol) |
| `src/layouts` | `AppLayout`, con el menú lateral cargado desde la API, y `AuthLayout` |
| `src/pages` | Login, recuperación, restablecimiento, Inicio, Dashboard, Usuarios, Mis datos y Carga masiva |
| `src/components` | Reutilizables: `TablaDatos` (orden con `aria-sort`, esqueleto, vacío), `Paginacion`, `CampoFormulario` (etiqueta, ayuda y error conectados por ARIA), `ErrorCarga` (con reintento), `DialogoConfirmacion`, `EncabezadoPagina`, `InsigniaEstado` |
| `src/lib` | Esquemas zod con las reglas del enunciado, formato de fechas y números (es-EC), mapa de íconos y cliente de consultas |

- **Estado del servidor.** TanStack Query cachea las consultas y no reintenta los errores 4xx. Los filtros del listado viven en la URL, así que una vista filtrada se puede recargar o compartir.
- **Rutas protegidas.** El menú llega de la base de datos. Una ruta que no está en el menú del rol redirige a Inicio con un aviso. El servidor vuelve a validar cada permiso.
- **Sesión perdida.** Si la API responde 401 por sesión expirada, revocada o reemplazada, el `AuthProvider` registra el motivo y `RequireAuth` lleva al login, que lo explica.
- **Pantallas bajo demanda.** Cada pantalla se carga al abrirla. Las dependencias se separan en archivos propios que el navegador conserva en caché entre versiones.
- **Accesibilidad.** HTML semántico (`header`, `nav`, `main`, un `h1` por pantalla), enlace para saltar al contenido, foco en el título al cambiar de pantalla, etiquetas y errores asociados a cada campo, y diálogos con manejo de foco de Radix.
- **Responsive.** En pantallas angostas el menú pasa a un panel lateral, y las tablas se desplazan dentro de su contenedor.

## Estructura del repositorio

```
backend/              API Laravel
  app/                código de la aplicación
  database/           migraciones, seeders y scripts SQL exportados (database/sql)
  tests/              Unit, Feature e Integration (PostgreSQL real)
frontend/             SPA React
  e2e/                pruebas de punta a punta con Playwright
  public/plantillas/  plantillas de la carga masiva
docker/               Dockerfiles y configuración de nginx, php y php-fpm
scripts/              instalación y escenarios de concurrencia
docs/                 esta documentación, ejemplos y evidencias
```
