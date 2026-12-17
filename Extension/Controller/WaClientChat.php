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
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\Proyecto;

/**
 * Extensión de la pantalla de una conversación del plugin WhatsAppClient (WaClientChat). Añade al final del lateral
 * el bloque «Proyectos» con los proyectos de cada cliente vinculado a la conversación (fsc.related.customers): solo
 * los que el usuario puede ver (Proyecto::visibleProjectsSql()), primero los abiertos y luego los más recientes, y
 * como mucho MAX_PROJECTS por cliente. Si un cliente tiene más, el bloque enlaza a la pestaña de proyectos de su ficha.
 * Si no hay ningún proyecto que mostrar, el bloque no se añade, y los clientes sin proyectos no salen en él.
 * Solo se carga si WhatsAppClient está activo (Init::init()).
 *
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
class WaClientChat
{
    /** Proyectos que se muestran, como mucho, de cada cliente. */
    const MAX_PROJECTS = 10;

    /**
     * Añade el bloque «Proyectos» detrás de los del plugin (archivos tiene el orden 30), si el usuario tiene acceso
     * a los proyectos y los clientes vinculados a la conversación tienen algún proyecto que pueda ver. Si no hay
     * ninguno, el bloque no se muestra.
     *
     * @return Closure
     */
    public function createInfoBlocks(): Closure
    {
        return function () {
            if (empty($this->related['customers']) || false === $this->user->can('EditProyecto')) {
                return;
            }

            // sin proyectos que mostrar, el bloque queda oculto
            $where = [
                Where::in('codcliente', array_keys($this->related['customers'])),
                Where::in('idproyecto', Proyecto::visibleProjectsSql($this->user, $this->db())),
            ];
            if (Proyecto::count($where) === 0) {
                return;
            }

            $this->addInfoBlock('projects', 'Block/WaClientChatProjects.html.twig', 100);
        };
    }

    /**
     * Devuelve, por cada cliente vinculado a la conversación con algún proyecto visible para el usuario, esos
     * proyectos (los clientes sin proyectos no se incluyen). Cada elemento tiene:
     * - customer: el cliente.
     * - projects: sus proyectos (Proyecto[]), como mucho MAX_PROJECTS.
     * - count: el total de proyectos suyos que puede ver el usuario.
     * - url: la pestaña de proyectos de la ficha del cliente, con el listado completo.
     * Lo usa la plantilla Block/WaClientChatProjects.html.twig como fsc.customerProjects().
     *
     * @return Closure
     */
    public function customerProjects(): Closure
    {
        return function (): array {
            $limit = \FacturaScripts\Plugins\Proyectos\Extension\Controller\WaClientChat::MAX_PROJECTS;
            $visible = Proyecto::visibleProjectsSql($this->user, $this->db());
            $orderBy = ['editable' => 'DESC', 'fecha' => 'DESC', 'idproyecto' => 'DESC'];

            $list = [];
            foreach ($this->related['customers'] as $customer) {
                $where = [
                    Where::eq('codcliente', $customer->codcliente),
                    Where::in('idproyecto', $visible),
                ];
                $count = Proyecto::count($where);
                if ($count === 0) {
                    continue;
                }

                $list[] = [
                    'customer' => $customer,
                    'projects' => Proyecto::all($where, $orderBy, 0, $limit),
                    'count' => $count,
                    'url' => $customer->url() . '&activetab=ListProyecto',
                ];
            }

            return $list;
        };
    }
}
