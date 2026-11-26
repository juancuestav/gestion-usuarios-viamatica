<?php

namespace Tests\Integration;

use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * El inicio de sesión bloquea la fila del usuario (SELECT ... FOR UPDATE) para
 * atender de a uno los ingresos simultáneos. Con dos conexiones reales se
 * comprueba que mientras una transacción tiene la fila, otra no puede tomarla.
 *
 * Usa truncado en lugar de transacciones: los datos deben estar confirmados
 * para que la segunda conexión los vea.
 */
class BloqueoDeFilaTest extends TestCase
{
    use DatabaseTruncation;

    private const BLOQUEO_NO_DISPONIBLE = '55P03';

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.pgsql_b' => config('database.connections.pgsql')]);
    }

    protected function tearDown(): void
    {
        // Deja la base vacía para las pruebas que corren dentro de transacciones
        $this->truncateTablesForAllConnections();
        DB::purge('pgsql_b');

        parent::tearDown();
    }

    public function test_mientras_un_ingreso_tiene_bloqueado_al_usuario_otra_conexion_no_puede_tomarlo(): void
    {
        $usuario = Usuario::factory()->create();
        $consulta = 'SELECT id_usuario FROM usuarios WHERE id_usuario = ? FOR UPDATE NOWAIT';

        $a = DB::connection('pgsql');
        $b = DB::connection('pgsql_b');

        $a->beginTransaction();
        $a->table('usuarios')->where('id_usuario', $usuario->id_usuario)->lockForUpdate()->first();

        try {
            $b->select($consulta, [$usuario->id_usuario]);
            $this->fail('La segunda conexión no debió obtener el bloqueo.');
        } catch (QueryException $e) {
            $this->assertSame(self::BLOQUEO_NO_DISPONIBLE, (string) $e->getCode());
        } finally {
            $a->rollBack();
        }

        // Liberado el bloqueo, la segunda conexión sí lo obtiene
        $filas = $b->transaction(fn () => $b->select($consulta, [$usuario->id_usuario]));
        $this->assertCount(1, $filas);
    }
}
