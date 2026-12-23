<?php
/**
 * This file is part of Proyectos plugin for FacturaScripts
 * Copyright (C) 2026 Carlos Garcia Gomez <carlos@facturascripts.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU Lesser General Public License for more details.
 *
 * You should have received a copy of the GNU Lesser General Public License
 * along with this program. If not, see <http://www.gnu.org/licenses/>.
 */

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Lib\FirmaEjemplos;
use FacturaScripts\Dinamic\Lib\FirmaFuentes;
use FacturaScripts\Dinamic\Lib\FirmaPlantillaManager;
use FacturaScripts\Dinamic\Lib\FirmaSolicitudManager;
use FacturaScripts\Dinamic\Model\FirmaPlantilla;
use FacturaScripts\Dinamic\Model\Proyecto;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use FacturaScripts\Test\Traits\RandomDataTrait;
use PHPUnit\Framework\TestCase;

/**
 * Comprueba las plantillas legales de los proyectos: ejemplo, datos y dónde se guardan.
 *
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
final class FirmaProyectosTest extends TestCase
{
    use DefaultSettingsTrait;
    use LogErrorsTrait;
    use RandomDataTrait;

    /** Prepara la configuración por defecto. */
    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();
    }

    /** Necesita una versión de FirmarDocumentos que admita datos de otros plugins. */
    protected function setUp(): void
    {
        if (false === class_exists('FacturaScripts\\Plugins\\FirmarDocumentos\\Lib\\FirmaFuenteBase')) {
            $this->markTestSkipped('FirmarDocumentos 2.0');
        }
    }

    /** El acta lleva los datos del proyecto, y la fecha de entrega que confirma el cliente vuelve a él. */
    public function testActaDeEntrega(): void
    {
        $this->assertSame(6, FirmaEjemplos::create());
        $template = FirmaPlantilla::findWhere([Where::eq('ejemplo', 'entrega')]);
        $this->assertNotNull($template);
        $this->assertSame([], $template->unknownKeys());
        $this->assertFalse($template->activa);

        // la completamos y la activamos
        $template->texto = preg_replace('/\[COMPLETAR[^\]]*\]/', 'completado', $template->texto);
        $template->activa = true;
        $this->assertTrue($template->save());

        $customer = $this->getRandomCustomer();
        $customer->email = 'cliente@example.com';
        $this->assertTrue($customer->save());
        $project = new Proyecto();
        $project->codcliente = $customer->codcliente;
        $project->nombre = 'Reforma & cocina';
        $this->assertTrue($project->save());
        $this->assertTrue(FirmaFuentes::sendsFrom('Proyecto'));

        $request = FirmaPlantillaManager::sendTo($template, $customer, [], [], [], $project);
        $this->assertNotNull($request);
        $this->assertSame('Proyecto', $request->model_name);
        $this->assertSame('Reforma & cocina', $request->templateData()['erp']['proyecto_nombre']);

        $signer = $request->getFirmantes()[0];
        $this->assertTrue(FirmaPlantillaManager::fill($signer, ['name' => 'Ana', 'fields' => [
            'conforme' => '1', 'fecha_entrega' => '2027-01-15', 'identificador_fiscal' => '00000000T',
            'razon_social' => 'Ana', 'revisado' => '1',
        ]]));
        $this->assertTrue($signer->reload());
        $this->assertTrue(FirmaSolicitudManager::sign($signer, ['firma_data' => $this->png(), 'signer_name' => 'Ana']));
        $this->assertTrue($request->reload());

        $this->assertTrue(FirmaPlantillaManager::apply($request, ['fecha_entrega']));
        $this->assertTrue($project->reload());
        $this->assertSame('15-01-2027', $project->fechafin);
        $this->assertTrue($project->delete());
    }

    /**
     * Firma de ejemplo.
     *
     * @return string
     */
    private function png(): string
    {
        $image = imagecreatetruecolor(20, 10);
        ob_start();
        imagepng($image);
        return 'data:image/png;base64,' . base64_encode(ob_get_clean());
    }

    /** Comprueba que no queden errores en el log. */
    protected function tearDown(): void
    {
        $this->logErrors();
    }
}
