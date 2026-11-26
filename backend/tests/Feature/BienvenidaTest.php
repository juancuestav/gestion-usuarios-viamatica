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
use Tests\Concerns\IniciaSesion;
use Tests\TestCase;

class BienvenidaTest extends TestCase
{
    use IniciaSesion, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([RolSeeder::class, OpcionMenuSeeder::class]);
        $this->travelTo(Carbon::parse('2026-11-20 15:00:00'));
    }

    public function test_requiere_una_sesion_iniciada(): void
    {
        $this->getJson('/api/v1/bienvenida')->assertUnauthorized();
    }

    public function test_en_el_primer_ingreso_muestra_los_datos_del_usuario_sin_sesion_anterior(): void
    {
        $usuario = Usuario::factory()->comun()->create();

        $this->comoUsuario($usuario)
            ->getJson('/api/v1/bienvenida')
            ->assertOk()
            ->assertJsonPath('data.usuario.user_name', $usuario->user_name)
            ->assertJsonPath('data.usuario.persona.nombres', $usuario->persona->nombres)
            ->assertJsonPath('data.sesion_actual.fecha_ingreso', now()->toIso8601String())
            ->assertJsonPath('data.ultima_sesion', null)
            ->assertJsonPath('data.intentos_fallidos.desde_ultima_sesion', 0)
            ->assertJsonCount(0, 'data.intentos_fallidos.recientes');
    }

    public function test_muestra_la_sesion_anterior_y_los_intentos_fallidos_desde_entonces(): void
    {
        $usuario = Usuario::factory()->comun()->create();
        $this->sesionCerrada($usuario, '2026-11-18 08:00:00', '2026-11-18 09:00:00');
        $this->sesionCerrada($usuario, '2026-11-19 10:00:00', '2026-11-19 10:45:00');
        $this->intento($usuario, '2026-11-17 12:00:00', ResultadoIntento::CredencialesInvalidas);
        $this->intento($usuario, '2026-11-19 18:00:00', ResultadoIntento::CredencialesInvalidas);
        $this->intento($usuario, '2026-11-20 07:30:00', ResultadoIntento::CuentaBloqueada);

        $this->comoUsuario($usuario)
            ->getJson('/api/v1/bienvenida')
            ->assertOk()
            ->assertJsonPath('data.ultima_sesion.fecha_ingreso', '2026-11-19T10:00:00+00:00')
            ->assertJsonPath('data.ultima_sesion.fecha_cierre', '2026-11-19T10:45:00+00:00')
            ->assertJsonPath('data.ultima_sesion.motivo_cierre', 'LOGOUT')
            ->assertJsonPath('data.intentos_fallidos.desde_ultima_sesion', 2)
            ->assertJsonPath('data.intentos_fallidos.recientes.0.fecha', '2026-11-20T07:30:00+00:00')
            ->assertJsonPath('data.intentos_fallidos.recientes.0.resultado', 'CUENTA_BLOQUEADA')
            ->assertJsonCount(3, 'data.intentos_fallidos.recientes');
    }

    public function test_solo_cuenta_como_fallidos_los_intentos_propios_con_credenciales_invalidas_o_cuenta_bloqueada(): void
    {
        $usuario = Usuario::factory()->comun()->create();
        $otro = Usuario::factory()->comun()->create();
        $this->intento($usuario, '2026-11-20 10:00:00', ResultadoIntento::Exitoso);
        $this->intento($usuario, '2026-11-20 10:05:00', ResultadoIntento::SesionActiva);
        $this->intento($otro, '2026-11-20 10:10:00', ResultadoIntento::CredencialesInvalidas);
        $this->intento($usuario, '2026-11-20 10:15:00', ResultadoIntento::CredencialesInvalidas);

        $this->comoUsuario($usuario)
            ->getJson('/api/v1/bienvenida')
            ->assertOk()
            ->assertJsonPath('data.intentos_fallidos.desde_ultima_sesion', 1)
            ->assertJsonCount(1, 'data.intentos_fallidos.recientes');
    }

    public function test_lista_como_maximo_los_cinco_intentos_fallidos_mas_recientes(): void
    {
        $usuario = Usuario::factory()->comun()->create();
        foreach (range(1, 7) as $hora) {
            $this->intento($usuario, sprintf('2026-11-20 %02d:00:00', $hora), ResultadoIntento::CredencialesInvalidas);
        }

        $respuesta = $this->comoUsuario($usuario)->getJson('/api/v1/bienvenida')->assertOk();

        $respuesta->assertJsonPath('data.intentos_fallidos.desde_ultima_sesion', 7);
        $this->assertSame(
            ['2026-11-20T07:00:00+00:00', '2026-11-20T06:00:00+00:00', '2026-11-20T05:00:00+00:00', '2026-11-20T04:00:00+00:00', '2026-11-20T03:00:00+00:00'],
            $respuesta->json('data.intentos_fallidos.recientes.*.fecha'),
        );
    }

    public function test_la_bienvenida_aparece_en_el_menu_de_ambos_roles(): void
    {
        foreach ([Usuario::factory()->administrador()->create(), Usuario::factory()->comun()->create()] as $usuario) {
            $this->comoUsuario($usuario)
                ->getJson('/api/v1/menu')
                ->assertOk()
                ->assertJsonPath('data.0.ruta', '/inicio');
        }
    }

    private function sesionCerrada(Usuario $usuario, string $ingreso, string $cierre): void
    {
        Sesion::create([
            'id_usuario' => $usuario->id_usuario,
            'fecha_ingreso' => $ingreso,
            'fecha_cierre' => $cierre,
            'token_hash' => hash('sha256', $ingreso.$usuario->id_usuario),
            'motivo_cierre' => MotivoCierreSesion::Logout,
            'ip' => '10.0.0.8',
        ]);
    }

    private function intento(Usuario $usuario, string $fecha, ResultadoIntento $resultado): void
    {
        IntentoLogin::create([
            'id_usuario' => $usuario->id_usuario,
            'resultado' => $resultado,
            'fecha' => $fecha,
            'ip' => '10.0.0.9',
        ]);
    }
}
