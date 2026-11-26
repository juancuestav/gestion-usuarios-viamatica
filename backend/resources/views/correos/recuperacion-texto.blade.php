Gestión de Usuarios

Estimado(a) {{ $usuario->persona?->nombres }}:

Se solicitó restablecer la contraseña de su cuenta {{ $usuario->user_name }}.
Para definir una nueva contraseña, ingrese al siguiente enlace:

{{ $url }}

El enlace es válido por {{ $minutosVigencia }} minutos y puede usarse una sola vez.

Si usted no realizó esta solicitud, ignore este mensaje: su contraseña actual sigue vigente.
