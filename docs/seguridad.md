# Seguridad y concurrencia

## Contraseñas

- Se guardan solo como hash **Argon2id** con los parámetros mínimos que recomienda OWASP: 19 MiB de memoria, 2 iteraciones y 1 hilo (`ARGON_*`). En las pruebas los parámetros se reducen para que la suite sea rápida.
- El modelo oculta `password` en toda serialización. El manejador de errores no guarda `password`, `password_confirmation`, `password_actual` ni `token` en la sesión de errores.
- Reglas del enunciado: mínimo 8 caracteres, una mayúscula y un signo, sin espacios. "Signo" es cualquier carácter que no sea letra, número ni espacio.
- Al crear, editar o restablecer se pide confirmación. Quien cambia su propia contraseña debe ingresar la actual (OWASP ASVS V2.1.6); el administrador que cambia la de un usuario común no la necesita.
- En la carga masiva la contraseña llega en texto plano, se valida con las mismas reglas y se guarda solo su hash. El archivo nunca lleva hashes y no se almacena (ver [carga-masiva.md](carga-masiva.md)).

## Sesiones

| Aspecto | Implementación |
|---|---|
| Token | Opaco, 256 bits aleatorios. En `sessions` se guarda su SHA-256, así que una copia de la base no permite usar sesiones |
| Transporte en la SPA | Cookie `sesion` con `HttpOnly` (JavaScript no puede leerla), `SameSite=Strict` (no viaja en solicitudes desde otros sitios) y `Path=/api`. `Secure` se activa con `SESION_COOKIE_SEGURA=true` cuando hay HTTPS |
| Otros clientes | `Authorization: Bearer <token>` (Postman, scripts, pruebas) |
| CSRF | Además de `SameSite=Strict`, toda solicitud autenticada con cookie que modifica datos debe traer `X-Requested-With`, una cabecera que un formulario de otro sitio no puede enviar |
| Expiración | 30 minutos de inactividad y 8 horas como máximo desde el ingreso (`SESION_MINUTOS_INACTIVIDAD`, `SESION_HORAS_MAXIMAS`) |
| Cierre | Logout, revocación por un administrador, bloqueo, eliminación, restablecimiento de contraseña, cambio de contraseña hecho por un administrador y reemplazo por un nuevo ingreso. Cada cierre registra la hora real y el motivo |
| Respuesta al usar una sesión cerrada | 401 con código `SESION_EXPIRADA`, `SESION_REVOCADA` o `SESION_REEMPLAZADA`; el frontend vuelve al login y explica el motivo |

### Sesión única con concurrencia

El ingreso abre una transacción y bloquea la fila del usuario (`SELECT … FOR UPDATE`). Dentro del bloqueo:
1. se verifica la contraseña, para no decidir con un estado que otra solicitud acaba de cambiar;
2. si hay una sesión vigente y no se pidió `forzar`, se responde **409** con la fecha e IP de esa sesión;
3. con `forzar`, la sesión anterior se cierra como `REEMPLAZADA` y se crea la nueva.

Dos ingresos simultáneos de la misma cuenta se serializan en el bloqueo: el segundo ve la sesión que creó el primero. Como segunda barrera, la restricción `EXCLUDE` de `sessions` impide en la base dos sesiones solapadas del mismo usuario. Evidencia: 10 ingresos simultáneos producen exactamente 1×200 y 9×409 ([evidencias/concurrencia.txt](evidencias/concurrencia.txt)).

## Bloqueo por intentos fallidos

- Cada contraseña incorrecta suma 1 a `intentos_fallidos` dentro del mismo bloqueo de fila, así que los fallos simultáneos no se pierden. Al tercero, `status` pasa a `BLOQUEADO`, se cierra la sesión vigente y se registra en auditoría.
- Un ingreso correcto reinicia el contador: el enunciado habla de fallos **consecutivos**.
- Una cuenta bloqueada responde **423** solo si la contraseña era correcta. Con contraseña incorrecta responde el 401 genérico, para no revelar el estado de la cuenta a quien no conoce la contraseña.
- Desbloqueo: un administrador desde la pantalla de usuarios (nunca sobre otro administrador), o desde la consola con `php artisan usuarios:desbloquear {usuario}`, que es la vía para un administrador bloqueado.
- Evidencia: 5 fallos simultáneos dejan el contador en 3 y la cuenta bloqueada.

## Evitar la enumeración de usuarios

| Caso | Medida |
|---|---|
| Usuario inexistente frente a contraseña incorrecta | Misma respuesta (401, `Usuario, correo o contraseña incorrectos.`). Para un usuario inexistente se verifica la contraseña contra un hash ficticio, así el tiempo de respuesta es similar |
| Cuenta bloqueada | Solo se informa con la contraseña correcta |
| Recuperación | Siempre responde 202 con el mismo texto, exista o no la cuenta. El correo se envía después de responder (`defer()`), así que el tiempo tampoco lo delata |
| Registro del intento | Si el identificador no corresponde a una cuenta, el intento se guarda sin él: podría ser una contraseña escrita en el campo equivocado |

## Recuperación de contraseña

- Se acepta el usuario o el correo, porque el usuario puede no conocer el correo que generó el sistema.
- El token tiene 32 bytes aleatorios, se guarda su SHA-256 y vence a los 30 minutos (`RECUPERACION_MINUTOS_VIGENCIA`). Al emitir uno nuevo se invalidan los anteriores sin usar.
- **Un solo uso, también en paralelo:** el token se consume con `UPDATE … WHERE usado_en IS NULL AND expira_en > ahora RETURNING id_usuario`. De dos solicitudes simultáneas solo una obtiene la fila. Evidencia: 1×200 y 1×422.
- Restablecer cierra todas las sesiones del usuario. No desbloquea la cuenta, porque el bloqueo lo levanta un administrador.
- El enlace lleva el token en la URL, así que la SPA declara `referrer: no-referrer` para no filtrarlo a otros sitios.

## Límites de tasa

| Ruta | Límite (por minuto) | Variable |
|---|---|---|
| `POST auth/login` | 20 por IP e identificador, y 60 por IP | `LIMITE_LOGIN_POR_MINUTO`, `LIMITE_LOGIN_POR_IP_POR_MINUTO` |
| `POST auth/recuperar` y `auth/restablecer` | 5 por IP | `LIMITE_RECUPERACION_POR_MINUTO` |

Sin estos límites, el bloqueo al tercer intento se podría usar para bloquear cuentas ajenas en masa. Superarlos responde 429.

## Autorización

`UsuarioPolicy` decide en el servidor. El frontend recibe los mismos resultados en `permisos` y solo los usa para mostrar u ocultar acciones.

| Acción | Administrador sobre usuario común | Administrador sobre sí mismo | Administrador sobre otro administrador | Usuario común sobre sí mismo | Usuario común sobre otro |
|---|---|---|---|---|---|
| Ver | Sí | Sí | Sí (solo lectura) | Sí | No |
| Listar y crear | Sí | — | — | No | No |
| Editar | Identificación, nombres, apellidos, fecha de nacimiento, usuario, contraseña | Datos personales y contraseña (con la actual) | No | Datos personales y contraseña (con la actual) | No |
| Eliminar, desbloquear, cerrar sesión | Sí | No | No | No | No |
| Dashboard y carga masiva | Sí | | | No | |

Los campos que un usuario no puede editar se ignoran (lista blanca). El correo no se edita, y el estado solo cambia por bloqueo o desbloqueo. Los administradores se crean con los seeders o desde la consola, no por la API.

## Auditoría

La tabla `auditoria` registra quién (`id_usuario`, o nulo si fue el sistema), qué acción, sobre qué entidad, cuándo, desde qué IP y con qué datos. Acciones: alta, edición y eliminación de usuarios; bloqueo; desbloqueo; revocación; restablecimiento y cambio de contraseña; carga masiva. Los datos pasan por una **lista blanca** de campos, así que un secreto nunca llega a la tabla aunque esté en los datos de origen. Se escribe en la misma transacción que el cambio. Los inicios, cierres y fallos de sesión están en `sessions` e `intentos_login`.

## Generación del correo con concurrencia

Ver [base-de-datos.md](base-de-datos.md#función-fn_generar_correo_unico): advisory lock por base dentro de la transacción del alta, índice único y reintento. Evidencia: 10 altas simultáneas con el mismo nombre producen 10 correos distintos con sufijos consecutivos.

## Cabeceras y despliegue

- La API responde con `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`, `Referrer-Policy: no-referrer`, `Cache-Control: no-store` y `X-Request-Id`.
- nginx agrega al frontend una CSP restrictiva (`default-src 'self'`, sin `unsafe-eval`, `frame-ancestors 'none'`) y oculta su versión.
- No se habilita CORS: la SPA y la API comparten origen.
- Los errores 500 no exponen detalles; el detalle queda en el log con la referencia.
- `.env` no se versiona. `.env.example` documenta cada variable sin secretos reales.
