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
 * Base de los informes de proyectos y de tareas: filtros, visibilidad y utilidades comunes.
 * Las consultas deben usar el alias p para la tabla proyectos.
 *
 * @author Carlos Garcia Gomez <carlos@facturascripts.com>
 */
abstract class BaseReport
{
    /** Máximo de filas en la lista de lo que requiere atención. */
    const MAX_ATTENTION = 20;

    /** Máximo de filas en los desgloses; el resto se suma en una única fila. */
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

    /** Columna con la fecha de creación a la que se aplican los filtros de fechas. */
    abstract protected function dateColumn(): string;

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

    /** Filtros aplicados, ya validados. */
    public function filters(): array
    {
        return ['from' => $this->from, 'to' => $this->to, 'idempresa' => $this->idempresa];
    }

    /** Devuelve la fecha en formato Y-m-d, o vacío si no es una fecha válida en ese formato. */
    protected function cleanDate(string $date): string
    {
        $object = \DateTime::createFromFormat('!Y-m-d', $date);
        return $object && $object->format('Y-m-d') === $date ? $date : '';
    }

    /**
     * Cuenta las filas de cada mes, incluidos los meses vacíos: los 12 últimos hasta hoy o hasta la fecha final.
     *
     * @param string $sqlFrom Tablas de la consulta, desde el FROM.
     * @param string $column Columna de fecha por la que se agrupa.
     *
     * @return array Total por mes, con la clave Y-m.
     */
    protected function countByMonth(string $sqlFrom, string $column): array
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
        $year = 'EXTRACT(YEAR FROM ' . $column . ')';
        $month = 'EXTRACT(MONTH FROM ' . $column . ')';
        $sql = 'SELECT ' . $year . ' AS anyo, ' . $month . ' AS mes, COUNT(*) AS total'
            . $sqlFrom
            . $this->where()
            . ' AND ' . $column . ' >= ' . $this->db->var2str($since)
            . ' GROUP BY ' . $year . ', ' . $month;
        foreach ($this->db->select($sql) as $row) {
            $key = sprintf('%04d-%02d', $row['anyo'], $row['mes']);
            if (isset($months[$key])) {
                $months[$key] = (int)$row['total'];
            }
        }

        return $months;
    }

    /** Días de retraso desde la fecha de fin hasta hoy; 0 si está en plazo o no tiene fecha. */
    protected function daysLate(?string $date): int
    {
        $today = new \DateTime('today');
        $end = empty($date) ? $today : new \DateTime($date);
        return $end < $today ? (int)$end->diff($today)->days : 0;
    }

    /**
     * Prepara las filas de un desglose (code, name y totales): convierte a número los totales, decodifica
     * el nombre, que se guarda con noHtml(), y suma las filas que sobran en una última marcada con 'others'.
     *
     * @param array $rows Filas ordenadas.
     * @param array $columns Totales, con su tipo: int o float.
     * @param int $max Máximo de filas o 0 para dejarlas todas.
     */
    protected function groupRows(array $rows, array $columns, int $max = self::MAX_GROUPS): array
    {
        foreach ($rows as $key => $row) {
            $rows[$key]['name'] = Tools::fixHtml($row['name']);
            $rows[$key]['others'] = false;
            foreach ($columns as $column => $type) {
                $rows[$key][$column] = $type === 'int' ? (int)$row[$column] : (float)$row[$column];
            }
        }

        // no agrupamos si solo sobra una fila
        if ($max === 0 || count($rows) <= $max + 1) {
            return $rows;
        }

        $others = ['code' => null, 'name' => null, 'others' => true];
        foreach (array_keys($columns) as $column) {
            $others[$column] = array_sum(array_column(array_slice($rows, $max), $column));
        }

        return array_merge(array_slice($rows, 0, $max), [$others]);
    }

    /** Condiciones comunes a todas las consultas: proyectos visibles para el usuario y filtros. */
    protected function where(): string
    {
        $sql = ' WHERE p.idproyecto IN (' . Proyecto::visibleProjectsSql($this->user, $this->db) . ')';
        if ($this->from !== '') {
            $sql .= ' AND ' . $this->dateColumn() . ' >= ' . $this->db->var2str($this->from);
        }
        if ($this->to !== '') {
            $sql .= ' AND ' . $this->dateColumn() . ' <= ' . $this->db->var2str($this->to);
        }
        if ($this->idempresa > 0) {
            $sql .= ' AND p.idempresa = ' . $this->db->var2str($this->idempresa);
        }

        return $sql;
    }
}
