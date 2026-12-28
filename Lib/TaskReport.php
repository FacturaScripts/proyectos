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
 * Datos del informe de tareas. Solo tiene en cuenta las tareas de los proyectos que puede ver el usuario
 * y, si se indican, las creadas entre dos fechas y las de una empresa.
 *
 * Una tarea está abierta si su fase no es completada ni cancelada y su proyecto está abierto: al cerrar un
 * proyecto, las tareas que quedaron sin completar ya no son trabajo pendiente.
 *
 * @author Carlos Garcia Gomez <carlos@facturascripts.com>
 */
class TaskReport extends BaseReport
{
    /** Totales de los desgloses por usuario y por proyecto. */
    const COLUMNS = ['opened' => 'int', 'overdue' => 'int'];

    /** Tareas con su fase y su proyecto. */
    const FROM = ' FROM tareas t'
        . ' INNER JOIN tareas_fases f ON f.idfase = t.idfase'
        . ' INNER JOIN proyectos p ON p.idproyecto = t.idproyecto';

    /** Días que se consideran recientes para las tareas completadas. */
    const RECENT_DAYS = 30;

    /** Tareas creadas y completadas cada mes, con la clave Y-m. */
    public function byMonth(): array
    {
        $months = [];
        $completed = $this->countByMonth(self::FROM, 't.fechacompletado');
        foreach ($this->countByMonth(self::FROM, 't.fecha') as $month => $created) {
            $months[$month] = ['created' => $created, 'completed' => $completed[$month]];
        }

        return $months;
    }

    /** Tareas de cada fase, incluidas las de proyectos cerrados y las fases sin tareas. */
    public function byPhase(): array
    {
        $sql = 'SELECT f.idfase AS code, f.nombre AS name, COUNT(v.idtarea) AS total'
            . ' FROM tareas_fases f'
            . ' LEFT JOIN (SELECT t.idtarea, t.idfase FROM tareas t'
            . ' INNER JOIN proyectos p ON p.idproyecto = t.idproyecto' . $this->where() . ') v ON v.idfase = f.idfase'
            . ' GROUP BY f.idfase, f.nombre'
            . ' ORDER BY f.idfase ASC';
        return $this->groupRows($this->db->select($sql), ['total' => 'int'], 0);
    }

    /** Tareas abiertas y retrasadas de cada proyecto, de más a menos abiertas. */
    public function byProject(): array
    {
        $sql = 'SELECT p.idproyecto AS code, p.nombre AS name,' . $this->sqlSums()
            . self::FROM
            . $this->where() . ' AND ' . $this->sqlOpen()
            . ' GROUP BY p.idproyecto, p.nombre'
            . ' ORDER BY opened DESC, overdue DESC, p.nombre ASC';
        return $this->groupRows($this->db->select($sql), self::COLUMNS);
    }

    /** Tareas abiertas y retrasadas de cada usuario asignado, de más a menos abiertas. */
    public function byUser(): array
    {
        $sql = 'SELECT t.nick AS code, t.nick AS name,' . $this->sqlSums()
            . self::FROM
            . $this->where() . ' AND ' . $this->sqlOpen()
            . ' GROUP BY t.nick'
            . ' ORDER BY opened DESC, overdue DESC, t.nick ASC';
        return $this->groupRows($this->db->select($sql), self::COLUMNS);
    }

    /** Tareas abiertas con la fecha de fin pasada, primero las más retrasadas. Añade 'days', los días de retraso. */
    public function overdue(): array
    {
        $sql = 'SELECT t.idtarea, t.nombre, t.nick, t.fechafin, p.idproyecto, p.nombre AS proyecto'
            . self::FROM
            . $this->where() . ' AND ' . $this->sqlOpen() . ' AND ' . $this->sqlOverdue()
            . ' ORDER BY t.fechafin ASC, t.idtarea ASC';

        $rows = [];
        foreach ($this->db->selectLimit($sql, static::MAX_ATTENTION) as $row) {
            $row['days'] = $this->daysLate($row['fechafin']);
            $row['nombre'] = Tools::fixHtml($row['nombre']);
            $row['proyecto'] = Tools::fixHtml($row['proyecto']);
            $rows[] = $row;
        }

        return $rows;
    }

    /**
     * Totales del informe:
     * - total: todas las tareas, también las de proyectos cerrados.
     * - opened, overdue y unassigned: abiertas, retrasadas y sin usuario.
     * - completed y resolution: completadas en los últimos RECENT_DAYS días y su media de días desde que se
     *   crearon, o null si no hay ninguna.
     * - undated: completadas sin fecha de completado, porque lo fueron antes de existir ese campo.
     */
    public function totals(): array
    {
        $open = $this->sqlOpen();
        $recent = 't.fechacompletado >= ' . $this->db->var2str(date('Y-m-d', strtotime('-' . self::RECENT_DAYS . ' days')));
        $sql = 'SELECT COUNT(*) AS total,'
            . ' SUM(CASE WHEN ' . $open . ' THEN 1 ELSE 0 END) AS opened,'
            . ' SUM(CASE WHEN ' . $open . ' AND ' . $this->sqlOverdue() . ' THEN 1 ELSE 0 END) AS overdue,'
            . ' SUM(CASE WHEN ' . $open . ' AND t.nick IS NULL THEN 1 ELSE 0 END) AS unassigned,'
            . ' SUM(CASE WHEN ' . $recent . ' THEN 1 ELSE 0 END) AS completed,'
            . ' SUM(CASE WHEN f.tipo = 0 AND t.fechacompletado IS NULL THEN 1 ELSE 0 END) AS undated,'
            . ' AVG(CASE WHEN ' . $recent . ' THEN ' . $this->sqlResolutionDays() . ' END) AS resolution'
            . self::FROM
            . $this->where();
        $row = $this->db->select($sql)[0] ?? [];

        $totals = [];
        foreach (['total', 'opened', 'overdue', 'unassigned', 'completed', 'undated'] as $key) {
            $totals[$key] = (int)($row[$key] ?? 0);
        }
        $totals['resolution'] = isset($row['resolution']) ? (float)$row['resolution'] : null;

        return $totals;
    }

    protected function dateColumn(): string
    {
        return 't.fecha';
    }

    /** Fase ni completada (tipo 0) ni cancelada (tipo 1), en un proyecto abierto. */
    protected function sqlOpen(): string
    {
        return '(f.tipo IS NULL OR f.tipo NOT IN (0, 1)) AND p.editable = ' . $this->db->var2str(true);
    }

    protected function sqlOverdue(): string
    {
        return 't.fechafin < ' . $this->db->var2str(date('Y-m-d'));
    }

    /** Días entre la creación de la tarea y su fecha de completado. */
    protected function sqlResolutionDays(): string
    {
        if (strtolower(Tools::config('db_type')) === 'postgresql') {
            return 'EXTRACT(EPOCH FROM (t.fechacompletado - CAST(t.fecha AS TIMESTAMP))) / 86400';
        }

        return 'TIMESTAMPDIFF(SECOND, t.fecha, t.fechacompletado) / 86400';
    }

    protected function sqlSums(): string
    {
        return ' COUNT(*) AS opened,'
            . ' SUM(CASE WHEN ' . $this->sqlOverdue() . ' THEN 1 ELSE 0 END) AS overdue';
    }
}
