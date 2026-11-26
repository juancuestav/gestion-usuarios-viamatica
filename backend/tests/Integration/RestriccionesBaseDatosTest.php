<?php

namespace Tests\Integration;

use App\Enums\EstadoUsuario;
use App\Models\Persona;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Verifica que las reglas críticas se cumplen en la propia base de datos,
 * aunque una escritura no pase por la aplicación.
 */
class RestriccionesBaseDatosTest extends TestCase
{
    use RefreshDatabase;

    private const CHECK = '23514';

    private const UNICIDAD = '23505';

    private const EXCLUSION = '23P01';

    private const VALOR_DEMASIADO_LARGO = '22001';

    public function test_la_identificacion_debe_tener_diez_digitos(): void
    {
        foreach (['12345', '12345678ab'] as $identificacion) {
            $this->assertViolaRestriccion(self::CHECK, fn () => Persona::factory()->create([
                'identificacion' => $identificacion,
            ]));
        }

        $this->assertViolaRestriccion(self::VALOR_DEMASIADO_LARGO, fn () => Persona::factory()->create([
            'identificacion' => '12345678901',
        ]));
    }

    public function test_la_identificacion_no_admite_cuatro_digitos_iguales_consecutivos(): void
    {
        $this->assertViolaRestriccion(self::CHECK, fn () => Persona::factory()->create([
            'identificacion' => '0912222234',
        ]));

        Persona::factory()->create(['identificacion' => '0912223334']);
        $this->assertDatabaseHas('persona', ['identificacion' => '0912223334']);
    }

    public function test_la_identificacion_es_unica(): void
    {
        Persona::factory()->create(['identificacion' => '1203574901']);

        $this->assertViolaRestriccion(self::UNICIDAD, fn () => Persona::factory()->create([
            'identificacion' => '1203574901',
        ]));
    }

    public function test_el_estado_del_usuario_solo_admite_valores_conocidos(): void
    {
        $usuario = Usuario::factory()->create();

        $this->assertViolaRestriccion(self::CHECK, fn () => DB::table('usuarios')
            ->where('id_usuario', $usuario->id_usuario)
            ->update(['status' => 'SUSPENDIDO']));
    }

    public function test_el_indicador_de_sesion_activa_solo_admite_s_o_n(): void
    {
        $usuario = Usuario::factory()->create();

        $this->assertViolaRestriccion(self::CHECK, fn () => DB::table('usuarios')
            ->where('id_usuario', $usuario->id_usuario)
            ->update(['session_active' => 'X']));
    }

    public function test_el_nombre_de_usuario_es_unico_sin_distinguir_mayusculas(): void
    {
        Usuario::factory()->create(['user_name' => 'Admin2026']);

        $this->assertViolaRestriccion(self::UNICIDAD, fn () => Usuario::factory()->create([
            'user_name' => 'ADMIN2026',
        ]));
    }

    public function test_una_persona_solo_puede_tener_una_cuenta(): void
    {
        $persona = Persona::factory()->create();
        Usuario::factory()->for($persona)->create();

        $this->assertViolaRestriccion(self::UNICIDAD, fn () => Usuario::factory()->for($persona)->create());
    }

    public function test_no_se_permiten_dos_sesiones_solapadas_del_mismo_usuario(): void
    {
        $usuario = Usuario::factory()->create();
        $this->insertarSesion($usuario->id_usuario, '2026-11-25 10:00:00', '2026-11-25 10:30:00');

        $this->assertViolaRestriccion(self::EXCLUSION, fn () => $this->insertarSesion(
            $usuario->id_usuario,
            '2026-11-25 10:15:00',
            '2026-11-25 10:45:00',
        ));
    }

    public function test_una_sesion_puede_empezar_justo_cuando_cierra_la_anterior(): void
    {
        $usuario = Usuario::factory()->create();

        $this->insertarSesion($usuario->id_usuario, '2026-11-25 10:00:00', '2026-11-25 10:30:00');
        $this->insertarSesion($usuario->id_usuario, '2026-11-25 10:30:00', '2026-11-25 11:00:00');

        $this->assertSame(2, DB::table('sessions')->where('id_usuario', $usuario->id_usuario)->count());
    }

    public function test_usuarios_distintos_pueden_tener_sesiones_simultaneas(): void
    {
        $primero = Usuario::factory()->create();
        $segundo = Usuario::factory()->create();

        $this->insertarSesion($primero->id_usuario, '2026-11-25 10:00:00', '2026-11-25 10:30:00');
        $this->insertarSesion($segundo->id_usuario, '2026-11-25 10:00:00', '2026-11-25 10:30:00');

        $this->assertSame(2, DB::table('sessions')->count());
    }

    public function test_el_estado_se_lee_sin_el_relleno_de_char(): void
    {
        $usuario = Usuario::factory()->create();

        $crudo = DB::table('usuarios')->where('id_usuario', $usuario->id_usuario)->value('status');

        $this->assertSame(20, strlen($crudo));
        $this->assertSame(EstadoUsuario::Activo, $usuario->fresh()->status);
    }

    private function insertarSesion(int $idUsuario, string $ingreso, string $cierre): void
    {
        DB::table('sessions')->insert([
            'id_usuario' => $idUsuario,
            'fecha_ingreso' => $ingreso,
            'fecha_cierre' => $cierre,
            'token_hash' => hash('sha256', $idUsuario.$ingreso),
        ]);
    }

    /**
     * Ejecuta la escritura dentro de un savepoint para que el error no aborte
     * la transacción que envuelve a cada prueba.
     */
    private function assertViolaRestriccion(string $sqlstate, callable $escritura): void
    {
        try {
            DB::transaction($escritura);
        } catch (QueryException $e) {
            $this->assertSame($sqlstate, (string) $e->getCode(), $e->getMessage());

            return;
        }

        $this->fail("Se esperaba una violación de restricción (SQLSTATE {$sqlstate}).");
    }
}
