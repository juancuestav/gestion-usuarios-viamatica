<?php

namespace App\Providers;

use App\Auth\GuardSesion;
use App\Models\Usuario;
use App\Persistencia\Postgres\ResolvedorCorreoUnicoPostgres;
use App\Persistencia\Postgres\ResolvedorUsuarioUnicoPostgres;
use App\Persistencia\ResolvedorCorreoUnico;
use App\Persistencia\ResolvedorUsuarioUnico;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * SQL que depende del motor, detrás de interfaces: migrar de motor consiste en
     * reemplazar estas implementaciones.
     */
    public array $bindings = [
        ResolvedorCorreoUnico::class => ResolvedorCorreoUnicoPostgres::class,
        ResolvedorUsuarioUnico::class => ResolvedorUsuarioUnicoPostgres::class,
    ];

    public function boot(): void
    {
        // Fuera de producción, una carga diferida (N+1) o un atributo inexistente lanza
        // una excepción: los errores aparecen en las pruebas y no en producción.
        Model::shouldBeStrict(! $this->app->isProduction());

        Auth::viaRequest('token-sesion', fn (Request $request) => $this->app->make(GuardSesion::class)($request));

        Gate::define('ver-dashboard', fn (Usuario $usuario) => $usuario->esAdministrador());

        $this->configurarLimitesDeTasa();
    }

    /**
     * Sin límites, el bloqueo al tercer intento se podría usar para bloquear
     * cuentas ajenas en masa. Se limita por IP y por identificador.
     */
    private function configurarLimitesDeTasa(): void
    {
        RateLimiter::for('login', function (Request $request) {
            $identificador = mb_strtolower(trim((string) $request->input('identificador')));

            return [
                Limit::perMinute(config('seguridad.login.limite_por_minuto'))
                    ->by('login:'.$request->ip().'|'.$identificador),
                Limit::perMinute(config('seguridad.login.limite_por_ip_por_minuto'))
                    ->by('login-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('recuperacion', fn (Request $request) => Limit::perMinute(config('seguridad.recuperacion.limite_por_minuto'))
            ->by('recuperacion:'.$request->ip()));
    }
}
