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

use FacturaScripts\Core\Model\User;
use FacturaScripts\Plugins\Proyectos\Controller\ListProyecto;
use FacturaScripts\Plugins\Proyectos\Lib\ProjectReport;
use FacturaScripts\Plugins\Proyectos\Model\Proyecto;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use PHPUnit\Framework\TestCase;

/**
 * Los proyectos de estos tests se crean en 1990 y el informe se filtra por ese año,
 * para no contar los proyectos de otros tests.
 */
final class ProjectReportTest extends TestCase
{
    use DefaultSettingsTrait;
    use LogErrorsTrait;

    /** @var array */
    private $models = [];

    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();
    }

    public function testAttention(): void
    {
        $late = $this->newProject(['fechafin' => date('Y-m-d', strtotime('-3 days')), 'beneficio' => 10]);
        $veryLate = $this->newProject(['fechafin' => date('Y-m-d', strtotime('-30 days')), 'beneficio' => -5]);
        $losses = $this->newProject(['fechafin' => date('Y-m-d', strtotime('+3 days')), 'beneficio' => -20]);
        $moreLosses = $this->newProject(['beneficio' => -50]);

        // estos no requieren atención: termina hoy, y cerrado aunque esté retrasado y con pérdidas
        $this->newProject(['fechafin' => date('Y-m-d'), 'beneficio' => 10]);
        $this->newProject(['fechafin' => '1990-02-01', 'beneficio' => -10, 'idestado' => $this->closedStatus()]);

        $rows = $this->report()->attention();
        $expected = [$veryLate->idproyecto, $late->idproyecto, $moreLosses->idproyecto, $losses->idproyecto];
        $this->assertEquals($expected, array_column($rows, 'idproyecto'));
        $this->assertEquals([30, 3, 0, 0], array_column($rows, 'days'));

        $totals = $this->report()->totals();
        $this->assertEquals(6, $totals['total']);
        $this->assertEquals(5, $totals['opened']);
        $this->assertEquals(2, $totals['overdue']);
        $this->assertEquals(4, $totals['attention']);
    }

    public function testMonthsAreNotSkipped(): void
    {
        // restar meses desde el día 29, 30 o 31 se saltaba febrero
        $this->newProject(['fecha' => '1990-02-10']);
        $this->newProject(['fecha' => '1990-12-31']);
        $this->newProject(['fecha' => '1989-12-31']);

        $months = $this->report('1989-01-01', '1990-12-31')->byMonth();
        $this->assertCount(12, $months);
        $this->assertEquals('1990-01', array_key_first($months));
        $this->assertEquals('1990-12', array_key_last($months));
        $this->assertEquals(1, $months['1990-02']);
        $this->assertEquals(0, $months['1990-03']);
        $this->assertEquals(1, $months['1990-12']);

        // si la fecha inicial es posterior, el gráfico empieza en su mes
        $months = $this->report('1990-11-15', '1990-12-31')->byMonth();
        $this->assertEquals(['1990-11' => 0, '1990-12' => 1], $months);
    }

    public function testFilters(): void
    {
        $filters = $this->report('1990-12-31', '1990-01-01')->filters();
        $this->assertEquals('1990-01-01', $filters['from']);
        $this->assertEquals('1990-12-31', $filters['to']);

        // las fechas no válidas se ignoran
        $filters = $this->report("1990-01-01' OR 1=1", '1990-02-31')->filters();
        $this->assertEquals('', $filters['from']);
        $this->assertEquals('', $filters['to']);

        $project = $this->newProject([]);
        $report = new ProjectReport($this->admin(), '1990-01-01', '1990-12-31', $project->idempresa);
        $this->assertEquals(1, $report->totals()['total']);
        $report = new ProjectReport($this->admin(), '1990-01-01', '1990-12-31', 99999);
        $this->assertEquals(0, $report->totals()['total']);
        $this->assertEquals([], $report->attention());
    }

    public function testTotalsAndStatus(): void
    {
        $this->newProject(['totalventas' => 200, 'beneficio' => 50, 'totalpendientefacturar' => 80,
            'fechafin' => '1990-02-01', 'nombre' => "L'Horta & Co"]);
        $this->newProject(['totalventas' => 1000, 'beneficio' => 1000, 'totalpendientefacturar' => 1000,
            'idestado' => $this->closedStatus()]);

        // las cifras de dinero son solo de los proyectos abiertos
        $totals = $this->report()->totals();
        $this->assertEquals(200, $totals['sales']);
        $this->assertEquals(50, $totals['profit']);
        $this->assertEquals(25, $totals['margin']);
        $this->assertEquals(80, $totals['pending']);

        // los nombres se devuelven sin codificar, porque la vista ya los escapa
        $this->assertEquals("L'Horta & Co", $this->report()->attention()[0]['nombre']);

        // el desglose por estado incluye los cerrados, detrás de los abiertos
        $rows = $this->report()->byStatus();
        $this->assertCount(2, $rows);
        $this->assertEquals([1, 0], array_column($rows, 'opened'));
        $this->assertEquals([50, 1000], array_column($rows, 'profit'));

        // cada estado se encuentra en el filtro del listado
        $codes = array_column(ListProyecto::statusFilterValues(), 'idestado');
        foreach ($rows as $row) {
            $this->assertContainsEquals($row['code'], $codes);
        }
    }

    public function testUsersAreGrouped(): void
    {
        for ($i = 0; $i < ProjectReport::MAX_GROUPS + 2; $i++) {
            $user = $this->newUser();
            $this->newProject(['nick' => $user->nick, 'beneficio' => 1]);
            if ($i === 5) {
                $this->newProject(['nick' => $user->nick, 'beneficio' => 1]);
                $first = $user->nick;
            }
        }

        $rows = $this->report()->byUser();
        $this->assertCount(ProjectReport::MAX_GROUPS + 1, $rows);
        $this->assertEquals($first, $rows[0]['code']);
        $this->assertEquals(2, $rows[0]['total']);

        $others = end($rows);
        $this->assertTrue($others['others']);
        $this->assertEquals(2, $others['total']);
        $this->assertEquals(2, $others['profit']);

        // todos los proyectos están sin cliente
        $rows = $this->report()->byCustomer();
        $this->assertCount(1, $rows);
        $this->assertNull($rows[0]['code']);
    }

    public function testVisibility(): void
    {
        $owner = $this->newUser();
        $other = $this->newUser();
        $this->newProject(['nick' => $owner->nick, 'privado' => true, 'beneficio' => -1]);
        $this->newProject(['nick' => $owner->nick]);

        // el proyecto privado solo cuenta para su creador y para el administrador
        foreach ([[$this->admin(), 2], [$owner, 2], [$other, 1]] as [$user, $total]) {
            $report = $this->report('1990-01-01', '1990-12-31', $user);
            $this->assertEquals($total, $report->totals()['total']);
            $this->assertCount($total - 1, $report->attention());
            $this->assertEquals($total, array_sum($report->byMonth()));
            $this->assertEquals($total, array_sum(array_column($report->byStatus(), 'total')));
            $this->assertEquals($total, array_sum(array_column($report->byUser(), 'total')));
            $this->assertEquals($total, array_sum(array_column($report->byCustomer(), 'total')));
        }
    }

    private function admin(): User
    {
        $user = new User();
        $user->nick = 'admin';
        $user->admin = true;
        return $user;
    }

    private function closedStatus(): int
    {
        foreach ((new Proyecto())->getAvailableStatus() as $status) {
            if (false === $status->editable) {
                return $status->idestado;
            }
        }

        $this->fail('no-closed-status-found');
    }

    private function newProject(array $values): Proyecto
    {
        $project = new Proyecto();
        $project->nombre = 'Informe';
        $project->fecha = '1990-01-15';
        foreach ($values as $key => $value) {
            $project->{$key} = $value;
        }
        $this->assertTrue($project->save());
        $this->models[] = $project;
        return $project;
    }

    private function newUser(): User
    {
        $user = new User();
        $user->nick = 'test_inf_' . count($this->models) . '_' . mt_rand(1000, 9999);
        $user->setPassword('test9876');
        $this->assertTrue($user->save());
        $this->models[] = $user;
        return $user;
    }

    private function report(string $from = '1990-01-01', string $to = '1990-12-31', ?User $user = null): ProjectReport
    {
        return new ProjectReport($user ?? $this->admin(), $from, $to);
    }

    protected function tearDown(): void
    {
        foreach (array_reverse($this->models) as $model) {
            $this->assertTrue($model->delete());
        }
        $this->models = [];

        $this->logErrors();
    }
}
