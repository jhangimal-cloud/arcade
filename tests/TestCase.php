<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * RefreshDatabase borra y vuelve a migrar la base configurada. Si por un
     * despiste apuntara a la de DEV o producción, se llevaría los datos. Se
     * comprueba aquí, antes de que ningún trait toque la base.
     */
    protected function refreshApplication()
    {
        parent::refreshApplication();

        $conexion = config('database.default');
        $base = (string) config("database.connections.{$conexion}.database");

        if ($base !== ':memory:' && ! str_contains(strtolower($base), 'test')) {
            throw new RuntimeException("Las pruebas apuntan a la base «{$base}», que no parece de pruebas.");
        }
    }
}
