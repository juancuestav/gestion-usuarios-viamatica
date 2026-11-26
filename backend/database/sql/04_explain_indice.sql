-- Justificación del índice intentos_login (id_usuario, fecha DESC) con su plan de ejecución.
--
-- Consulta analizada: la de la pantalla de Bienvenida, que cuenta los intentos
-- fallidos de un usuario desde su ingreso anterior. Se ejecuta en cada visita a
-- Inicio, y intentos_login crece con cada intento de ingreso de todos los usuarios.
--
-- Todo ocurre dentro de una transacción que termina en ROLLBACK: no deja datos ni
-- cambia índices. Ejecutar con:
--   docker compose exec -T db psql -U gestion -d gestion_usuarios < backend/database/sql/04_explain_indice.sql

BEGIN;

-- Volumen realista: 300 000 intentos repartidos entre los usuarios existentes en 90 días
INSERT INTO intentos_login (id_usuario, resultado, fecha, ip, user_agent)
SELECT u.ids[1 + (n % array_length(u.ids, 1))],
       (ARRAY['EXITOSO', 'EXITOSO', 'EXITOSO', 'CREDENCIALES_INVALIDAS'])[1 + (n % 4)],
       now() AT TIME ZONE 'UTC' - (n % 129600) * interval '1 minute',
       '10.0.0.1',
       'explain'
  FROM generate_series(1, 300000) AS n,
       (SELECT array_agg(id_usuario) AS ids FROM usuarios) AS u;

ANALYZE intentos_login;

\echo
\echo '=== 1. Sin índices aplicables: recorre la tabla completa ==='
SAVEPOINT sin_indices;
DROP INDEX intentos_login_usuario_fecha_index;
DROP INDEX intentos_login_fecha_index;

EXPLAIN (ANALYZE, BUFFERS, COSTS, TIMING)
SELECT count(*)
  FROM intentos_login
 WHERE id_usuario = (SELECT id_usuario FROM usuarios WHERE user_name = 'JPiguave01')
   AND resultado IN ('CREDENCIALES_INVALIDAS', 'CUENTA_BLOQUEADA')
   AND fecha > now() AT TIME ZONE 'UTC' - interval '14 days';

ROLLBACK TO SAVEPOINT sin_indices;

\echo
\echo '=== 2. Solo el índice por fecha (el que usan los indicadores del dashboard) ==='
SAVEPOINT sin_indice;
DROP INDEX intentos_login_usuario_fecha_index;

EXPLAIN (ANALYZE, BUFFERS, COSTS, TIMING)
SELECT count(*)
  FROM intentos_login
 WHERE id_usuario = (SELECT id_usuario FROM usuarios WHERE user_name = 'JPiguave01')
   AND resultado IN ('CREDENCIALES_INVALIDAS', 'CUENTA_BLOQUEADA')
   AND fecha > now() AT TIME ZONE 'UTC' - interval '14 days';

ROLLBACK TO SAVEPOINT sin_indice;

\echo
\echo '=== 3. Con el índice (id_usuario, fecha DESC): lee solo las filas del usuario en el periodo ==='
EXPLAIN (ANALYZE, BUFFERS, COSTS, TIMING)
SELECT count(*)
  FROM intentos_login
 WHERE id_usuario = (SELECT id_usuario FROM usuarios WHERE user_name = 'JPiguave01')
   AND resultado IN ('CREDENCIALES_INVALIDAS', 'CUENTA_BLOQUEADA')
   AND fecha > now() AT TIME ZONE 'UTC' - interval '14 days';

ROLLBACK;
