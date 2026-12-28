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
use FacturaScripts\Dinamic\Controller\ListProyecto;
use FacturaScripts\Dinamic\Lib\ProjectReport;

/**
 * Informe de proyectos: situación de los proyectos abiertos, cuáles requieren atención y
 * desglose por estado, cliente, usuario y mes. Los datos los calcula ProjectReport.
 *
 * Controlador condicional: al estar en Controller/Informes, el core solo lo despliega
 * en Dinamic/Controller cuando el plugin Informes está activado.
 *
 * @author Esteban Sánchez Martínez <esteban@factura.city>
 */
class ReportProyecto extends Controller
{
    /** @var array Empresas entre las que filtrar; vacío si solo hay una. */
    public $companies = [];

    /** @var array Filtros aplicados: from, to e idempresa. */
    public $filters = [];

    /** @var ProjectReport */
    public $report;

    /** @var array Posición de cada estado en el filtro de ListProyecto, por idestado. */
    public $statusFilter = [];

    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['menu'] = 'reports';
        $data['submenu'] = 'projects';
        $data['title'] = 'projects';
        $data['icon'] = 'fa-brands fa-stack-overflow';
        return $data;
    }

    public function run(): void
    {
        parent::run();

        if (count(Empresas::all()) > 1) {
            $this->companies = Empresas::all();
        }

        $this->report = new ProjectReport(
            $this->user,
            (string)$this->request()->query('from', ''),
            (string)$this->request()->query('to', ''),
            (int)$this->request()->query('idempresa', '0')
        );
        $this->filters = $this->report->filters();

        foreach (ListProyecto::statusFilterValues() as $position => $option) {
            if (isset($option['idestado'])) {
                $this->statusFilter[$option['idestado']] = $position;
            }
        }

        $this->view('ReportProyecto.html.twig');
    }
}
