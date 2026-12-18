<?php
/**
 * This file is part of Proyectos plugin for FacturaScripts
 */

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Dinamic\Controller\CopyModel;
use FacturaScripts\Dinamic\Model\FacturaProveedor;
use FacturaScripts\Dinamic\Model\PresupuestoCliente;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use PHPUnit\Framework\TestCase;

final class CopyModelTest extends TestCase
{
    use LogErrorsTrait;

    public function testDuplicarConservaElProyecto(): void
    {
        $controller = new CopyModel('CopyModel', '/CopyModel');
        $cases = [[new PresupuestoCliente(), 'beforeSaveSales'], [new FacturaProveedor(), 'beforeSavePurchase']];
        foreach ($cases as [$original, $hook]) {
            $controller->model = $original;

            $original->idproyecto = 7;
            $copy = new $original();
            $this->assertTrue($controller->pipeFalse($hook, $copy), $hook);
            $this->assertEquals(7, $copy->idproyecto, $hook);

            $original->idproyecto = null;
            $copy = new $original();
            $this->assertTrue($controller->pipeFalse($hook, $copy), $hook);
            $this->assertNull($copy->idproyecto, $hook);
        }
    }

    protected function tearDown(): void
    {
        $this->logErrors();
    }
}
