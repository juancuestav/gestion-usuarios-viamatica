<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Restablecimiento de contraseña</title>
</head>
<body style="margin:0;padding:24px;background:#f5f4f0;font-family:Arial,Helvetica,sans-serif;color:#1c1b19;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #dedbd3;">
        <tr>
            <td style="padding:24px 28px;border-bottom:1px solid #dedbd3;font-size:13px;letter-spacing:.08em;text-transform:uppercase;color:#6b675e;">
                Gestión de Usuarios
            </td>
        </tr>
        <tr>
            <td style="padding:28px;font-size:15px;line-height:1.6;">
                <p style="margin:0 0 16px;">Estimado(a) {{ $usuario->persona?->nombres }}:</p>
                <p style="margin:0 0 16px;">
                    Se solicitó restablecer la contraseña de su cuenta <strong>{{ $usuario->user_name }}</strong>.
                    Para definir una nueva contraseña, ingrese al siguiente enlace:
                </p>
                <p style="margin:0 0 20px;">
                    <a href="{{ $url }}" style="display:inline-block;padding:10px 18px;background:#1f3a5f;color:#ffffff;text-decoration:none;border-radius:4px;">Restablecer contraseña</a>
                </p>
                <p style="margin:0 0 16px;color:#6b675e;font-size:13px;">
                    El enlace es válido por {{ $minutosVigencia }} minutos y puede usarse una sola vez.
                </p>
                <p style="margin:0;color:#6b675e;font-size:13px;">
                    Si usted no realizó esta solicitud, ignore este mensaje: su contraseña actual sigue vigente.
                </p>
            </td>
        </tr>
    </table>
</body>
</html>
