# Riesgos, priorización, limitaciones y pendientes

## Priorización aplicada

El trabajo se ordenó por prioridad, y así quedó también el historial de commits:

1. **Obligatorio según el enunciado.** Reglas de negocio; autenticación con sesión única, bloqueo, expiración, revocación y recuperación; permisos; auditoría; CRUD de usuarios; menú desde la base; pantallas de Login y Mantenimiento de usuarios; pruebas de los casos críticos.
2. **Pedido sin la marca de obligatorio.** Bienvenida, Dashboard y Carga masiva, cada una con su API y su pantalla.
3. **Entrega y evidencia.** Datos de demostración, Docker completo, pruebas de punta a punta, scripts de concurrencia, análisis del índice, documentación y colección de Postman.

El criterio para recortar, si hubiera hecho falta, era de abajo hacia arriba. Se completaron los tres niveles.

## Riesgos y mitigaciones

| Riesgo | Impacto | Mitigación |
|---|---|---|
| Bloqueo de cuentas ajenas a propósito con tres intentos fallidos | Un atacante puede dejar sin acceso a un usuario cuyo nombre conoce | Límites de tasa por IP e identificador; desbloqueo por administrador o por consola. Pendiente: CAPTCHA o bloqueo temporal progresivo |
| La hoja de carga masiva contiene contraseñas en texto plano | Si el archivo se filtra desde el equipo del administrador, expone contraseñas iniciales | El servidor no guarda el archivo ni devuelve contraseñas. Se recomienda usar contraseñas iniciales temporales y borrar el archivo después de la carga. Pendiente: obligar a cambiar la contraseña en el primer ingreso |
| Carga síncrona | Un archivo grande ocupa un proceso de php-fpm hasta ~50 s | Tope operativo de 1 000 filas y 5 MB; 20 procesos de php-fpm; tiempos de espera de 120 s |
| `session_active` desfasado | Una sesión vencida por tiempo puede figurar activa hasta un minuto | La fuente de verdad es `sessions.fecha_cierre`; la API y los indicadores la usan. El comando `sesiones:sincronizar` corre cada minuto |
| `EXCLUDE` y `btree_gist` existen solo en PostgreSQL | Migrar de motor exige reemplazar esa garantía | El bloqueo de fila del login ya impide la carrera en la aplicación; la alternativa por motor está documentada |
| Token en cookie | Sujeto a CSRF si se relajara `SameSite` | `SameSite=Strict`, cabecera `X-Requested-With` obligatoria en solicitudes con cookie que modifican datos y sin CORS |
| Un administrador bloqueado no puede ser desbloqueado por otro | Requiere acceso al servidor | Comando `usuarios:desbloquear`, documentado en [linux.md](linux.md) |
| Unicidad global tras el borrado lógico | Una cuenta eliminada por error no se puede volver a crear con la misma identificación | Restauración por consola documentada en [base-de-datos.md](base-de-datos.md#borrado-lógico) |
| Dominio de correo ficticio (`mail.com`) | Los correos de recuperación no llegan a buzones reales | En desarrollo se usa Mailpit. En producción se configura un dominio y un servidor SMTP reales (`CORREO_DOMINIO`, `MAIL_*`) |
| Datos de demostración con contraseñas conocidas | Peligroso si se instala así en producción | Las credenciales están en el README para la evaluación; en producción no se ejecuta el seeder de demostración |

## Limitaciones conocidas

- No hay despliegue a producción ni HTTPS: el stack corre en `localhost` por HTTP, y `SESION_COOKIE_SEGURA` queda en `false`.
- Se implementó un solo motor, PostgreSQL. La migración a MySQL y SQL Server está explicada, no implementada.
- La carga masiva es síncrona, con un máximo de 1 000 filas por archivo.
- No hay pantalla para restaurar usuarios eliminados, solo un procedimiento de consola.
- No hay MFA ni CAPTCHA.
- No se valida el módulo 10 de la cédula ecuatoriana: el enunciado no lo pide y la cédula de su ejemplo (1203574901) no lo cumple.
- El dashboard muestra cifras, sin gráficos.
- La instalación con Docker se verificó desde un clon limpio. La instalación nativa se verificó en un equipo con PHP 8.4 y PostgreSQL en Docker; los comandos `apt` de [linux.md](linux.md) no se ejecutaron en una máquina limpia.

## Pendientes recomendados

1. Carga masiva en una cola, con procesamiento por lotes y consulta del avance, para archivos de más de 1 000 filas.
2. Cambio obligatorio de contraseña en el primer ingreso de las cuentas creadas por un administrador o por carga masiva.
3. Bloqueo temporal progresivo o CAPTCHA tras varios fallos, para reducir el bloqueo malicioso.
4. Pantalla de auditoría para administradores.
5. HTTPS con `SESION_COOKIE_SEGURA=true` y cabecera HSTS en el despliegue.
6. Restauración de usuarios eliminados desde la interfaz.
