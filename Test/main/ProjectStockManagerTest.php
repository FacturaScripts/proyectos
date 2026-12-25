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
namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\Lib\Calculator;
use FacturaScripts\Core\Model\Base\TransformerDocument;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Lib\BusinessDocumentGenerator;
use FacturaScripts\Dinamic\Lib\ProjectStockManager;
use FacturaScripts\Dinamic\Model\AlbaranCliente;
use FacturaScripts\Dinamic\Model\AlbaranProveedor;
use FacturaScripts\Dinamic\Model\PagoCliente;
use FacturaScripts\Dinamic\Model\PagoProveedor;
use FacturaScripts\Dinamic\Model\Producto;
use FacturaScripts\Dinamic\Model\Proyecto;
use FacturaScripts\Dinamic\Model\Stock;
use FacturaScripts\Dinamic\Model\StockProyecto;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use FacturaScripts\Test\Traits\RandomDataTrait;
use PHPUnit\Framework\TestCase;

/**
 * Pruebas de ProjectStockManager: el stock del proyecto debe coincidir con lo que sus documentos
 * mueven en el almacén, también cuando un albarán se factura en parte.
 */
final class ProjectStockManagerTest extends TestCase
{
    use DefaultSettingsTrait;
    use LogErrorsTrait;
    use RandomDataTrait;

    /** @var mixed valor previo del ajuste proyectos.stock */
    private $previousStockSetting;

    /**
     * Prepara la configuración por defecto y las tablas que consultan los recibos.
     */
    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();

        // las tablas de pagos deben existir antes de borrar facturas: los recibos las consultan
        // dentro de una transacción y en PostgreSQL no se pueden crear ahí
        new PagoCliente();
        new PagoProveedor();
    }

    /**
     * Activa el stock de proyecto: sin el ajuste, rebuild() no hace nada.
     */
    protected function setUp(): void
    {
        $this->previousStockSetting = Tools::settings('proyectos', 'stock');
        Tools::settingsSet('proyectos', 'stock', true);
    }

    /**
     * Facturar parte de un albarán de venta no resta dos veces las unidades facturadas.
     */
    public function testPartialCustomerInvoice(): void
    {
        $customer = $this->getRandomCustomer();
        $this->assertTrue($customer->save(), 'No se pudo guardar el cliente');

        $deliveryNote = new AlbaranCliente();
        $deliveryNote->setSubject($customer);
        $this->checkPartialInvoice($deliveryNote, 'FacturaCliente', -10);

        $this->assertTrue($customer->getDefaultAddress()->delete(), 'No se pudo eliminar el contacto');
        $this->assertTrue($customer->delete(), 'No se pudo eliminar el cliente');
    }

    /**
     * Facturar parte de un albarán de compra no suma dos veces las unidades facturadas.
     */
    public function testPartialSupplierInvoice(): void
    {
        $supplier = $this->getRandomSupplier();
        $this->assertTrue($supplier->save(), 'No se pudo guardar el proveedor');

        $deliveryNote = new AlbaranProveedor();
        $deliveryNote->setSubject($supplier);
        $this->checkPartialInvoice($deliveryNote, 'FacturaProveedor', 10);

        $this->assertTrue($supplier->getDefaultAddress()->delete(), 'No se pudo eliminar el contacto');
        $this->assertTrue($supplier->delete(), 'No se pudo eliminar el proveedor');
    }

    /**
     * Crea un albarán de 10 unidades en un proyecto, factura 4 y después las 6 restantes. En cada paso
     * el stock del proyecto debe ser el esperado y coincidir con el del almacén, que empieza en 0.
     *
     * @param TransformerDocument $deliveryNote albarán sin guardar, con su cliente o proveedor.
     * @param string $invoiceModel modelo de la factura que se genera.
     * @param float $expected stock esperado.
     */
    private function checkPartialInvoice(TransformerDocument $deliveryNote, string $invoiceModel, float $expected): void
    {
        $project = new Proyecto();
        $this->assertTrue($project->save(), 'No se pudo guardar el proyecto');

        $product = $this->getRandomProduct();
        $product->nostock = false;
        $product->ventasinstock = true;
        $this->assertTrue($product->save(), 'No se pudo guardar el producto');

        $deliveryNote->idproyecto = $project->id();
        $this->assertTrue($deliveryNote->save(), 'No se pudo guardar el albarán');
        $line = $deliveryNote->getNewProductLine($product->referencia);
        $line->cantidad = 10;
        $line->pvpunitario = 5;
        $this->assertTrue($line->save(), 'No se pudo guardar la línea');
        $lines = $deliveryNote->getLines();
        $this->assertTrue(Calculator::calculate($deliveryNote, $lines, true), 'No se pudo calcular el albarán');
        $this->checkStock($project, $product, $expected);

        // facturamos 4 unidades y después las 6 restantes
        $invoices = [];
        foreach ([4, 6] as $quantity) {
            $lines = $deliveryNote->getLines();
            $generator = new BusinessDocumentGenerator();
            $this->assertTrue(
                $generator->generate($deliveryNote, $invoiceModel, $lines, [$lines[0]->id() => $quantity]),
                'No se pudo generar la factura'
            );
            $invoices[] = $generator->getLastDocs()[0];
            $this->checkStock($project, $product, $expected);
        }

        // eliminamos
        foreach (array_reverse($invoices) as $invoice) {
            $this->assertTrue($invoice->delete(), 'No se pudo eliminar la factura');
        }
        $this->assertTrue($deliveryNote->load($deliveryNote->id()), 'No se pudo recargar el albarán');
        $this->assertTrue($deliveryNote->delete(), 'No se pudo eliminar el albarán');
        $this->assertTrue($project->delete(), 'No se pudo eliminar el proyecto');
        $this->assertTrue($product->delete(), 'No se pudo eliminar el producto');
    }

    /**
     * Reconstruye el stock del proyecto y lo compara con el esperado y con el del almacén.
     */
    private function checkStock(Proyecto $project, Producto $product, float $expected): void
    {
        ProjectStockManager::rebuild($project->id());

        $projectStock = new StockProyecto();
        $where = [
            Where::eq('idproyecto', $project->id()),
            Where::eq('referencia', $product->referencia)
        ];
        $this->assertTrue($projectStock->loadWhere($where), 'No existe el stock del proyecto');
        $this->assertEquals($expected, $projectStock->cantidad, 'Stock del proyecto incorrecto');

        $stock = new Stock();
        $this->assertTrue($stock->loadWhereEq('referencia', $product->referencia), 'No existe el stock del almacén');
        $this->assertEquals($expected, $stock->cantidad, 'Stock del almacén incorrecto');
    }

    protected function tearDown(): void
    {
        Tools::settingsSet('proyectos', 'stock', $this->previousStockSetting);
        $this->logErrors();
    }
}
