# Carga masiva de usuarios

Pantalla **Carga masiva** (solo administradores) y endpoint `POST /api/v1/cargas-masivas` (multipart, campo `archivo`).

## Formato del archivo

CSV o XLSX con una fila de encabezados y una fila por usuario:

| Columna | Regla |
|---|---|
| `identificacion` | 10 dígitos, sin cuatro dígitos iguales consecutivos, no registrada |
| `nombres` | Obligatorio, hasta 60 caracteres, con al menos una letra |
| `apellidos` | Obligatorio, hasta 60 caracteres, con al menos una letra |
| `fecha_nacimiento` | `AAAA-MM-DD`, `DD/MM/AAAA` (también sin ceros: `8/3/1992`) o fecha nativa de Excel |
| `usuario` | 8 a 20 letras y números, al menos una mayúscula y un número, no registrado |
| `contrasena` | Contraseña inicial en texto plano: mínimo 8 caracteres, una mayúscula, un signo, sin espacios |

El correo no se incluye: se genera igual que en el formulario.

El lector acepta archivos reales de Excel en español:
- encabezados con tildes, mayúsculas o espacios (`Identificación`, `Fecha de nacimiento`, `Contraseña`);
- CSV separado por punto y coma, coma o tabulación (se detecta);
- CSV con BOM o guardado en Windows-1252;
- fechas guardadas como fecha de Excel o como número de serie.

Plantillas vacías: se descargan desde la pantalla (`frontend/public/plantillas`). En la plantilla XLSX la identificación tiene formato de texto, para que Excel no borre el cero inicial de cédulas como `0912345678`. Ejemplos: [`ejemplos/`](ejemplos/).

## Por qué el archivo lleva la contraseña en texto plano y no un hash

Un hash Argon2id incluye una sal aleatoria y parámetros de costo, y solo el servidor sabe cuáles usa. Si el archivo trajera hashes:
- quien prepara el archivo necesitaría una herramienta que genere hashes compatibles, y el servidor no podría validar las reglas de la contraseña (mayúscula, signo, longitud);
- el servidor aceptaría cualquier hash, incluido uno débil o uno copiado de otra cuenta.

Por eso el archivo trae la contraseña inicial, el servidor la valida con las mismas reglas del formulario y guarda solo su hash. El archivo no se almacena en el servidor y la respuesta nunca incluye contraseñas. El riesgo de un archivo con contraseñas en texto plano en el equipo del administrador se documenta en [riesgos-y-pendientes.md](riesgos-y-pendientes.md).

## Validación y reporte

1. **Validación del archivo completo.** Si falta alguna columna, no hay filas o hay más de 1 000, el archivo se rechaza con 422 (`ARCHIVO_NO_VALIDO`) antes de crear nada.
2. **Validación por fila.** Cada fila se valida con `ReglasUsuario::creacion()`, las mismas reglas del formulario. Una fila con errores no impide procesar las demás.
3. **Reporte.** La respuesta trae un resumen (`total`, `creadas`, `omitidas`, `con_error`) y el resultado de cada fila, numerada como en la hoja (el encabezado es la fila 1):

```json
{
  "fila": 4,
  "identificacion": "0911112345",
  "usuario": "GLoorVera37",
  "estado": "ERROR",
  "mensaje": "La fila tiene datos no válidos.",
  "errores": { "identificacion": ["La identificación no puede tener cuatro dígitos iguales consecutivos."] }
}
```

Los errores se informan con el nombre de la columna del archivo. Una fila creada incluye el `correo` asignado.

## Estrategia de persistencia

- **Una transacción por fila.** Cada fila se crea con `UsuarioService::crear()`, el mismo camino que el formulario: persona, usuario, rol, correo y auditoría en una transacción. Si una fila falla, solo se revierte esa fila.
- **Sin transacción global, a propósito.** Con una sola transacción para todo el archivo, un error en la fila 900 revertiría las 899 anteriores y la tabla `usuarios` quedaría bloqueada durante toda la carga, y con ella las altas simultáneas y la generación de correos. Con transacciones por fila, el resultado es parcial pero exacto, y el reporte dice qué se creó.
- **Idempotencia por identificación.** La identificación identifica a la persona. Si ya existe (incluidas las eliminadas), la fila queda `OMITIDA`. Por eso:
  - reprocesar el mismo archivo no duplica usuarios;
  - después de corregir las filas con error se puede volver a subir el archivo completo, y solo se crean las corregidas;
  - una identificación repetida dentro del mismo archivo se crea una sola vez.
- **Concurrencia.** Si dos cargas simultáneas crean la misma persona, el índice único de la identificación rechaza la segunda y esa fila se informa como `OMITIDA`. Un usuario repetido con otra identificación es un error de la fila.
- **Auditoría.** Cada alta queda auditada con `origen: carga_masiva`, y la carga completa con el nombre y el hash SHA-256 del archivo y el resumen.

## Límites de operación

La carga es síncrona. Cada fila calcula un hash Argon2id y consulta la base, así que 1 000 filas tardan alrededor de 50 segundos (medido en el stack de Docker). Por eso:
- el máximo es 1 000 filas y 5 MB por archivo (`CARGA_MASIVA_MAX_FILAS`, `CARGA_MASIVA_MAX_KB`); un archivo mayor se divide;
- php-fpm y nginx esperan hasta 120 segundos;
- mientras procesa, la pantalla deshabilita el envío e indica que la carga está en curso.

Son límites de operación, no reglas de negocio. Para volúmenes mayores, la mejora sería procesar el archivo en una cola, por lotes, y consultar el avance (ver [riesgos-y-pendientes.md](riesgos-y-pendientes.md)).
