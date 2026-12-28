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

namespace FacturaScripts\Plugins\Proyectos\Controller\Informes;

use FacturaScripts\Core\DataSrc\Empresas;
use FacturaScripts\Core\Template\Controller;
use FacturaScripts\Dinamic\Lib\TaskReport;

/**
 * Informe de tareas de los proyectos que puede ver el usuario: las abiertas, las retrasadas y el
 * desglose por usuario, proyecto, fase y mes. Los datos los calcula TaskReport.
 *
 * Controlador condicional: al estar en Controller/Informes, el core solo lo despliega
 * en Dinamic/Controller cuando el plugin Informes está activado.
 */
class ReportTareaProyecto extends Controller
{
    /** @var array Empresas entre las que filtrar; vacío si solo hay una. */
    public $companies = [];

    /** @var array Filtros aplicados: from, to e idempresa. */
    public $filters = [];

    /** @var TaskReport */
    public $report;

    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['menu'] = 'reports';
        $data['submenu'] = 'projects';
        $data['title'] = 'tasks';
        $data['icon'] = 'fa-solid fa-project-diagram';
        return $data;
    }

    public function run(): void
    {
        parent::run();

        if (count(Empresas::all()) > 1) {
            $this->companies = Empresas::all();
        }

        $this->report = new TaskReport(
            $this->user,
            (string)$this->request()->query('from', ''),
            (string)$this->request()->query('to', ''),
            (int)$this->request()->query('idempresa', '0')
        );
        $this->filters = $this->report->filters();

        $this->view('ReportTareaProyecto.html.twig');
    }
}
