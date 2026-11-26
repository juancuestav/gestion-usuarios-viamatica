<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Las pruebas vacían la base. Si la configuración quedó cacheada (config:cache),
     * Laravel ignora las variables de phpunit.xml y apuntaría a la base real: se
     * aborta antes de tocarla.
     */
    public function createApplication()
    {
        $app = parent::createApplication();
        $config = $app['config'];
        $base = $config->get('database.connections.'.$config->get('database.default').'.database');

        if (! str_ends_with((string) $base, '_test')) {
            throw new RuntimeException("Las pruebas solo se ejecutan contra una base *_test, no contra [{$base}]. Ejecute php artisan config:clear.");
        }

        return $app;
    }

    /**
     * Cada solicitud de una prueba se resuelve como en producción, donde cada una
     * llega a una aplicación nueva: sin el usuario que el guard resolvió antes.
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $this->app['auth']->forgetGuards();

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
