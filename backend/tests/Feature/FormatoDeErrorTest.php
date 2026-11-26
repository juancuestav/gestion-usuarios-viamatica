<?php

namespace Tests\Feature;

use App\Exceptions\ExcepcionDeNegocio;
use App\Models\Persona;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class FormatoDeErrorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::post('api/v1/prueba/validacion', fn (Request $request) => $request->validate([
            'nombres' => ['required', 'string'],
        ]));
        Route::get('api/v1/prueba/no-controlada', fn () => throw new RuntimeException('detalle interno con credenciales'));
        Route::get('api/v1/prueba/negocio', fn () => throw new class('La cuenta está bloqueada.') extends ExcepcionDeNegocio
        {
            public function status(): int
            {
                return 423;
            }

            public function codigo(): string
            {
                return 'CUENTA_BLOQUEADA';
            }

            public function datos(): ?array
            {
                return ['intentos' => 3];
            }
        });
        Route::get('api/v1/prueba/sin-sesion', fn () => throw new AuthenticationException);
        Route::get('api/v1/prueba/sin-permiso', fn () => throw new AuthorizationException);
        Route::get('api/v1/prueba/limitada', fn () => 'ok')->middleware('throttle:1,1');
        Route::post('api/v1/prueba/duplicado', function () {
            Persona::factory()->create(['identificacion' => '1203574901']);
            Persona::factory()->create(['identificacion' => '1203574901']);
        });
    }

    public function test_una_ruta_inexistente_responde_404_con_el_formato_comun(): void
    {
        $respuesta = $this->getJson('/api/v1/no-existe');

        $respuesta->assertNotFound()->assertExactJson([
            'mensaje' => 'El recurso solicitado no existe.',
            'codigo' => 'NO_ENCONTRADO',
            'referencia' => $respuesta->headers->get('X-Request-Id'),
        ]);
    }

    public function test_un_error_de_validacion_responde_422_con_los_errores_por_campo_en_espanol(): void
    {
        $this->postJson('/api/v1/prueba/validacion', [])
            ->assertUnprocessable()
            ->assertJsonPath('codigo', 'VALIDACION')
            ->assertJsonPath('errores.nombres.0', 'El campo nombres es obligatorio.');
    }

    public function test_una_excepcion_no_controlada_responde_500_sin_exponer_detalles(): void
    {
        $respuesta = $this->getJson('/api/v1/prueba/no-controlada');

        $respuesta->assertStatus(500)->assertJsonPath('codigo', 'ERROR_INTERNO');
        $this->assertStringNotContainsString('credenciales', $respuesta->getContent());
        $this->assertStringNotContainsString('RuntimeException', $respuesta->getContent());
    }

    public function test_una_excepcion_de_negocio_usa_su_estado_codigo_y_datos(): void
    {
        $this->getJson('/api/v1/prueba/negocio')
            ->assertStatus(423)
            ->assertJsonPath('codigo', 'CUENTA_BLOQUEADA')
            ->assertJsonPath('mensaje', 'La cuenta está bloqueada.')
            ->assertJsonPath('datos.intentos', 3);
    }

    public function test_sin_sesion_responde_401(): void
    {
        $this->getJson('/api/v1/prueba/sin-sesion')
            ->assertUnauthorized()
            ->assertJsonPath('codigo', 'NO_AUTENTICADO');
    }

    public function test_sin_permiso_responde_403(): void
    {
        $this->getJson('/api/v1/prueba/sin-permiso')
            ->assertForbidden()
            ->assertJsonPath('codigo', 'NO_AUTORIZADO');
    }

    public function test_el_exceso_de_solicitudes_responde_429_con_retry_after(): void
    {
        $this->getJson('/api/v1/prueba/limitada')->assertOk();

        $this->getJson('/api/v1/prueba/limitada')
            ->assertStatus(429)
            ->assertJsonPath('codigo', 'DEMASIADAS_SOLICITUDES')
            ->assertHeader('Retry-After');
    }

    public function test_una_violacion_de_unicidad_de_la_base_se_responde_como_422_del_campo(): void
    {
        $this->postJson('/api/v1/prueba/duplicado')
            ->assertUnprocessable()
            ->assertJsonPath('errores.identificacion.0', 'La identificación ya está registrada.');
    }

    public function test_cada_respuesta_lleva_un_identificador_que_coincide_con_la_referencia(): void
    {
        $respuesta = $this->getJson('/api/v1/prueba/sin-permiso');

        $id = $respuesta->headers->get('X-Request-Id');
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $id);
        $respuesta->assertJsonPath('referencia', $id);
    }

    public function test_se_respeta_el_identificador_enviado_por_el_proxy(): void
    {
        $this->withHeader('X-Request-Id', 'nginx-1234abcd')
            ->getJson('/api/v1/prueba/sin-permiso')
            ->assertHeader('X-Request-Id', 'nginx-1234abcd')
            ->assertJsonPath('referencia', 'nginx-1234abcd');
    }
}
