<?php

namespace App\Services;

use App\Enums\AccionAuditoria;
use App\Enums\EstadoUsuario;
use App\Enums\MotivoCierreSesion;
use App\Exceptions\Autenticacion\TokenRecuperacionInvalido;
use App\Mail\EnlaceRecuperacion;
use App\Models\TokenRecuperacion;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

use function Illuminate\Support\defer;

class RecuperacionPasswordService
{
    public function __construct(
        private readonly SesionService $sesiones,
        private readonly AuditoriaService $auditoria,
    ) {}

    /**
     * No informa si la cuenta existe: el controlador responde lo mismo en todos los
     * casos y el correo se envía después de responder, así el tiempo tampoco lo revela.
     */
    public function solicitar(string $identificador, Request $request): void
    {
        $usuario = $this->buscar($identificador);

        // Una cuenta inactiva se reactiva solo con un enlace de registro del administrador
        if ($usuario === null || $usuario->status === EstadoUsuario::Inactivo) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $minutos = config('seguridad.recuperacion.minutos_vigencia');
        $ahora = now();

        DB::transaction(function () use ($usuario, $token, $minutos, $ahora, $request) {
            // Solo el último enlace solicitado es válido
            TokenRecuperacion::query()
                ->where('id_usuario', $usuario->id_usuario)
                ->whereNull('usado_en')
                ->delete();

            TokenRecuperacion::create([
                'id_usuario' => $usuario->id_usuario,
                'token_hash' => hash('sha256', $token),
                'fecha_solicitud' => $ahora,
                'expira_en' => $ahora->copy()->addMinutes($minutos),
                'ip_solicitud' => $request->ip(),
            ]);
        });

        $url = rtrim(config('seguridad.recuperacion.url_frontend'), '/').'/restablecer?token='.$token;

        defer(fn () => Mail::to($usuario->mail)->send(new EnlaceRecuperacion($usuario, $url, $minutos)));
    }

    /**
     * Enlace para que un usuario recién creado defina su contraseña. El token es de
     * un solo uso y se consume en restablecer(), igual que el de recuperación.
     */
    public function enlaceDeRegistro(Usuario $usuario): string
    {
        $token = bin2hex(random_bytes(32));
        $ahora = now();

        TokenRecuperacion::create([
            'id_usuario' => $usuario->id_usuario,
            'token_hash' => hash('sha256', $token),
            'fecha_solicitud' => $ahora,
            'expira_en' => $ahora->copy()->addHours(config('seguridad.registro.horas_vigencia')),
        ]);

        return rtrim(config('seguridad.recuperacion.url_frontend'), '/').'/completar-registro?token='.$token;
    }

    /**
     * El token se consume con un único UPDATE condicional: si dos solicitudes usan el
     * mismo enlace a la vez, la base garantiza que solo una lo marque como usado.
     */
    public function restablecer(string $token, string $password): void
    {
        $ahora = now();

        DB::transaction(function () use ($token, $password, $ahora) {
            $consumido = DB::selectOne(
                'UPDATE tokens_recuperacion SET usado_en = ? WHERE token_hash = ? AND usado_en IS NULL AND expira_en > ? RETURNING id_usuario',
                [$ahora, hash('sha256', $token), $ahora],
            );

            $usuario = $consumido === null
                ? null
                : Usuario::query()->whereKey($consumido->id_usuario)->lockForUpdate()->first();

            if ($usuario === null) {
                throw new TokenRecuperacionInvalido;
            }

            $usuario->password = $password;
            // Definir la contraseña con el enlace de registro completa el alta
            if ($usuario->status === EstadoUsuario::Pendiente) {
                $usuario->status = EstadoUsuario::Activo;
            }
            $usuario->save();

            // Quien tuviera la sesión abierta con la contraseña anterior pierde el acceso
            $vigente = $this->sesiones->vigente($usuario, $ahora);
            if ($vigente !== null) {
                $this->sesiones->cerrar($vigente, MotivoCierreSesion::Revocada, $ahora);
            }

            $this->auditoria->registrar(AccionAuditoria::ContrasenaRestablecida, 'usuarios', $usuario->id_usuario, [
                'campos' => ['password'],
                'origen' => 'recuperacion',
            ], $usuario);
        });
    }

    private function buscar(string $identificador): ?Usuario
    {
        $identificador = mb_strtolower(trim($identificador));
        $query = Usuario::query()->with('persona');

        str_contains($identificador, '@')
            ? $query->where('mail', $identificador)
            : $query->whereRaw('lower(user_name) = ?', [$identificador]);

        return $query->first();
    }
}
