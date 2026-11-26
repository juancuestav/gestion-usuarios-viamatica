<?php

namespace Tests\Feature\Auth;

use App\Enums\MotivoCierreSesion;
use App\Models\Sesion;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\IniciaSesion;
use Tests\TestCase;

class ExpiracionSesionTest extends TestCase
{
    use IniciaSesion, RefreshDatabase;

    private const SESION = '/api/v1/auth/sesion';

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'seguridad.sesion.minutos_inactividad' => 30,
            'seguridad.sesion.horas_maximas' => 8,
        ]);
        $this->travelTo('2026-11-25 08:00:00');
    }

    public function test_la_sesion_expira_tras_treinta_minutos_sin_actividad(): void
    {
        $token = $this->tokenDe(Usuario::factory()->create());

        $this->travel(29)->minutes();
        $this->withToken($token)->getJson(self::SESION)->assertOk();

        $this->travel(31)->minutes();
        $this->withToken($token)->getJson(self::SESION)
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'SESION_EXPIRADA');
    }

    public function test_la_actividad_extiende_la_sesion(): void
    {
        $token = $this->tokenDe(Usuario::factory()->create());

        // 20 + 20 + 20 minutos con actividad: 60 minutos desde el ingreso
        foreach (range(1, 3) as $ignorado) {
            $this->travel(20)->minutes();
            $this->withToken($token)->getJson(self::SESION)->assertOk();
        }

        $this->assertSame('2026-11-25T09:30:00+00:00', Sesion::sole()->fecha_cierre->toIso8601String());
    }

    public function test_la_sesion_no_dura_mas_de_ocho_horas_aunque_haya_actividad(): void
    {
        $token = $this->tokenDe(Usuario::factory()->create());

        // Actividad cada 20 minutos hasta las 7 h 40 min
        foreach (range(1, 23) as $ignorado) {
            $this->travel(20)->minutes();
            $this->withToken($token)->getJson(self::SESION)->assertOk();
        }

        $this->assertSame('2026-11-25T16:00:00+00:00', Sesion::sole()->fecha_cierre->toIso8601String());

        $this->travelTo('2026-11-25 16:00:00');
        $this->withToken($token)->getJson(self::SESION)
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'SESION_EXPIRADA');
    }

    public function test_la_extension_se_escribe_como_maximo_una_vez_por_minuto(): void
    {
        $token = $this->tokenDe(Usuario::factory()->create());

        $this->travel(30)->seconds();
        $this->withToken($token)->getJson(self::SESION)->assertOk();
        $this->assertSame('2026-11-25T08:30:00+00:00', Sesion::sole()->fecha_cierre->toIso8601String());

        $this->travel(2)->minutes();
        $this->withToken($token)->getJson(self::SESION)->assertOk();
        $this->assertSame('2026-11-25T08:32:30+00:00', Sesion::sole()->fecha_cierre->toIso8601String());
    }

    public function test_la_respuesta_informa_la_nueva_expiracion(): void
    {
        $token = $this->tokenDe(Usuario::factory()->create());

        $this->travel(10)->minutes();

        $this->withToken($token)->getJson(self::SESION)
            ->assertOk()
            ->assertJsonPath('data.sesion.expira_en', '2026-11-25T08:40:00+00:00');
    }

    public function test_tras_expirar_se_puede_volver_a_ingresar_sin_conflicto(): void
    {
        $usuario = Usuario::factory()->create();
        $this->tokenDe($usuario);

        $this->travel(31)->minutes();

        $this->iniciarSesion($usuario)->assertOk();
        $this->assertSame(2, Sesion::query()->count());
    }

    public function test_el_comando_de_sincronizacion_marca_las_expiradas_y_apaga_el_indicador(): void
    {
        $vencido = Usuario::factory()->create();
        $vigente = Usuario::factory()->create();
        $this->tokenDe($vencido);

        $this->travel(20)->minutes();
        $this->tokenDe($vigente);

        $this->travel(15)->minutes();
        $this->artisan('sesiones:sincronizar')->assertSuccessful();

        $this->assertSame(MotivoCierreSesion::Expirada, $vencido->sesiones()->sole()->motivo_cierre);
        $this->assertFalse($vencido->fresh()->session_active);

        $this->assertNull($vigente->sesiones()->sole()->motivo_cierre);
        $this->assertTrue($vigente->fresh()->session_active);
    }

    public function test_el_cierre_conserva_la_hora_real_de_expiracion(): void
    {
        $usuario = Usuario::factory()->create();
        $token = $this->tokenDe($usuario);

        $this->travel(45)->minutes();
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertUnauthorized();

        // La sesión terminó a las 08:30 por inactividad, no cuando se intentó salir
        $this->assertSame('2026-11-25T08:30:00+00:00', Sesion::sole()->fecha_cierre->toIso8601String());
    }
}
