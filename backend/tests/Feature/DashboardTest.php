<?php

namespace Tests\Feature;

use App\Enums\MotivoCierreSesion;
use App\Enums\ResultadoIntento;
use App\Models\IntentoLogin;
use App\Models\Sesion;
use App\Models\Usuario;
use Database\Seeders\OpcionMenuSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\IniciaSesion;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use IniciaSesion, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolSeeder::class, OpcionMenuSeeder::class]);
        // 10:00 en Guayaquil (UTC-5): "hoy" empieza a las 05:00 UTC
        $this->travelTo(Carbon::parse('2026-11-20 15:00:00'));
    }

    public function test_solo_los_administradores_ven_el_dashboard(): void
    {
        $this->getJson('/api/v1/dashboard')->assertUnauthorized();

        $this->comoUsuario(Usuario::factory()->comun()->create())
            ->getJson('/api/v1/dashboard')
            ->assertForbidden()
            ->assertJsonPath('codigo', 'NO_AUTORIZADO');
    }

    public function test_cuenta_las_cuentas_por_estado_y_las_eliminadas(): void
    {
        $admin = Usuario::factory()->administrador()->create();
        Usuario::factory()->comun()->count(2)->create();
        Usuario::factory()->comun()->bloqueado()->create();
        Usuario::factory()->comun()->create()->delete();

        $this->comoUsuario($admin)
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.cuentas', ['total' => 4, 'activas' => 3, 'bloqueadas' => 1, 'eliminadas' => 1]);
    }

    public function test_cuenta_las_sesiones_activas_de_hoy_y_de_la_semana_en_hora_local(): void
    {
        $admin = Usuario::factory()->administrador()->create();
        $this->sesionCerrada('2026-11-20 06:00:00');
        $this->sesionCerrada('2026-11-19 23:00:00');
        $this->sesionCerrada('2026-11-14 06:00:00');
        $this->sesionCerrada('2026-11-13 20:00:00');

        // La sesión del administrador, abierta ahora, es la única activa
        $this->comoUsuario($admin)
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.periodos.hoy_desde', '2026-11-20T05:00:00+00:00')
            ->assertJsonPath('data.periodos.semana_desde', '2026-11-14T05:00:00+00:00')
            ->assertJsonPath('data.sesiones', ['activas' => 1, 'hoy' => 2, 'semana' => 4]);
    }

    public function test_cuenta_solo_los_intentos_fallidos_de_hoy_y_de_la_semana(): void
    {
        $admin = Usuario::factory()->administrador()->create();
        $this->intento('2026-11-20 06:00:00', ResultadoIntento::CredencialesInvalidas);
        $this->intento('2026-11-20 07:00:00', ResultadoIntento::CuentaBloqueada);
        $this->intento('2026-11-19 23:00:00', ResultadoIntento::CredencialesInvalidas);
        $this->intento('2026-11-13 20:00:00', ResultadoIntento::CredencialesInvalidas);
        $this->intento('2026-11-20 08:00:00', ResultadoIntento::SesionActiva);

        $this->comoUsuario($admin)
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.intentos_fallidos', ['hoy' => 2, 'semana' => 3]);
    }

    public function test_sin_datos_los_indicadores_valen_cero(): void
    {
        $admin = Usuario::factory()->administrador()->create();
        $token = $this->tokenDe($admin);
        DB::table('intentos_login')->delete();

        $this->withToken($token)
            ->getJson('/api/v1/dashboard')
            ->assertOk()
            ->assertJsonPath('data.intentos_fallidos', ['hoy' => 0, 'semana' => 0]);
    }

    public function test_el_dashboard_aparece_solo_en_el_menu_del_administrador(): void
    {
        $rutasAdmin = $this->comoUsuario(Usuario::factory()->administrador()->create())->getJson('/api/v1/menu')->json('data.*.ruta');
        $rutasComun = $this->comoUsuario(Usuario::factory()->comun()->create())->getJson('/api/v1/menu')->json('data.*.ruta');

        $this->assertSame(['/inicio', '/dashboard', '/usuarios', '/carga-masiva'], $rutasAdmin);
        $this->assertNotContains('/dashboard', $rutasComun);
    }

    public function test_el_numero_de_consultas_no_depende_de_la_cantidad_de_datos(): void
    {
        $admin = Usuario::factory()->administrador()->create();
        $token = $this->tokenDe($admin);

        $consultas = function () use ($token): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->withToken($token)->getJson('/api/v1/dashboard')->assertOk();

            return count(DB::getQueryLog());
        };

        $antes = $consultas();
        Usuario::factory()->comun()->count(10)->create();
        $this->assertSame($antes, $consultas());
    }

    private function sesionCerrada(string $ingreso): void
    {
        $usuario = Usuario::factory()->comun()->create();
        Sesion::create([
            'id_usuario' => $usuario->id_usuario,
            'fecha_ingreso' => $ingreso,
            'fecha_cierre' => Carbon::parse($ingreso)->addMinutes(20),
            'token_hash' => hash('sha256', $ingreso),
            'motivo_cierre' => MotivoCierreSesion::Logout,
        ]);
    }

    private function intento(string $fecha, ResultadoIntento $resultado): void
    {
        IntentoLogin::create(['id_usuario' => null, 'resultado' => $resultado, 'fecha' => $fecha, 'ip' => '10.0.0.9']);
    }
}
