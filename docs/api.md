# API REST

Base: `http://localhost:8088/api/v1` (stack de Docker) o `http://localhost:8000/api/v1` (`php artisan serve`). Todas las solicitudes deben enviar `Accept: application/json`.

Colección de Postman: [`api/gestion-usuarios.postman_collection.json`](api/gestion-usuarios.postman_collection.json). Al ejecutar **Iniciar sesión**, el token queda guardado en la variable `token` de la colección. Cada solicitud tiene pruebas, y la colección completa se ejecuta desde la raíz del repositorio con:

```bash
postman collection run docs/api/gestion-usuarios.postman_collection.json
```

Postman guarda la cookie de sesión que devuelve el login, así que la colección envía `X-Requested-With` en todas las solicitudes.

## Autenticación

`POST auth/login` devuelve el token en el cuerpo y en la cookie `sesion`.
- **SPA:** usa la cookie, que es HttpOnly. Las solicitudes que modifican datos deben enviar `X-Requested-With: XMLHttpRequest`.
- **Otros clientes:** envían `Authorization: Bearer <token>` y no necesitan esa cabecera.

## Respuestas

Éxito: `{ "data": ... }`. Los listados paginados agregan `meta` (`current_page`, `last_page`, `per_page`, `from`, `to`, `total`) y `links`. `auth/recuperar` y `auth/restablecer` no devuelven datos, solo un texto para mostrar: `{ "mensaje": "..." }`.

Error, con el mismo formato en toda la API:

```json
{
  "mensaje": "Los datos enviados no son válidos.",
  "codigo": "VALIDACION",
  "errores": { "identificacion": ["La identificación ya está registrada."] },
  "referencia": "7f8c2a7e-0d7e-4b4e-9a53-1f0c1b2d9e10"
}
```

`referencia` coincide con la cabecera `X-Request-Id` y con el registro en el log. `datos` aparece cuando el error trae información útil, como la sesión en conflicto de un 409.

| HTTP | `codigo` | Cuándo |
|---|---|---|
| 401 | `CREDENCIALES_INVALIDAS` | Usuario, correo o contraseña incorrectos (mismo mensaje en todos los casos) |
| 401 | `NO_AUTENTICADO` | Falta el token o la sesión se cerró con logout |
| 401 | `SESION_EXPIRADA`, `SESION_REVOCADA`, `SESION_REEMPLAZADA` | La sesión dejó de ser válida, con el motivo |
| 403 | `NO_AUTORIZADO` | El rol o el propietario no permiten la acción |
| 404 | `NO_ENCONTRADO` | El recurso no existe (o está eliminado) |
| 409 | `SESION_ACTIVA` | Ya hay una sesión vigente; `datos` trae su fecha de ingreso e IP. Repetir con `forzar: true` la cierra |
| 409 | `NO_APLICA` | La acción no corresponde al estado (desbloquear una cuenta activa) |
| 422 | `VALIDACION` | Datos no válidos, con `errores` por campo |
| 422 | `TOKEN_INVALIDO` | Enlace de recuperación vencido o ya usado |
| 422 | `ARCHIVO_NO_VALIDO` | La carga masiva rechaza el archivo completo |
| 423 | `CUENTA_BLOQUEADA` | Cuenta bloqueada (solo con la contraseña correcta) |
| 429 | `DEMASIADAS_SOLICITUDES` | Se superó el límite de tasa |
| 500 | `ERROR_INTERNO` | Error no previsto; el detalle queda en el log con la referencia |

## Endpoints

| Método y ruta | Acceso | Cuerpo o parámetros | Respuesta |
|---|---|---|---|
| `POST auth/login` | Público, con límite de tasa | `identificador` (usuario o correo), `password`, `forzar?` | 200 `{token, usuario, sesion}` |
| `POST auth/logout` | Autenticado | — | 204 |
| `GET auth/sesion` | Autenticado | — | 200 `{usuario, sesion}` |
| `POST auth/recuperar` | Público, con límite de tasa | `identificador` | 202 `{mensaje}`, siempre el mismo |
| `POST auth/restablecer` | Público, con límite de tasa | `token`, `password`, `password_confirmation` | 200 `{mensaje}` |
| `GET menu` | Autenticado | — | 200, opciones del rol: `nombre`, `ruta`, `icono`, `orden` |
| `GET bienvenida` | Autenticado | — | 200 `{usuario, sesion_actual, ultima_sesion, intentos_fallidos}` |
| `GET dashboard` | Administrador | — | 200 `{periodos, cuentas, sesiones, intentos_fallidos}` |
| `GET usuarios` | Administrador | `buscar`, `estado` (ACTIVO/BLOQUEADO), `rol`, `orden`, `direccion` (asc/desc), `page`, `por_pagina` (máx. 100) | 200 paginado |
| `POST usuarios` | Administrador | `identificacion`, `nombres`, `apellidos`, `fecha_nacimiento`, `user_name`, `password`, `password_confirmation` | 201, con el `mail` generado |
| `GET usuarios/{id}` | Administrador, o el propio usuario | — | 200 |
| `PATCH usuarios/{id}` | Administrador sobre usuarios comunes y sobre sí mismo; el propio usuario | Campos permitidos según el actor; `password_actual` si cambia su propia contraseña | 200 |
| `DELETE usuarios/{id}` | Administrador, no sobre administradores | — | 204 (borrado lógico; cierra la sesión) |
| `POST usuarios/{id}/desbloquear` | Administrador, no sobre administradores | — | 200 |
| `POST usuarios/{id}/revocar-sesion` | Administrador, no sobre administradores | — | 200 |
| `POST cargas-masivas` | Administrador | multipart `archivo` (CSV o XLSX, hasta 5 MB) | 200 `{resumen, filas}` |

Campos de `orden`: `nombres`, `apellidos`, `identificacion`, `user_name`, `mail`, `status`, `created_at`.

### Usuario

```json
{
  "id": 3,
  "user_name": "JPiguave01",
  "mail": "jpiguavel@mail.com",
  "status": "ACTIVO",
  "intentos_fallidos": 0,
  "sesion_activa": false,
  "creado_en": "2026-11-25T23:10:04+00:00",
  "persona": {
    "nombres": "Juan Alberto",
    "apellidos": "Piguave Loor",
    "identificacion": "1203574901",
    "fecha_nacimiento": "1990-05-14"
  },
  "roles": ["USUARIO"],
  "es_administrador": false,
  "permisos": { "editar": true, "eliminar": true, "desbloquear": false, "revocar_sesion": true }
}
```

`permisos` se calcula con la misma policy que protege los endpoints, así el frontend no repite las reglas.

## Ejemplo con curl

```bash
API=http://localhost:8088/api/v1
TOKEN=$(curl -s -X POST $API/auth/login -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"identificador":"Admin2026","password":"Admin#2026","forzar":true}' | jq -r .data.token)

curl -s "$API/usuarios?buscar=piguave&orden=user_name" -H 'Accept: application/json' -H "Authorization: Bearer $TOKEN" | jq '.meta, .data[].mail'
```
