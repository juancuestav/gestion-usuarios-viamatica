<?php

namespace App\Services;

use App\Enums\EstadoUsuario;
use App\Enums\MotivoCierreSesion;
use App\Enums\ResultadoIntento;
use App\Exceptions\Autenticacion\CredencialesInvalidas;
use App\Exceptions\Autenticacion\CuentaBloqueada;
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

    public function __construct(
        private readonly SesionService $sesiones,
        private readonly BloqueoCuentaService $bloqueos,
    ) {}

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
            // atienden de a uno, cada uno ve la sesión que creó el anterior y el contador
            // de intentos fallidos avanza sin perder incrementos.
            $usuario = Usuario::query()->whereKey($usuario->id_usuario)->lockForUpdate()->firstOrFail();
            $passwordCorrecta = Hash::check($password, $usuario->password);

            // Una cuenta que no completó su registro no ingresa, y sus intentos no cuentan
            // para el bloqueo: no tiene una contraseña que alguien conozca.
            if (in_array($usuario->status, [EstadoUsuario::Pendiente, EstadoUsuario::Inactivo], true)) {
                $this->registrarIntento($usuario, ResultadoIntento::CredencialesInvalidas, $request, $ahora);

                return new CredencialesInvalidas;
            }

            if ($usuario->status === EstadoUsuario::Bloqueado) {
                $this->registrarIntento($usuario, ResultadoIntento::CuentaBloqueada, $request, $ahora);

                // Solo quien conoce la contraseña se entera del bloqueo; para un tercero
                // la respuesta es la misma que la de una cuenta inexistente.
                return $passwordCorrecta ? new CuentaBloqueada : new CredencialesInvalidas;
            }

            if (! $passwordCorrecta) {
                $this->bloqueos->registrarFallo($usuario, $ahora);
                $this->registrarIntento($usuario, ResultadoIntento::CredencialesInvalidas, $request, $ahora);

                return new CredencialesInvalidas;
            }

            // Con la contraseña correcta se rompe la racha de fallos consecutivos,
            // aunque el ingreso termine rechazado por una sesión activa.
            if ($usuario->intentos_fallidos > 0) {
                $usuario->forceFill(['intentos_fallidos' => 0])->save();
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
