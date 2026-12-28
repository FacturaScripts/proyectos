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

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Model\User;
use FacturaScripts\Plugins\Proyectos\Lib\TaskReport;
use FacturaScripts\Plugins\Proyectos\Model\FaseTarea;
use FacturaScripts\Plugins\Proyectos\Model\Proyecto;
use FacturaScripts\Plugins\Proyectos\Model\TareaProyecto;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use PHPUnit\Framework\TestCase;

/**
 * Las tareas de estos tests se crean en 1990 y el informe se filtra por ese año,
 * para no contar las tareas de otros tests.
 */
final class TaskReportTest extends TestCase
{
    use DefaultSettingsTrait;
    use LogErrorsTrait;

    /** @var array */
    private $models = [];

    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();
    }

    public function testClosedProjectsAreNotPending(): void
    {
        $open = $this->newProject("L'Horta & Co");
        $late = $this->newTask($open, ['fechafin' => $this->days(-3)]);
        $veryLate = $this->newTask($open, ['fechafin' => $this->days(-30)]);
        $this->newTask($open, ['fechafin' => $this->days(0)]);

        // al cerrar el proyecto, su tarea sin completar deja de ser trabajo pendiente
        $closed = $this->newProject('Cerrado');
        $this->newTask($closed, ['fechafin' => $this->days(-60)]);
        $this->assertEquals(4, $this->report()->totals()['opened']);
        $this->closeProject($closed);

        $totals = $this->report()->totals();
        $this->assertEquals(4, $totals['total']);
        $this->assertEquals(3, $totals['opened']);
        $this->assertEquals(2, $totals['overdue']);
        $this->assertEquals(3, $totals['unassigned']);

        // primero la más retrasada, con los nombres sin codificar, porque la vista ya los escapa
        $rows = $this->report()->overdue();
        $this->assertEquals([$veryLate->idtarea, $late->idtarea], array_column($rows, 'idtarea'));
        $this->assertEquals([30, 3], array_column($rows, 'days'));
        $this->assertEquals("L'Horta & Co", $rows[0]['proyecto']);

        $rows = $this->report()->byProject();
        $this->assertCount(1, $rows);
        $this->assertEquals($open->idproyecto, $rows[0]['code']);
        $this->assertEquals(3, $rows[0]['opened']);
        $this->assertEquals(2, $rows[0]['overdue']);

        // el desglose por fase sí incluye los proyectos cerrados, y las fases sin tareas
        $rows = $this->report()->byPhase();
        $this->assertCount((new FaseTarea())->count(), $rows);
        $this->assertEquals(4, array_sum(array_column($rows, 'total')));
    }

    public function testCompleted(): void
    {
        $project = $this->newProject('Completadas');
        $this->newTask($project, []);
        $recent = $this->newTask($project, ['idfase' => $this->phase(TareaProyecto::TYPE_COMPLETED)]);
        $undated = $this->newTask($project, ['idfase' => $this->phase(TareaProyecto::TYPE_COMPLETED)]);
        $this->newTask($project, ['idfase' => $this->phase(TareaProyecto::TYPE_CANCELED)]);

        // las tareas completadas antes de existir el campo no tienen fecha
        $this->assertTrue((new DataBase())->exec('UPDATE tareas SET fechacompletado = NULL WHERE idtarea = ' . $undated->idtarea));

        $totals = $this->report()->totals();
        $this->assertEquals(1, $totals['opened']);
        $this->assertEquals(1, $totals['completed']);
        $this->assertEquals(1, $totals['undated']);
        $days = (time() - strtotime('1990-01-15')) / 86400;
        $this->assertEqualsWithDelta($days, $totals['resolution'], 1.1);

        // sin tareas completadas en los últimos días no hay media
        $this->assertTrue((new DataBase())->exec("UPDATE tareas SET fechacompletado = '1990-03-01 10:00:00' WHERE idtarea = " . $recent->idtarea));
        $totals = $this->report()->totals();
        $this->assertEquals(0, $totals['completed']);
        $this->assertNull($totals['resolution']);

        $months = $this->report()->byMonth();
        $this->assertCount(12, $months);
        $this->assertEquals(['created' => 4, 'completed' => 0], $months['1990-01']);
        $this->assertEquals(['created' => 0, 'completed' => 0], $months['1990-02']);
        $this->assertEquals(['created' => 0, 'completed' => 1], $months['1990-03']);
    }

    public function testUsersAreGrouped(): void
    {
        $project = $this->newProject('Usuarios');
        for ($i = 0; $i < TaskReport::MAX_GROUPS + 2; $i++) {
            $user = $this->newUser();
            $this->newTask($project, ['nick' => $user->nick]);
        }
        $this->newTask($project, ['nick' => $user->nick, 'fechafin' => $this->days(-1)]);

        $rows = $this->report()->byUser();
        $this->assertCount(TaskReport::MAX_GROUPS + 1, $rows);
        $this->assertEquals($user->nick, $rows[0]['code']);
        $this->assertEquals(2, $rows[0]['opened']);
        $this->assertEquals(1, $rows[0]['overdue']);

        $others = end($rows);
        $this->assertTrue($others['others']);
        $this->assertEquals(2, $others['opened']);
    }

    public function testVisibility(): void
    {
        $owner = $this->newUser();
        $other = $this->newUser();
        $private = $this->newProject('Privado', ['nick' => $owner->nick, 'privado' => true]);
        $this->newTask($private, ['nick' => $owner->nick, 'fechafin' => $this->days(-3)]);
        $this->newTask($this->newProject('Público'), ['fechafin' => $this->days(-3)]);

        $admin = new User();
        $admin->nick = 'admin';
        $admin->admin = true;

        // la tarea del proyecto privado solo cuenta para el creador del proyecto y para el administrador
        foreach ([[$admin, 2], [$owner, 2], [$other, 1]] as [$user, $total]) {
            $report = $this->report($user);
            $this->assertEquals($total, $report->totals()['total']);
            $this->assertEquals($total, $report->totals()['opened']);
            $this->assertCount($total, $report->overdue());
            $this->assertCount($total, $report->byProject());
            $this->assertCount($total, $report->byUser());
            $this->assertEquals($total, array_sum(array_column($report->byPhase(), 'total')));
            $this->assertEquals($total, array_sum(array_column($report->byMonth(), 'created')));
        }

        // y los filtros se aplican
        $report = new TaskReport($admin, '1990-01-16', '1990-12-31');
        $this->assertEquals(0, $report->totals()['total']);
        $report = new TaskReport($admin, '1990-01-01', '1990-12-31', 99999);
        $this->assertEquals(0, $report->totals()['total']);
    }

    private function closeProject(Proyecto $project): void
    {
        foreach ($project->getAvailableStatus() as $status) {
            if (false === $status->editable) {
                $project->idestado = $status->idestado;
                $this->assertTrue($project->save());
                return;
            }
        }

        $this->fail('no-closed-status-found');
    }

    private function days(int $days): string
    {
        return date('Y-m-d', strtotime($days . ' days'));
    }

    private function newProject(string $name, array $values = []): Proyecto
    {
        $project = new Proyecto();
        $project->nombre = $name;
        return $this->saveModel($project, $values);
    }

    private function newTask(Proyecto $project, array $values): TareaProyecto
    {
        $task = new TareaProyecto();
        $task->cantidad = 1;
        $task->fecha = '1990-01-15';
        $task->idproyecto = $project->idproyecto;
        $task->nombre = 'Tarea';
        return $this->saveModel($task, $values);
    }

    private function newUser(): User
    {
        $user = new User();
        $user->nick = 'test_tar_' . count($this->models) . '_' . mt_rand(1000, 9999);
        $user->setPassword('test9876');
        return $this->saveModel($user, []);
    }

    private function phase(int $type): int
    {
        $phase = new FaseTarea();
        $this->assertTrue($phase->loadWhereEq('tipo', $type));
        return $phase->idfase;
    }

    private function report(?User $user = null): TaskReport
    {
        if (null === $user) {
            $user = new User();
            $user->nick = 'admin';
            $user->admin = true;
        }

        return new TaskReport($user, '1990-01-01', '1990-12-31');
    }

    private function saveModel($model, array $values)
    {
        foreach ($values as $key => $value) {
            $model->{$key} = $value;
        }
        $this->assertTrue($model->save());
        $this->models[] = $model;
        return $model;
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
