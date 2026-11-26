<?php

namespace App\Services;

use App\Enums\MotivoCierreSesion;
use App\Enums\ResultadoIntento;
use App\Exceptions\Autenticacion\CredencialesInvalidas;
use App\Exceptions\Autenticacion\SesionActivaExistente;
use App\Exceptions\ExcepcionDeNegocio;
use App\Models\IntentoLogin;
use App\Models\Sesion;
use App\Models\Usuario;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AutenticacionService
{
    /**
     * Hash contra el que se verifica cuando el usuario no existe, para que esa
     * respuesta tarde lo mismo que una contraseña incorrecta.
     */
    private static ?string $hashFicticio = null;

    public function __construct(private readonly SesionService $sesiones) {}

    /**
     * @return array{usuario: Usuario, sesion: Sesion, token: string}
     *
     * @throws ExcepcionDeNegocio
     */
    public function iniciarSesion(string $identificador, string $password, bool $forzar, Request $request): array
    {
        $ahora = now();
        $usuario = $this->buscarPorIdentificador($identificador);

        if ($usuario === null) {
            Hash::check($password, self::$hashFicticio ??= Hash::make(Str::random(32)));
            $this->registrarIntento(null, ResultadoIntento::CredencialesInvalidas, $request, $ahora);

            throw new CredencialesInvalidas;
        }

        // El rechazo se devuelve en lugar de lanzarse dentro de la transacción: si se
        // lanzara, el rollback borraría el registro del intento que se quiere conservar.
        $resultado = DB::transaction(function () use ($usuario, $password, $forzar, $request, $ahora) {
            // Bloquea la fila del usuario: los ingresos simultáneos de la misma cuenta se
            // atienden de a uno y cada uno ve la sesión que creó el anterior.
            $usuario = Usuario::query()->whereKey($usuario->id_usuario)->lockForUpdate()->firstOrFail();

            if (! Hash::check($password, $usuario->password)) {
                $this->registrarIntento($usuario, ResultadoIntento::CredencialesInvalidas, $request, $ahora);

                return new CredencialesInvalidas;
            }

            $vigente = $this->sesiones->vigente($usuario, $ahora);

            if ($vigente !== null && ! $forzar) {
                $this->registrarIntento($usuario, ResultadoIntento::SesionActiva, $request, $ahora);

                return new SesionActivaExistente($vigente);
            }

            if ($vigente !== null) {
                $this->sesiones->cerrar($vigente, MotivoCierreSesion::Reemplazada, $ahora);
            }

            [$sesion, $token] = $this->sesiones->crear($usuario, $request, $ahora);
            $this->registrarIntento($usuario, ResultadoIntento::Exitoso, $request, $ahora);

            return ['usuario' => $usuario, 'sesion' => $sesion, 'token' => $token];
        });

        if ($resultado instanceof ExcepcionDeNegocio) {
            throw $resultado;
        }

        return $resultado;
    }

    public function cerrarSesion(Sesion $sesion): void
    {
        DB::transaction(fn () => $this->sesiones->cerrar($sesion, MotivoCierreSesion::Logout, now()));
    }

    /**
     * Ingreso por correo (si contiene "@") o por usuario, sin distinguir mayúsculas.
     * Las cuentas eliminadas lógicamente no se encuentran.
     */
    private function buscarPorIdentificador(string $identificador): ?Usuario
    {
        $identificador = mb_strtolower(trim($identificador));
        $query = Usuario::query();

        str_contains($identificador, '@')
            ? $query->where('mail', $identificador)
            : $query->whereRaw('lower(user_name) = ?', [$identificador]);

        return $query->first();
    }

    /**
     * Si el identificador no corresponde a una cuenta, no se guarda: podría ser una
     * contraseña escrita en el campo equivocado.
     */
    private function registrarIntento(?Usuario $usuario, ResultadoIntento $resultado, Request $request, CarbonInterface $ahora): void
    {
        IntentoLogin::create([
            'id_usuario' => $usuario?->id_usuario,
            'resultado' => $resultado,
            'fecha' => $ahora,
            'ip' => $request->ip(),
            'user_agent' => Str::limit((string) $request->userAgent(), 250, ''),
        ]);
    }
}
