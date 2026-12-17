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


namespace FacturaScripts\Plugins\Proyectos\Extension\Controller;

use Closure;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\Proyecto;

/**
 * Añade al escritorio el acceso para crear un proyecto y los últimos proyectos creados por el usuario.
 */
class Dashboard
{
    public function loadCreateLinks(): Closure
    {
        return function () {
            if ($this->user->can('EditProyecto', 'update')) {
                $this->createLinks['EditProyecto'] = 'project';
            }
        };
    }

    public function loadOpenLinks(): Closure
    {
        return function () {
            if (false === $this->user->can('EditProyecto')) {
                return;
            }

            // mismo criterio que los documentos del core: los 3 últimos del usuario en los últimos 7 días
            $where = [Where::gte('fecha', Tools::date('-7 days')), Where::eq('nick', $this->user->nick)];
            foreach (Proyecto::all($where, ['idproyecto' => 'DESC'], 0, 3) as $project) {
                $this->openLinks[] = [
                    'type' => 'project',
                    'url' => $project->url(),
                    'name' => $project->nombre,
                    'date' => $project->fecha,
                ];
            }

            usort($this->openLinks, fn($a, $b) => strtotime($b['date']) <=> strtotime($a['date']));
            $this->openLinks = array_slice($this->openLinks, 0, 6);
        };
    }
}
