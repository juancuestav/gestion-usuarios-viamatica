<?php

namespace Tests\Feature;

use Tests\TestCase;

class SaludTest extends TestCase
{
    public function test_la_aplicacion_responde_el_chequeo_de_salud(): void
    {
        $this->get('/up')->assertOk();
    }
}
