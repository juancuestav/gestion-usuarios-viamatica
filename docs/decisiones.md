# Decisiones técnicas

Registro resumido de las decisiones de diseño: contexto, alternativas, decisión y consecuencias.

## 1. PostgreSQL 17 como motor

- **Contexto.** El enunciado deja el motor abierto y pide unicidad del correo y sesión única con concurrencia.
- **Alternativas.** MySQL 8, SQL Server, PostgreSQL.
- **Decisión.** PostgreSQL 17.
- **Porqué.** `EXCLUDE` garantiza en la base que no haya sesiones solapadas; los advisory locks transaccionales serializan la generación de correos sin bloquear tablas; `UPDATE … RETURNING` consume tokens de forma atómica.
- **Consecuencias.** `EXCLUDE` y `btree_gist` no existen en otros motores. El SQL específico está aislado y la migración está documentada en [base-de-datos.md](base-de-datos.md#migración-a-otro-motor).

## 2. MVC con capa de servicios, sin DDD completo

- **Contexto.** Se pide separar capas y justificar MVC o DDD.
- **Decisión.** Controladores delgados, FormRequests, Policies, Resources y servicios con las reglas y las transacciones. El SQL dependiente del motor va detrás de interfaces (`app/Persistencia`).
- **Porqué.** El dominio es un solo contexto acotado y pequeño. Repositorios, agregados con eventos y capas de aplicación separadas duplicarían lo que Eloquent ya resuelve, sin aislar nada que vaya a cambiar.
- **Consecuencias.** Las reglas viven en servicios probados por separado. Si el dominio creciera, los servicios son el punto de partida para separar contextos.

## 3. Respeto del modelo de datos propuesto

- **Decisión.** Se conservan tablas, campos y tipos del diagrama. Solo `Password` cambia de tipo (50 → 255), porque un hash seguro no cabe. Lo nuevo va en columnas y tablas agregadas.
- **Porqué.** El diagrama es parte del enunciado. Los vacíos se resolvieron extendiendo el modelo, no reescribiéndolo.
- **Consecuencias.** `FechaCierre` NOT NULL obligó a darle el significado de "cierre previsto o efectivo" (ver decisión 5). Los `char(n)` se conservan y el modelo recorta su relleno.

## 4. Persona y usuario como un solo agregado

- **Contexto.** El enunciado pide CRUD de personas y usuarios, y que una persona tenga una sola cuenta.
- **Alternativas.** Dos recursos independientes (`/personas` y `/usuarios`), o un recurso que maneje ambos.
- **Decisión.** Un solo recurso `/usuarios` que crea, edita y elimina persona y usuario en una transacción, con `UNIQUE(id_persona)`.
- **Porqué.** Una persona sin cuenta no tiene uso en el sistema, y crear ambas por separado abre estados intermedios inválidos.

## 5. Sesiones propias con token opaco

- **Alternativas.** JWT, Laravel Sanctum, sesiones de servidor de Laravel, o un guard propio sobre la tabla `sessions` del diagrama.
- **Decisión.** Guard propio: token opaco de 256 bits cuyo SHA-256 se guarda en `sessions`. Viaja en una cookie HttpOnly y SameSite=Strict para la SPA, y como Bearer para otros clientes.
- **Porqué.** La sesión única, la revocación inmediata y el registro de cierres exigen estado en el servidor; un JWT no se puede revocar sin una lista de bloqueo. La tabla `sessions` del diagrama es el lugar natural. La cookie HttpOnly evita que un XSS lea el token.
- **Consecuencias.** `FechaCierre` deslizante, con `EXCLUDE` en la base. Laravel usa `SESSION_DRIVER=array` y se eliminó su propia tabla `sessions`.

## 6. Sesión activa: rechazar y ofrecer cerrarla

- **Alternativas.** Rechazar siempre, reemplazar siempre la sesión anterior, o rechazar y ofrecer cerrarla.
- **Decisión.** 409 con la fecha e IP de la sesión vigente, y la opción "Cerrar la otra sesión e ingresar" (`forzar`), que solo se ofrece tras validar la contraseña.
- **Porqué.** Rechazar siempre deja al usuario sin acceso si cerró el navegador sin salir. Reemplazar siempre oculta un posible acceso ajeno. La opción intermedia informa y deja decidir.

## 7. Correo generado con advisory lock

- **Decisión.** Función `fn_generar_correo_unico` con `pg_advisory_xact_lock` por base, dentro de la transacción del alta; índice único y reintento como respaldo. Las partículas se unen al apellido y los conectores `y`/`e` se ignoran.
- **Porqué.** Un `SELECT max()` seguido de un INSERT sin bloqueo genera duplicados con altas simultáneas. Bloquear la tabla serializaría todas las altas; el advisory lock solo serializa las que comparten base.
- **Evidencia.** 10 altas simultáneas, 10 correos con sufijos consecutivos.

## 8. Carga masiva: contraseña en texto plano, transacción por fila, idempotencia por identificación

Ver [carga-masiva.md](carga-masiva.md). Resumen: el servidor valida la contraseña y guarda su hash; una fila con error no revierte las demás; la identificación evita duplicados al reprocesar; tope operativo de 1 000 filas porque la carga es síncrona.

## 9. Borrado lógico con unicidad global

- **Decisión.** `deleted_at` en `usuarios` y `persona`. La identificación, el usuario y el correo de una cuenta eliminada no se reutilizan; la restauración es un procedimiento de consola.
- **Porqué.** `status` tiene significado de negocio (ACTIVO/BLOQUEADO) y no debe mezclarse con "eliminado". Reutilizar la identificación de una cuenta eliminada crearía dos historias para la misma persona.

## 10. Validaciones estrictamente dentro del alcance

- **Decisión.** Las reglas del enunciado, las estructurales mínimas para que la base no responda con un 500 (obligatorios, longitudes, fecha válida, al menos una letra en nombres y apellidos para formar el correo) y dos controles de seguridad: confirmación de contraseña y contraseña actual para cambiar la propia.
- **No se agregó.** Módulo 10 de la cédula (la cédula del ejemplo, 1203574901, no lo cumple), formatos de nombre, rangos de fecha ni longitud máxima de contraseña.
- **Unicidad sin distinguir mayúsculas.** Evita cuentas que se confunden a la vista (`Admin2026` frente a `ADMIN2026`).

## 11. Frontend en JavaScript con shadcn/ui

- **Decisión.** React 19 con JavaScript (como pide el enunciado), Vite, Tailwind 4, shadcn/ui en modo JavaScript, lucide-react, sonner, TanStack Query, React Hook Form y zod. Linter: oxlint.
- **Porqué.** shadcn copia los componentes al repositorio, así que se pueden ajustar (sin sombras, radio pequeño, tema sobrio) sin depender de una librería cerrada. Radix aporta foco, teclado y ARIA en diálogos, menús y selectores. TanStack Query evita reimplementar caché, reintentos y estados de carga.
- **Diseño.** Estilo institucional sobrio: grises cálidos, un acento azul tinta, IBM Plex, tono formal ("usted"). Sin gráficos en el dashboard: son pocas cifras.

## 12. Docker con el código copiado en la imagen

- **Decisión.** Imágenes que contienen el código, configuradas por variables de entorno, con php-fpm (20 procesos) detrás de nginx.
- **Porqué.** Montar el directorio genera conflictos de permisos entre el usuario del equipo y el del contenedor, y `php artisan serve` atiende una solicitud a la vez, lo que impide probar la concurrencia.
- **Consecuencias.** Para desarrollar se usa el modo local (la base y el correo en Docker, la API y el frontend en el equipo). Las pruebas dentro del contenedor usan la base `_test`, y `TestCase` aborta si la configuración apunta a otra.

## 13. Pruebas sobre PostgreSQL real

- **Decisión.** PHPUnit contra PostgreSQL, no SQLite en memoria; pruebas de integración con dos conexiones; E2E con Playwright contra el stack de Docker; scripts de concurrencia contra php-fpm.
- **Porqué.** Las garantías principales (`EXCLUDE`, advisory locks, `FOR UPDATE`, CHECK, índices funcionales) solo existen en PostgreSQL. Probarlas en otro motor no probaría nada.
