<?php

namespace Tests\Unit;

use App\CargaMasiva\LectorArchivo;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NormalizarFechaCargaTest extends TestCase
{
    public static function fechasAceptadas(): array
    {
        return [
            'ISO' => ['1990-05-14', '1990-05-14'],
            'día/mes/año' => ['14/05/1990', '1990-05-14'],
            'sin ceros' => ['8/3/1992', '1992-03-08'],
            'con guiones' => ['14-05-1990', '1990-05-14'],
            'número de serie de Excel' => ['33007', '1990-05-14'],
        ];
    }

    #[DataProvider('fechasAceptadas')]
    public function test_lleva_a_formato_iso_las_fechas_aceptadas(string $valor, string $esperado): void
    {
        $this->assertSame($esperado, LectorArchivo::normalizarFecha($valor));
    }

    public static function fechasNoValidas(): array
    {
        return [
            'día inexistente' => ['31/02/1990'],
            'año de dos cifras' => ['8/3/92'],
            'mes/día/año' => ['05/14/1990'],
            'texto' => ['ayer'],
            'vacía' => [''],
        ];
    }

    #[DataProvider('fechasNoValidas')]
    public function test_deja_sin_cambios_lo_que_no_es_una_fecha_valida_para_que_la_validacion_lo_reporte(string $valor): void
    {
        $this->assertSame($valor, LectorArchivo::normalizarFecha($valor));
    }
}
