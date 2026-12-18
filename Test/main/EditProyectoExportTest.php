<?php
/**
 * This file is part of Proyectos plugin for FacturaScripts
 */

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\Lib\Calculator;
use FacturaScripts\Core\Lib\ControllerPermissions;
use FacturaScripts\Core\Response;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Controller\EditProyecto;
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\PresupuestoCliente;
use FacturaScripts\Dinamic\Model\Proyecto;
use FacturaScripts\Dinamic\Model\User;
use FacturaScripts\Dinamic\Model\WorkEvent;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use PHPUnit\Framework\TestCase;
use ZipArchive;

final class EditProyectoExportTest extends TestCase
{
    use DefaultSettingsTrait;
    use LogErrorsTrait;

    protected array $models = [];

    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();

        // la tabla work_events debe existir antes de guardar presupuestos: la cola de trabajos
        // guarda eventos dentro de una transacción y ahí no se pueden crear tablas
        new WorkEvent();

        // el motor PDF guarda la caché de fuentes en MyFiles/Cache, que el entorno de tests no crea
        Tools::folderCheckOrCreate(Tools::folder('MyFiles', 'Cache'));
    }

    public function testBotonesSonEnlaces(): void
    {
        $project = $this->newProject();
        $controller = $this->newController($project);
        $html = $controller->tab('ListPresupuestoCliente')->getRow('actions')->render();

        // enlaces y no acciones: el PDF en otra pestaña y el Excel sin enviar el formulario (el spinner no se quitaría)
        $this->assertMatchesRegularExpression('#<a\s+target="_blank"[^>]+action=export-estimations-PDF#', $html);
        $this->assertMatchesRegularExpression('#<a\s+class="[^"]*"\s+href="[^"]*action=export-estimations-XLS#', $html);
    }

    public function testExportarExcel(): void
    {
        $project = $this->newProject();
        $first = $this->newEstimation($project, null);
        $second = $this->newEstimation($project, 'IRPF15');

        $content = $this->export($project, 'export-estimations-XLS');
        $file = tempnam(sys_get_temp_dir(), 'xls');
        file_put_contents($file, $content);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($file));

        $sheets = [];
        preg_match_all('#name="([^"]+)"#', $zip->getFromName('xl/workbook.xml'), $sheets);
        foreach (['presupuestos', 'impuestos', 'forma-de-pago'] as $sheet) {
            $this->assertContains($sheet, $sheets[1]);
        }

        // el resumen tiene los datos: las filas van por etiqueta, como las cabeceras de ExportManager
        $summary = $zip->getFromName('xl/worksheets/sheet' . (array_search('presupuestos', $sheets[1]) + 1) . '.xml');
        $this->assertStringContainsString($first->codigo, $summary);
        $this->assertStringContainsString($second->codigo, $summary);

        // la misma retención con y sin código sale en una sola fila, y sin el ' que el XLS pone a los textos con -
        $taxes = $zip->getFromName('xl/worksheets/sheet' . (array_search('impuestos', $sheets[1]) + 1) . '.xml');
        $this->assertSame(1, substr_count($taxes, 'IRPF'));
        $this->assertStringNotContainsString("'-", html_entity_decode($taxes, ENT_QUOTES | ENT_XML1));
        $zip->close();
        unlink($file);
    }

    public function testExportarPdf(): void
    {
        $project = $this->newProject();
        $this->newEstimation($project);

        $this->assertStringStartsWith('%PDF', $this->export($project, 'export-estimations-PDF'));
    }

    public function testSinPresupuestosNoExporta(): void
    {
        $project = $this->newProject();
        $this->assertSame('', $this->export($project, 'export-estimations-PDF'));
    }

    protected function export(Proyecto $project, string $action): string
    {
        $controller = $this->newController($project);
        $response = new Response();
        (function () use ($response, $action) {
            $this->response = $response;
            $this->execAfterAction($action);
        })->call($controller);
        return (string)$response->getContent();
    }

    protected function newController(Proyecto $project): EditProyecto
    {
        $user = new User();
        $user->nick = 'testexp' . mt_rand(1, 99999);
        $user->email = $user->nick . '@ejemplo.com';
        $user->admin = true;
        $user->setPassword('test1234');
        $this->assertTrue($user->save());
        $this->models[] = $user;

        $controller = new EditProyecto('EditProyecto', '/EditProyecto');
        $controller->user = $user;
        $controller->permissions = new ControllerPermissions($user, 'EditProyecto');
        (fn() => $this->createViews())->call($controller);
        $this->assertTrue($controller->getModel()->load($project->id()));
        return $controller;
    }

    protected function newEstimation(Proyecto $project, ?string $codretencion = null): PresupuestoCliente
    {
        $customer = new Cliente();
        $customer->cifnif = 'B' . mt_rand(1, 999999);
        $customer->nombre = 'Cliente export ' . mt_rand(1, 99999);
        $this->assertTrue($customer->save());
        $this->models[] = $customer;

        $estimation = new PresupuestoCliente();
        $estimation->setSubject($customer);
        $estimation->idproyecto = $project->id();
        $this->assertTrue($estimation->save());
        $line = $estimation->getNewLine();
        $line->cantidad = 1;
        $line->pvpunitario = 100;
        $line->irpf = 15;
        $line->codretencion = $codretencion;
        $this->assertTrue($line->save());
        $lines = $estimation->getLines();
        $this->assertTrue(Calculator::calculate($estimation, $lines, true));
        // tearDown borra en orden inverso: el presupuesto antes que su cliente, que no se puede borrar con él
        $this->models[] = $estimation;
        return $estimation;
    }

    protected function newProject(): Proyecto
    {
        $project = new Proyecto();
        $project->nombre = 'Proyecto export ' . mt_rand(1, 99999);
        $this->assertTrue($project->save());
        $this->models[] = $project;
        return $project;
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->models) as $model) {
            $model->delete();
        }
        $this->models = [];
        $this->logErrors();
    }
}
