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
use FacturaScripts\Plugins\Proyectos\Controller\Informes\ReportTareaProyecto;
use FacturaScripts\Plugins\Proyectos\Model\Proyecto;
use FacturaScripts\Plugins\Proyectos\Model\TareaProyecto;
use FacturaScripts\Test\Traits\DefaultSettingsTrait;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use PHPUnit\Framework\TestCase;

final class ReportTareaProyectoTest extends TestCase
{
    use DefaultSettingsTrait;
    use LogErrorsTrait;

    public static function setUpBeforeClass(): void
    {
        self::setDefaultSettings();
    }

    public function testPrivateProjectsAreHidden(): void
    {
        $owner = $this->newUser('test_rt_own');
        $other = $this->newUser('test_rt_oth');

        // proyecto privado con una tarea abierta y retrasada
        $project = new Proyecto();
        $project->nombre = 'Privado';
        $project->nick = $owner->nick;
        $project->privado = true;
        $this->assertTrue($project->save());

        $task = new TareaProyecto();
        $task->cantidad = 1;
        $task->idproyecto = $project->idproyecto;
        $task->nick = $owner->nick;
        $task->nombre = 'Tarea privada';
        $task->fechafin = date('Y-m-d', strtotime('-3 days'));
        $this->assertTrue($task->save());

        // un administrador y el creador del proyecto ven la tarea
        $admin = new User();
        $admin->nick = 'admin';
        $admin->admin = true;
        foreach ([$admin, $owner] as $user) {
            $report = $this->report($user);
            $this->assertContainsEquals($task->idtarea, array_column($report->overdueTasks, 'idtarea'));
            $this->assertContainsEquals($project->idproyecto, array_column($report->projectsWithMostOpenTasks, 'idproyecto'));
            $this->assertContainsEquals($owner->nick, array_column($report->tasksByUser, 'nick'));
        }

        // otro usuario no ve nada de ella: ni en las listas ni en los totales
        $hidden = $this->report($other);
        $this->assertNotContainsEquals($task->idtarea, array_column($hidden->overdueTasks, 'idtarea'));
        $this->assertNotContainsEquals($project->idproyecto, array_column($hidden->projectsWithMostOpenTasks, 'idproyecto'));
        $this->assertNotContainsEquals($owner->nick, array_column($hidden->tasksByUser, 'nick'));

        $visible = $this->report($owner);
        foreach (['total', 'opened', 'last_month', 'last_year'] as $key) {
            $this->assertEquals($hidden->totals[$key] + 1, $visible->totals[$key], $key);
        }
        $this->assertEquals($this->sum($hidden->tasksByPhase) + 1, $this->sum($visible->tasksByPhase));
        $this->assertEquals($this->created($hidden->tasksByMonth) + 1, $this->created($visible->tasksByMonth));
        $this->assertEquals($this->created($hidden->tasksByYear) + 1, $this->created($visible->tasksByYear));

        // las fases sin tareas visibles se siguen mostrando
        $this->assertCount(count($visible->tasksByPhase), $hidden->tasksByPhase);

        // eliminamos
        $this->assertTrue($project->delete());
        $this->assertTrue($owner->delete());
        $this->assertTrue($other->delete());
    }

    private function created(array $rows): int
    {
        return array_sum(array_column($rows, 'created'));
    }

    private function newUser(string $prefix): User
    {
        $user = new User();
        $user->nick = $prefix . '_' . mt_rand(1000, 9999);
        $user->setPassword('test9876');
        $this->assertTrue($user->save());
        return $user;
    }

    /** Carga los datos del informe para el usuario, sin pasar por run(), que exige haber iniciado sesión. */
    private function report(User $user): ReportTareaProyecto
    {
        $report = new ReportTareaProyecto('ReportTareaProyecto');
        $report->user = $user;

        $methods = ['loadTotals', 'loadTasksByPhase', 'loadTasksByUser', 'loadProjectsWithMostOpenTasks',
            'loadOverdueTasks', 'loadTasksByPeriod'];
        foreach ($methods as $name) {
            $method = new \ReflectionMethod($report, $name);
            $method->setAccessible(true);
            $method->invoke($report);
        }

        return $report;
    }

    private function sum(array $rows): int
    {
        return array_sum(array_column($rows, 'total'));
    }

    protected function tearDown(): void
    {
        $this->logErrors();
    }
}
