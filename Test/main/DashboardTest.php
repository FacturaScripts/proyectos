<?php
/**
 * This file is part of Proyectos plugin for FacturaScripts
 */

namespace FacturaScripts\Test\Plugins;

use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Controller\Dashboard;
use FacturaScripts\Dinamic\Model\Proyecto;
use FacturaScripts\Dinamic\Model\User;
use FacturaScripts\Test\Traits\LogErrorsTrait;
use PHPUnit\Framework\TestCase;

final class DashboardTest extends TestCase
{
    use LogErrorsTrait;

    protected array $models = [];

    public function testEscritorioMuestraLosProyectosRecientes(): void
    {
        $user = $this->newUser('testdash1', true);
        $reciente = $this->newProject($user, 'Proyecto reciente', Tools::date());
        $antiguo = $this->newProject($user, 'Proyecto antiguo', Tools::date('-20 days'));

        $controller = $this->newDashboard($user);
        $this->assertEquals('project', $controller->createLinks['EditProyecto'] ?? null);

        $names = array_column($controller->openLinks, 'name', 'url');
        $this->assertEquals($reciente->nombre, $names[$reciente->url()] ?? null);
        $this->assertArrayNotHasKey($antiguo->url(), $names);
        $this->assertArrayHasKey('F1', array_flip($names));
    }

    public function testSinPermisoNoMuestraProyectos(): void
    {
        $user = $this->newUser('testdash2', false);
        $this->newProject($user, 'Proyecto sin permiso', Tools::date());

        $controller = $this->newDashboard($user);
        $this->assertArrayNotHasKey('EditProyecto', $controller->createLinks);
        $this->assertCount(1, $controller->openLinks);
    }

    protected function newDashboard(User $user): Dashboard
    {
        $controller = new Dashboard('Dashboard', '/Dashboard');
        $controller->user = $user;
        $controller->openLinks = [['type' => 'invoice', 'url' => 'x', 'name' => 'F1', 'date' => Tools::date('-2 days')]];
        $controller->pipe('loadCreateLinks');
        $controller->pipe('loadOpenLinks');
        return $controller;
    }

    protected function newProject(User $user, string $name, string $date): Proyecto
    {
        $project = new Proyecto();
        $project->nombre = $name;
        $project->nick = $user->nick;
        $project->fecha = $date;
        $this->assertTrue($project->save());
        $this->models[] = $project;
        return $project;
    }

    protected function newUser(string $nick, bool $admin): User
    {
        $user = new User();
        if ($user->load($nick)) {
            $user->delete();
        }
        $user->nick = $nick;
        $user->email = $nick . '@ejemplo.com';
        $user->admin = $admin;
        $user->setPassword('test1234');
        $this->assertTrue($user->save());
        $this->models[] = $user;
        return $user;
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
