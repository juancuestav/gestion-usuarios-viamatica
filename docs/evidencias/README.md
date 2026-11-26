# Evidencias

Salidas de la última ejecución completa, sobre el stack de Docker con los datos de demostración. Se regeneran con los comandos de [pruebas.md](../pruebas.md).

| Archivo | Contenido |
|---|---|
| [pruebas-backend.txt](pruebas-backend.txt) | PHPUnit dentro del contenedor `api`: 181 pruebas, Unit, Feature e Integration contra PostgreSQL |
| [pruebas-frontend.txt](pruebas-frontend.txt) | oxlint, Vitest (45 pruebas) y compilación de producción |
| [pruebas-e2e.txt](pruebas-e2e.txt) | Playwright: 27 pruebas en escritorio y móvil |
| [concurrencia.txt](concurrencia.txt) | Los 4 escenarios de concurrencia contra php-fpm |
| [postman.txt](postman.txt) | Colección de Postman: 19 solicitudes y 35 aserciones |
| [explain-indice.txt](explain-indice.txt) | Planes de ejecución sin índices, con el índice por fecha y con (id_usuario, fecha DESC) |
| [capturas/](capturas/) | Capturas tomadas por la suite E2E a 1440 px (`escritorio-*`) y 390 px (`movil-*`) |

## Capturas

| Pantalla | Escritorio | Móvil |
|---|---|---|
| Login | [escritorio-01-login](capturas/escritorio-01-login.png) | [movil-01-login](capturas/movil-01-login.png) |
| Cuenta bloqueada | [escritorio-02-cuenta-bloqueada](capturas/escritorio-02-cuenta-bloqueada.png) | |
| Sesión activa (409) | [escritorio-03-sesion-activa](capturas/escritorio-03-sesion-activa.png) | |
| Recuperar y restablecer contraseña | [escritorio-04-recuperar](capturas/escritorio-04-recuperar.png), [escritorio-05-restablecer](capturas/escritorio-05-restablecer.png) | |
| Bienvenida | [escritorio-06-bienvenida](capturas/escritorio-06-bienvenida.png) | [movil-02-inicio](capturas/movil-02-inicio.png) |
| Dashboard | [escritorio-07-dashboard](capturas/escritorio-07-dashboard.png) | [movil-05-dashboard](capturas/movil-05-dashboard.png) |
| Mantenimiento de usuarios | [escritorio-08-usuarios](capturas/escritorio-08-usuarios.png), [escritorio-09-nuevo-usuario](capturas/escritorio-09-nuevo-usuario.png), [escritorio-10-acciones](capturas/escritorio-10-acciones.png) | [movil-04-usuarios](capturas/movil-04-usuarios.png) |
| Mis datos | [escritorio-11-mis-datos](capturas/escritorio-11-mis-datos.png) | |
| Carga masiva | [escritorio-12-carga-masiva](capturas/escritorio-12-carga-masiva.png) | |
| Menú lateral en móvil | | [movil-03-menu](capturas/movil-03-menu.png) |
