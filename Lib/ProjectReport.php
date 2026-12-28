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

use FacturaScripts\Core\Base\DataBase;
use FacturaScripts\Core\Model\User;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\Proyecto;

/**
 * Datos del informe de proyectos. Solo tiene en cuenta los proyectos que puede ver el usuario
 * y, si se indican, los creados entre dos fechas y los de una empresa.
 *
 * @author Carlos Garcia Gomez <carlos@facturascripts.com>
 */
class ProjectReport
{
    /** Máximo de proyectos en la lista de los que requieren atención. */
    const MAX_ATTENTION = 20;

    /** Máximo de clientes o usuarios; el resto se suma en una única fila. */
    const MAX_GROUPS = 10;

    /** @var DataBase */
    protected $db;

    /** @var string Fecha de creación inicial (Y-m-d) o vacío. */
    protected $from;

    /** @var int Empresa o 0 para todas. */
    protected $idempresa;

    /** @var string Fecha de creación final (Y-m-d) o vacío. */
    protected $to;

    /** @var User */
    protected $user;

    /**
     * @param User $user Usuario que consulta el informe.
     * @param string $from Fecha de creación inicial. Se ignora si no es válida.
     * @param string $to Fecha de creación final. Se ignora si no es válida.
     * @param int $idempresa Empresa o 0 para todas.
     */
    public function __construct(User $user, string $from = '', string $to = '', int $idempresa = 0)
    {
        $this->db = new DataBase();
        $this->user = $user;
        $this->from = $this->cleanDate($from);
        $this->to = $this->cleanDate($to);
        $this->idempresa = $idempresa;

        // si las fechas están al revés, las intercambiamos
        if ($this->from !== '' && $this->to !== '' && $this->from > $this->to) {
            [$this->from, $this->to] = [$this->to, $this->from];
        }
    }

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

        $today = new \DateTime('today');
        $rows = [];
        foreach ($this->db->selectLimit($sql, static::MAX_ATTENTION) as $row) {
            $end = empty($row['fechafin']) ? $today : new \DateTime($row['fechafin']);
            $row['days'] = $end < $today ? (int)$end->diff($today)->days : 0;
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
        return $this->groupOthers($this->db->select($sql));
    }

    /**
     * Proyectos creados cada mes, incluidos los meses vacíos: los 12 últimos hasta hoy o hasta la fecha final.
     *
     * @return array Total de proyectos por mes, con la clave Y-m.
     */
    public function byMonth(): array
    {
        // restamos los meses desde el día 1: desde el 29, 30 o 31 se saltaría los meses más cortos
        $last = new \DateTime($this->to === '' ? 'today' : $this->to);
        $month = (clone $last)->modify('first day of this month')->modify('-11 months');
        if ($this->from !== '' && $this->from > $month->format('Y-m-d')) {
            $month = (new \DateTime($this->from))->modify('first day of this month');
        }

        $months = [];
        $since = $month->format('Y-m-d');
        while ($month <= $last) {
            $months[$month->format('Y-m')] = 0;
            $month->modify('+1 month');
        }

        // EXTRACT funciona igual en MySQL y en PostgreSQL
        $sql = 'SELECT EXTRACT(YEAR FROM p.fecha) AS anyo, EXTRACT(MONTH FROM p.fecha) AS mes, COUNT(*) AS total'
            . ' FROM proyectos p'
            . $this->where()
            . ' AND p.fecha >= ' . $this->db->var2str($since)
            . ' GROUP BY EXTRACT(YEAR FROM p.fecha), EXTRACT(MONTH FROM p.fecha)';
        foreach ($this->db->select($sql) as $row) {
            $key = sprintf('%04d-%02d', $row['anyo'], $row['mes']);
            if (isset($months[$key])) {
                $months[$key] = (int)$row['total'];
            }
        }

        return $months;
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
        return $this->cleanRows($this->db->select($sql));
    }

    /** Proyectos y beneficio por administrador del proyecto, de más a menos proyectos. */
    public function byUser(): array
    {
        $sql = 'SELECT p.nick AS code, p.nick AS name,' . $this->sqlSums()
            . ' FROM proyectos p'
            . $this->where()
            . ' GROUP BY p.nick'
            . ' ORDER BY total DESC, p.nick ASC';
        return $this->groupOthers($this->db->select($sql));
    }

    /** Filtros aplicados, ya validados. */
    public function filters(): array
    {
        return ['from' => $this->from, 'to' => $this->to, 'idempresa' => $this->idempresa];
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

    /** Devuelve la fecha en formato Y-m-d, o vacío si no es una fecha válida en ese formato. */
    protected function cleanDate(string $date): string
    {
        $object = \DateTime::createFromFormat('!Y-m-d', $date);
        return $object && $object->format('Y-m-d') === $date ? $date : '';
    }

    /** Convierte a número los totales de cada fila y decodifica el nombre, que se guarda con noHtml(). */
    protected function cleanRows(array $rows): array
    {
        foreach ($rows as $key => $row) {
            $rows[$key]['name'] = Tools::fixHtml($row['name']);
            $rows[$key]['total'] = (int)$row['total'];
            $rows[$key]['opened'] = (int)$row['opened'];
            $rows[$key]['sales'] = (float)$row['sales'];
            $rows[$key]['profit'] = (float)$row['profit'];
            $rows[$key]['others'] = false;
        }

        return $rows;
    }

    /** Deja las primeras filas y suma las demás en una última fila marcada con 'others'. */
    protected function groupOthers(array $rows): array
    {
        $rows = $this->cleanRows($rows);
        if (count($rows) <= static::MAX_GROUPS + 1) {
            return $rows;
        }

        $others = ['code' => null, 'name' => null, 'others' => true];
        $rest = array_slice($rows, static::MAX_GROUPS);
        foreach (['total', 'opened', 'sales', 'profit'] as $key) {
            $others[$key] = array_sum(array_column($rest, $key));
        }

        return array_merge(array_slice($rows, 0, static::MAX_GROUPS), [$others]);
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

    /** Condiciones comunes a todas las consultas: proyectos visibles para el usuario y filtros. */
    protected function where(): string
    {
        $sql = ' WHERE p.idproyecto IN (' . Proyecto::visibleProjectsSql($this->user, $this->db) . ')';
        if ($this->from !== '') {
            $sql .= ' AND p.fecha >= ' . $this->db->var2str($this->from);
        }
        if ($this->to !== '') {
            $sql .= ' AND p.fecha <= ' . $this->db->var2str($this->to);
        }
        if ($this->idempresa > 0) {
            $sql .= ' AND p.idempresa = ' . $this->db->var2str($this->idempresa);
        }

        return $sql;
    }
}
