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

namespace FacturaScripts\Plugins\Proyectos\Lib;

use FacturaScripts\Core\Tools;

/**
 * Datos del informe de proyectos. Solo tiene en cuenta los proyectos que puede ver el usuario
 * y, si se indican, los creados entre dos fechas y los de una empresa.
 *
 * @author Carlos Garcia Gomez <carlos@facturascripts.com>
 */
class ProjectReport extends BaseReport
{
    /** Totales de los desgloses. */
    const COLUMNS = ['total' => 'int', 'opened' => 'int', 'sales' => 'float', 'profit' => 'float'];

    /**
     * Proyectos abiertos fuera de plazo o con pérdidas: primero los más retrasados y luego los de más pérdidas.
     * Añade a cada fila 'days', los días de retraso (0 si está en plazo).
     */
    public function attention(): array
    {
        $sql = 'SELECT p.idproyecto, p.nombre, p.codcliente, c.nombre AS cliente, p.nick, p.fechafin,'
            . ' p.totalventas, p.totalcompras, p.beneficio'
            . ' FROM proyectos p'
            . ' LEFT JOIN clientes c ON c.codcliente = p.codcliente'
            . $this->where()
            . ' AND ' . $this->sqlOpen() . ' AND (' . $this->sqlOverdue() . ' OR p.beneficio < 0)'
            . ' ORDER BY CASE WHEN ' . $this->sqlOverdue() . ' THEN 0 ELSE 1 END ASC,'
            . ' CASE WHEN ' . $this->sqlOverdue() . ' THEN p.fechafin END ASC, p.beneficio ASC, p.idproyecto ASC';

        $rows = [];
        foreach ($this->db->selectLimit($sql, static::MAX_ATTENTION) as $row) {
            $row['days'] = $this->daysLate($row['fechafin']);
            $row['beneficio'] = (float)$row['beneficio'];
            $row['nombre'] = Tools::fixHtml($row['nombre']);
            $row['cliente'] = Tools::fixHtml($row['cliente']);
            $rows[] = $row;
        }

        return $rows;
    }

    /** Proyectos y beneficio por cliente, de más a menos proyectos. */
    public function byCustomer(): array
    {
        $sql = 'SELECT p.codcliente AS code, c.nombre AS name,' . $this->sqlSums()
            . ' FROM proyectos p'
            . ' LEFT JOIN clientes c ON c.codcliente = p.codcliente'
            . $this->where()
            . ' GROUP BY p.codcliente, c.nombre'
            . ' ORDER BY total DESC, c.nombre ASC';
        return $this->groupRows($this->db->select($sql), self::COLUMNS);
    }

    /**
     * Proyectos creados cada mes, incluidos los meses vacíos: los 12 últimos hasta hoy o hasta la fecha final.
     *
     * @return array Total de proyectos por mes, con la clave Y-m.
     */
    public function byMonth(): array
    {
        return $this->countByMonth(' FROM proyectos p', 'p.fecha');
    }

    /** Proyectos, ventas y beneficio de cada estado, con los estados abiertos primero. */
    public function byStatus(): array
    {
        $sql = 'SELECT e.idestado AS code, e.nombre AS name, e.color, e.editable,' . $this->sqlSums()
            . ' FROM proyectos p'
            . ' INNER JOIN proyectos_estados e ON e.idestado = p.idestado'
            . $this->where()
            . ' GROUP BY e.idestado, e.nombre, e.color, e.editable'
            . ' ORDER BY e.editable DESC, total DESC, e.nombre ASC';
        return $this->groupRows($this->db->select($sql), self::COLUMNS, 0);
    }

    /** Proyectos y beneficio por administrador del proyecto, de más a menos proyectos. */
    public function byUser(): array
    {
        $sql = 'SELECT p.nick AS code, p.nick AS name,' . $this->sqlSums()
            . ' FROM proyectos p'
            . $this->where()
            . ' GROUP BY p.nick'
            . ' ORDER BY total DESC, p.nick ASC';
        return $this->groupRows($this->db->select($sql), self::COLUMNS);
    }

    /**
     * Totales del informe. Salvo 'total', solo cuentan los proyectos abiertos, porque los cerrados
     * incluyen los rechazados, cuyos presupuestos suman ventas que nunca se harán.
     */
    public function totals(): array
    {
        $open = $this->sqlOpen();
        $overdue = $this->sqlOverdue();
        $sql = 'SELECT COUNT(*) AS total,'
            . ' SUM(CASE WHEN ' . $open . ' THEN 1 ELSE 0 END) AS opened,'
            . ' SUM(CASE WHEN ' . $open . ' AND ' . $overdue . ' THEN 1 ELSE 0 END) AS overdue,'
            . ' SUM(CASE WHEN ' . $open . ' AND (' . $overdue . ' OR p.beneficio < 0) THEN 1 ELSE 0 END) AS attention,'
            . ' SUM(CASE WHEN ' . $open . ' THEN p.totalpendientefacturar ELSE 0 END) AS pending,'
            . ' SUM(CASE WHEN ' . $open . ' THEN p.totalventas ELSE 0 END) AS sales,'
            . ' SUM(CASE WHEN ' . $open . ' THEN p.beneficio ELSE 0 END) AS profit'
            . ' FROM proyectos p'
            . $this->where();
        $row = $this->db->select($sql)[0] ?? [];

        $totals = [];
        foreach (['total', 'opened', 'overdue', 'attention'] as $key) {
            $totals[$key] = (int)($row[$key] ?? 0);
        }
        foreach (['pending', 'sales', 'profit'] as $key) {
            $totals[$key] = (float)($row[$key] ?? 0);
        }
        $totals['margin'] = empty($totals['sales']) ? null : $totals['profit'] * 100 / $totals['sales'];

        return $totals;
    }

    protected function dateColumn(): string
    {
        return 'p.fecha';
    }

    protected function sqlOpen(): string
    {
        return 'p.editable = ' . $this->db->var2str(true);
    }

    protected function sqlOverdue(): string
    {
        return 'p.fechafin < ' . $this->db->var2str(date('Y-m-d'));
    }

    protected function sqlSums(): string
    {
        return ' COUNT(*) AS total,'
            . ' SUM(CASE WHEN ' . $this->sqlOpen() . ' THEN 1 ELSE 0 END) AS opened,'
            . ' COALESCE(SUM(p.totalventas), 0) AS sales,'
            . ' COALESCE(SUM(p.beneficio), 0) AS profit';
    }
}
