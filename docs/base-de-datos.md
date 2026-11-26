# Base de datos

Motor: **PostgreSQL 17**. Se eligió por tres razones:
- tiene restricciones de exclusión (`EXCLUDE`), que permiten garantizar en la propia base que un usuario no tenga dos sesiones solapadas;
- tiene advisory locks transaccionales, que serializan la generación de correos sin bloquear tablas;
- `UPDATE … RETURNING` hace atómico el consumo del token de recuperación.

## Del diagrama propuesto a PostgreSQL

El diagrama original usa tipos de Oracle. Se respetaron sus tablas, campos y tipos, y se tradujeron fielmente. Lo nuevo se agregó como columnas y tablas adicionales, sin cambiar lo existente.

| Diagrama (Oracle) | PostgreSQL | Motivo |
|---|---|---|
| `VARCHAR2(n CHAR)` | `varchar(n)` | Equivalente directo |
| `INTEGER` (PK) | `integer` autoincremental | Equivalente directo |
| `CHAR(1)`, `CHAR(20)` | `char(1)`, `char(20)` | Se conservan. El modelo recorta el relleno de espacios al leer |
| `DATE` de `FechaNacimiento` | `date` | Solo fecha |
| `DATE` de `FechaIngreso` y `FechaCierre` | `timestamp(0)` | El DATE de Oracle guarda fecha **y hora al segundo**; `timestamp(0)` es su equivalente exacto |
| `usuarios.Password VARCHAR2(50)` | `varchar(255)` | **Único cambio de tipo.** Un hash seguro no cabe en 50 caracteres: un hash Argon2id ocupa unos 97 |
| `Persona_idPersona2` | `id_persona` + `UNIQUE` | El "2" era un residuo del modelador. El `UNIQUE` implementa "una persona, una cuenta" (el diagrama dibujaba N:1) |

Los nombres pasaron a snake_case porque PostgreSQL convierte a minúsculas los identificadores sin comillas.

### Valores de los campos de estado

| Campo | Valores | Restricción |
|---|---|---|
| `usuarios.status` | `ACTIVO`, `BLOQUEADO` | `CHECK usuarios_status_valido` |
| `usuarios.session_active` | `S`, `N` | `CHECK usuarios_session_active_valido` |
| `sessions.motivo_cierre` | `LOGOUT`, `EXPIRADA`, `REVOCADA`, `REEMPLAZADA` | Enum de la aplicación |

### `Sessions.FechaCierre` NOT NULL con una sesión abierta

El diagrama exige `FechaCierre` NOT NULL, pero una sesión abierta todavía no tiene cierre. En lugar de cambiar la columna, se le dio el significado de **cierre previsto o efectivo**:
- al ingresar guarda el momento en que vence la sesión (ingreso + 30 min);
- cada solicitud la extiende, como máximo una vez por minuto y con un tope de 8 horas desde el ingreso;
- al cerrar (logout, revocación, bloqueo, reemplazo) guarda la hora real.

Una sesión está vigente mientras `fecha_cierre > ahora`. Con este significado se pudo agregar la restricción que impide sesiones simultáneas:

```sql
ALTER TABLE sessions ADD CONSTRAINT sessions_sin_solapamiento
  EXCLUDE USING gist (id_usuario WITH =, tsrange(fecha_ingreso, fecha_cierre, '[)') WITH &&);
```

Aunque la aplicación tuviera un error, la base rechaza dos sesiones del mismo usuario cuyos intervalos se solapen. Requiere la extensión `btree_gist`, que crea la propia migración. Es una extensión *trusted*: basta con ser dueño de la base.

`session_active` se actualiza en la misma transacción que el ingreso, el cierre y la revocación. Una sesión que vence por tiempo no pasa por ninguna solicitud, así que el comando `sesiones:sincronizar` (cada minuto) pone `session_active = 'N'` y `motivo_cierre = 'EXPIRADA'`. La fuente de verdad es `sessions`; `session_active` puede tardar hasta un minuto en reflejar una expiración.

## Modelo resultante

```mermaid
erDiagram
    persona ||--|| usuarios : "una cuenta"
    usuarios ||--o{ rol_usuarios : tiene
    rol ||--o{ rol_usuarios : asigna
    rol ||--o{ rol_rol_opciones : habilita
    rol_opciones ||--o{ rol_rol_opciones : "en el menú de"
    usuarios ||--o{ sessions : inicia
    usuarios ||--o{ intentos_login : registra
    usuarios ||--o{ tokens_recuperacion : solicita
    usuarios ||--o{ auditoria : "actúa en"

    persona {
        integer id_persona PK
        varchar60 nombres
        varchar60 apellidos
        varchar10 identificacion UK "CHECK 10 dígitos, sin 4 iguales"
        date fecha_nacimiento
        timestamp deleted_at "borrado lógico"
    }
    usuarios {
        integer id_usuario PK
        varchar50 user_name UK "único sin distinguir mayúsculas"
        varchar255 password "hash Argon2id"
        varchar120 mail UK
        char1 session_active "S/N"
        integer id_persona FK,UK
        char20 status "ACTIVO/BLOQUEADO"
        smallint intentos_fallidos
        timestamp deleted_at "borrado lógico"
    }
    rol {
        integer id_rol PK
        varchar50 rol_name UK
    }
    rol_opciones {
        integer id_opcion PK
        varchar50 nombre_opcion
        varchar100 ruta UK
        varchar50 icono "nombre de ícono Lucide"
        smallint orden
    }
    sessions {
        integer id_session PK
        timestamp fecha_ingreso
        timestamp fecha_cierre "previsto o efectivo"
        integer id_usuario FK
        char64 token_hash UK
        varchar20 motivo_cierre
    }
    intentos_login {
        bigint id_intento PK
        integer id_usuario FK "null si el usuario no existe"
        varchar30 resultado
        timestamp fecha
    }
    tokens_recuperacion {
        integer id_token PK
        integer id_usuario FK
        char64 token_hash UK
        timestamp expira_en
        timestamp usado_en
    }
    auditoria {
        bigint id_auditoria PK
        integer id_usuario FK "actor"
        varchar50 accion
        jsonb datos "lista blanca, sin secretos"
        timestamp fecha
    }
```

### Columnas y tablas agregadas

| Agregado | Para qué |
|---|---|
| `usuarios.intentos_fallidos` | Contador de fallos consecutivos para bloquear al tercero |
| `created_at`, `updated_at`, `deleted_at` en `usuarios` y `persona` | Trazabilidad y borrado lógico. `status` conserva su significado de negocio y no se usa para "eliminado" |
| `sessions.id_session`, `token_hash`, `motivo_cierre`, `ip`, `user_agent` | El diagrama no tenía PK ni forma de identificar la sesión de cada solicitud. Solo se guarda el SHA-256 del token |
| `rol_opciones.ruta`, `icono`, `orden` | El menú se arma desde la base y necesita destino, ícono y orden |
| `intentos_login` | Registro de cada intento con su resultado: `EXITOSO`, `CREDENCIALES_INVALIDAS`, `CUENTA_BLOQUEADA`, `SESION_ACTIVA` |
| `tokens_recuperacion` | Tokens de un solo uso con vencimiento (se guarda su SHA-256) |
| `auditoria` | Acciones administrativas y cambios de estado, con datos filtrados por lista blanca |

## Restricciones e índices

| Objeto | Tipo | Justificación |
|---|---|---|
| `persona_identificacion_unique` | UNIQUE | Una persona, una identificación. Incluye eliminados: no se reutiliza |
| `persona_identificacion_diez_digitos`, `persona_identificacion_sin_cuatro_iguales` | CHECK | Reglas del enunciado también en la base. La segunda usa una alternancia explícita (`0000|1111|…`), portable a otros motores |
| `usuarios_id_persona_unique` | UNIQUE | Una persona solo puede tener una cuenta |
| `usuarios_user_name_unique` sobre `lower(user_name)` | UNIQUE funcional | Unicidad sin distinguir mayúsculas: evita `Admin2026` frente a `ADMIN2026` |
| `usuarios_mail_unique` | UNIQUE | Última defensa de la unicidad del correo |
| `usuarios_status_valido`, `usuarios_session_active_valido` | CHECK | Dominio de los campos de estado |
| `sessions_sin_solapamiento` | EXCLUDE (gist) | Sesión única garantizada por la base |
| `sessions_usuario_ingreso_index` (id_usuario, fecha_ingreso DESC) | Índice | Sesión anterior del usuario (Bienvenida) y última sesión |
| `intentos_login_usuario_fecha_index` (id_usuario, fecha DESC) | Índice | Intentos fallidos de un usuario en un periodo (Bienvenida). Ver el plan de ejecución abajo |
| `intentos_login_fecha_index`, `auditoria_fecha_index` | Índice | Indicadores por periodo del dashboard y consultas de auditoría por fecha |
| `rol_usuarios_id_usuario_index` | Índice | La PK es (id_rol, id_usuario); los roles de un usuario se buscan por id_usuario |
| `auditoria_entidad_id_entidad_index` | Índice | Historial de una entidad |

### Plan de ejecución del índice de intentos

`backend/database/sql/04_explain_indice.sql` inserta 300 000 intentos y compara el plan de la consulta de Bienvenida (intentos fallidos de un usuario en los últimos 14 días). Todo ocurre dentro de una transacción que termina en ROLLBACK. Resultado registrado en [`evidencias/explain-indice.txt`](evidencias/explain-indice.txt):

| Caso | Plan | Bloques leídos | Tiempo |
|---|---|---|---|
| Sin índices aplicables | Parallel Seq Scan sobre toda la tabla | 5 801 | ~17 ms |
| Solo índice por fecha | Bitmap Index Scan por fecha y filtro de 60 000 filas de otros usuarios | 972 | ~8 ms |
| Con (id_usuario, fecha DESC) | Bitmap Index Scan por usuario y fecha; filtra ~800 filas | 676 | ~0,8 ms |

El índice compuesto lee solo las filas del usuario dentro del periodo, así que el costo depende de su propia actividad y no del total de la tabla.

## Función `fn_generar_correo_unico`

```sql
fn_generar_correo_unico(p_base varchar, p_dominio varchar) RETURNS varchar
```

1. Toma `pg_advisory_xact_lock(hashtext('correo:' || base))`. El bloqueo dura hasta el fin de la transacción que llama a la función, es decir, hasta después del INSERT del usuario.
2. Si `base@dominio` no existe (incluidos los eliminados), lo devuelve.
3. Si existe, devuelve `base{n}@dominio` con n = mayor sufijo existente + 1.

Dos altas simultáneas con la misma base se serializan en el paso 1: la segunda espera a que la primera confirme y entonces ve el correo ya asignado. Bases distintas no se bloquean entre sí. El índice único de `mail` es la última defensa: si saltara, el servicio reintenta la transacción. El script `scripts/concurrencia/02-correos-simultaneos.sh` crea 10 usuarios con el mismo nombre al mismo tiempo y comprueba que reciban 10 correos distintos con sufijos consecutivos.

La base del correo la calcula la aplicación (`GeneradorCorreo`): inicial del primer nombre, primer apellido completo e inicial del segundo apellido, en minúsculas y sin tildes ni ñ. Las partículas (`de`, `del`, `la`, `san`…) se unen al apellido, y los conectores `y`/`e` entre apellidos se ignoran. Ejemplo del enunciado: Juan Alberto Piguave Loor → `jpiguavel@mail.com`; el segundo con la misma base recibe `jpiguavel1@mail.com`.

## Borrado lógico

`usuarios` y `persona` tienen `deleted_at` (SoftDeletes). Eliminar un usuario marca ambas filas y cierra su sesión, en una transacción. La unicidad es global: la identificación, el usuario y el correo de una cuenta eliminada no se vuelven a usar. Si una cuenta se eliminó por error, se restaura desde la consola:

```sql
BEGIN;
UPDATE persona  SET deleted_at = NULL WHERE id_persona = (SELECT id_persona FROM usuarios WHERE user_name = 'JPiguave01');
UPDATE usuarios SET deleted_at = NULL WHERE user_name = 'JPiguave01';
COMMIT;
```

## Consultas parametrizadas, paginación y N+1

- Todas las consultas usan bindings. En la búsqueda se escapan `%` y `_`, y el orden solo acepta campos de una lista blanca.
- `GET /usuarios` pagina, filtra y ordena en el servidor y carga `persona` y `roles` de forma anticipada. Una prueba verifica que el número de consultas no crece con la cantidad de usuarios.
- Los indicadores del dashboard son una consulta por grupo con `SUM(CASE …)`, SQL estándar.

## Scripts SQL (`backend/database/sql`)

| Archivo | Contenido |
|---|---|
| `01_esquema.sql` | Esquema completo exportado con `pg_dump --schema-only` desde las migraciones |
| `02_funcion_correo.sql` | Definición de `fn_generar_correo_unico` |
| `03_datos.sql` | Catálogos y datos de demostración (`pg_dump --data-only`) |
| `04_explain_indice.sql` | Análisis del índice con EXPLAIN, sin dejar rastro |

La fuente de verdad son las migraciones de Laravel. Los scripts sirven para revisar el modelo o cargar la base sin Laravel.

## Migración a otro motor

El SQL propio de PostgreSQL está aislado en tres lugares: migraciones, `app/Persistencia/Postgres` y los scripts de `database/sql`. Lo demás usa Eloquent o SQL estándar.

| Elemento | PostgreSQL | MySQL 8 | SQL Server |
|---|---|---|---|
| Texto | `varchar(n)` | `varchar(n)` con `utf8mb4` | `nvarchar(n)` para Unicode |
| `char(n)` con relleno | Se conserva; el modelo recorta | Igual (MySQL recorta al leer) | Igual |
| Fechas | `timestamp(0)` | `datetime` | `datetime2(0)` |
| JSON de auditoría | `jsonb` | `json` | `nvarchar(max)` con `ISJSON` |
| Unicidad sin mayúsculas | Índice sobre `lower(user_name)` | Intercalación `_ci` (la predeterminada) o índice funcional (8.0.13+) | Intercalación `CI` (la predeterminada) o columna calculada indexada |
| CHECK de identificación | `~ '^[0-9]{10}$'` y alternancia explícita | `REGEXP` (CHECK desde 8.0.16) | `LIKE '[0-9][0-9]…'` y `NOT LIKE '%0000%'`… |
| Sin sesiones solapadas | `EXCLUDE USING gist` | Sin equivalente. Se mantiene el bloqueo de fila del login (`SELECT … FOR UPDATE`, ya implementado) y se agrega un trigger `BEFORE INSERT` que rechace intervalos solapados | Sin equivalente. Bloqueo de fila del login más un trigger `INSTEAD OF INSERT`. Un índice único filtrado por fecha no sirve porque el filtro no puede depender de la hora actual |
| Bloqueo para el correo | `pg_advisory_xact_lock` | `GET_LOCK('correo:'+base, t)` y `RELEASE_LOCK` al terminar (no es transaccional) | `sp_getapplock @LockOwner = 'Transaction'` (sí es transaccional) |
| Token de un solo uso | `UPDATE … RETURNING` | `UPDATE … WHERE usado_en IS NULL` y comprobar filas afectadas | `UPDATE … OUTPUT inserted.id_usuario` |
| Función de correo | PL/pgSQL | Procedimiento almacenado con parámetro `OUT` | Procedimiento T-SQL con `sp_getapplock` |
| Extensión | `btree_gist` | No aplica | No aplica |

En la aplicación, el cambio se limita a una nueva implementación de `ResolvedorCorreoUnico` registrada en `AppServiceProvider` y a migraciones equivalentes. El bloqueo de fila del login (`lockForUpdate`) es portable.
