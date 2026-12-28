<?php
/**
 * This file is part of Proyectos plugin for FacturaScripts
 * Copyright (C) 2020-2026 Carlos Garcia Gomez <carlos@facturascripts.com>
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

namespace FacturaScripts\Plugins\Proyectos\Controller;

use FacturaScripts\Core\Lib\ExtendedController\ListController;
use FacturaScripts\Core\Lib\ExtendedController\ListView;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\Proyecto;

/**
 * Description of ListTarea
 *
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 * @author Carlos Garcia Gomez      <carlos@facturascripts.com>
 */
class ListTareaProyecto extends ListController
{
    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['menu'] = 'projects';
        $data['title'] = 'tasks';
        $data['icon'] = 'fa-solid fa-project-diagram';
        return $data;
    }

    /**
     * Filtros que usan los enlaces del informe de tareas: situación de la tarea y, si hay más de una, empresa.
     * La posición de cada situación es el valor que se envía en el filtro, y también se guarda en los filtros
     * de los usuarios, así que no se debe cambiar.
     */
    protected function addReportFilters(string $viewName): void
    {
        // abiertas con la misma regla que TaskReport: fase sin terminar, en un proyecto abierto
        $open = [
            Where::in('tareas.idfase', 'SELECT idfase FROM tareas_fases WHERE tipo IS NULL OR tipo NOT IN (0, 1)'),
            Where::eq('proyectos.editable', true)
        ];
        $this->listView($viewName)->addFilterSelectWhere('situation', [
            ['label' => Tools::trans('all-tasks'), 'where' => []],
            ['label' => Tools::trans('open-tasks'), 'where' => $open],
            ['label' => Tools::trans('overdue-tasks'), 'where' => array_merge($open, [Where::lt('tareas.fechafin', date('Y-m-d'))])],
            ['label' => Tools::trans('unassigned-tasks'), 'where' => array_merge($open, [Where::isNull('tareas.nick')])]
        ]);

        // la primera opción es la vacía
        $companies = $this->codeModel->all('empresas', 'idempresa', 'nombrecorto');
        if (count($companies) > 2) {
            $this->listView($viewName)->addFilterSelect('idempresa', 'company', 'proyectos.idempresa', $companies);
        }
    }

    protected function createViews()
    {
        $this->createViewsTasks();
        $this->createViewsMine();
        $this->createViewsPrivateTasks();
    }

    protected function createViewsMine(string $viewName = 'ListTareaProyecto-mine')
    {
        $this->addView($viewName, 'Join\\TareaProyecto', 'Mis tareas', 'fa-solid fa-list-check')
            ->addOrderBy(['fecha'], 'date', 2)
            ->addOrderBy(['fechainicio'], 'start-date')
            ->addOrderBy(['fechafin'], 'end-date')
            ->addOrderBy(['nombre'], 'title')
            ->addOrderBy(['descripcion'], 'description')
            ->addSearchFields(['tareas.nombre', 'tareas.descripcion']);

        $status = $this->codeModel->all('tareas_fases', 'idfase', 'nombre');

        // filtros
        $this->listView($viewName)
            ->addFilterPeriod('fecha', 'start-date', 'tareas.fecha')
            ->addFilterPeriod('fechafin', 'end-date', 'tareas.fechafin')
            ->addFilterAutocomplete('idproyecto', 'project', 'tareas.idproyecto', 'proyectos', 'idproyecto', 'nombre')
            ->addFilterSelect('idfase', 'phase', 'tareas.idfase', $status);
        $this->addReportFilters($viewName);
    }

    protected function createViewsPrivateTasks(string $viewName = 'ListTareaProyecto-private'): void
    {
        $this->addView($viewName, 'Join\TareaProyecto', 'private', 'fa-solid fa-unlock-alt')
            ->addOrderBy(['fecha'], 'date', 2)
            ->addOrderBy(['fechainicio'], 'start-date')
            ->addOrderBy(['fechafin'], 'end-date')
            ->addOrderBy(['nombre'], 'name')
            ->addOrderBy(['descripcion'], 'description')
            ->addSearchFields(['tareas.nombre', 'tareas.descripcion']);

        $status = $this->codeModel->all('tareas_fases', 'idfase', 'nombre');

        // filtros
        $this->listView($viewName)
            ->addFilterPeriod('fecha', 'start-date', 'tareas.fecha')
            ->addFilterPeriod('fechafin', 'end-date', 'tareas.fechafin')
            ->addFilterAutocomplete('idproyecto', 'project', 'tareas.idproyecto', 'proyectos', 'idproyecto', 'nombre')
            ->addFilterSelect('idfase', 'phase', 'tareas.idfase', $status);
        $this->addReportFilters($viewName);

        // filtro por usuario asignado
        $users = $this->codeModel->all('users', 'nick', 'nick');
        if (count($users) > 1) {
            $this->listView($viewName)->addFilterSelect('nick', 'user', 'tareas.nick', $users);
        }
    }

    protected function createViewsTasks(string $viewName = 'ListTareaProyecto')
    {
        $this->addView($viewName, 'Join\TareaProyecto', 'tasks', 'fa-solid fa-project-diagram')
            ->addOrderBy(['fecha'], 'date', 2)
            ->addOrderBy(['fechainicio'], 'start-date')
            ->addOrderBy(['fechafin'], 'end-date')
            ->addOrderBy(['nombre'], 'title')
            ->addOrderBy(['descripcion'], 'description')
            ->addSearchFields(['tareas.nombre', 'tareas.descripcion']);

        $status = $this->codeModel->all('tareas_fases', 'idfase', 'nombre');

        // filtros
        $this->listView($viewName)
            ->addFilterPeriod('fecha', 'start-date', 'tareas.fecha')
            ->addFilterPeriod('fechafin', 'end-date', 'tareas.fechafin')
            ->addFilterAutocomplete('idproyecto', 'project', 'tareas.idproyecto', 'proyectos', 'idproyecto', 'nombre')
            ->addFilterSelect('idfase', 'phase', 'tareas.idfase', $status);
        $this->addReportFilters($viewName);

        // filtro por usuario asignado
        $users = $this->codeModel->all('users', 'nick', 'nick');
        if (count($users) > 1) {
            $this->listView($viewName)->addFilterSelect('nick', 'user', 'tareas.nick', $users);
        }
    }

    /**
     * @param string $viewName
     * @param ListView $view
     */
    protected function loadData($viewName, $view)
    {
        switch ($viewName) {
            case 'ListTareaProyecto':
                if ($this->user->admin) {
                    $view->loadData();
                    break;
                }
                $view->loadData('', Proyecto::publicWhere($this->user, 'proyectos.'));
                break;

            case 'ListTareaProyecto-mine':
                // tareas del usuario en los proyectos que puede ver (mismas reglas que Proyecto::userCanSee())
                $where = [
                    Where::eq('tareas.nick', $this->user->nick),
                    Where::in('tareas.idproyecto', Proyecto::visibleProjectsSql($this->user, $this->dataBase))
                ];
                $view->loadData('', $where);
                break;

            case 'ListTareaProyecto-private':
                $sql = 'SELECT idproyecto FROM proyectos WHERE nick = ' . $this->dataBase->var2str($this->user->nick)
                    . ' UNION SELECT idproyecto FROM proyectos_users WHERE nick = ' . $this->dataBase->var2str($this->user->nick);
                $where = [
                    Where::eq('proyectos.privado', true),
                    Where::in('tareas.idproyecto', $sql)
                ];
                $view->loadData('', $where);
                break;

            default:
                $view->loadData();
        }
    }
}
