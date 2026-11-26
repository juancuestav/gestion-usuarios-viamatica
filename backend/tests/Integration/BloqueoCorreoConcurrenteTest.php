<?php

namespace Tests\Integration;

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Con dos conexiones reales: mientras una transacción está generando un correo,
 * otra no puede tomar el bloqueo de la misma base hasta que la primera termine.
 * Las altas con otra base no esperan.
 */
class BloqueoCorreoConcurrenteTest extends TestCase
{
    use DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();

        config(['database.connections.pgsql_b' => config('database.connections.pgsql')]);
    }

    protected function tearDown(): void
    {
        $this->truncateTablesForAllConnections();
        DB::purge('pgsql_b');

        parent::tearDown();
    }

    public function test_la_segunda_alta_con_la_misma_base_espera_a_que_termine_la_primera(): void
    {
        $a = DB::connection('pgsql');
        $b = DB::connection('pgsql_b');
        $intentar = fn (string $base) => $b->transaction(
            fn () => $b->selectOne('SELECT pg_try_advisory_xact_lock(hashtext(?)) AS obtenido', ['correo:'.$base])->obtenido,
        );

        $a->beginTransaction();
        $a->selectOne('SELECT fn_generar_correo_unico(?, ?)', ['jpiguavel', 'mail.com']);

        try {
            $this->assertFalse($intentar('jpiguavel'), 'La misma base debe esperar');
            $this->assertTrue($intentar('mmorav'), 'Otra base no espera');
        } finally {
            $a->commit();
        }

        $this->assertTrue($intentar('jpiguavel'), 'Al terminar la transacción se libera el bloqueo');
    }
}
