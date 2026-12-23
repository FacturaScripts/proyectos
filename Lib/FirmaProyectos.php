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
use FacturaScripts\Dinamic\Model\Cliente;
use FacturaScripts\Dinamic\Model\Empresa;
use FacturaScripts\Dinamic\Model\FirmaSolicitud;
use FacturaScripts\Plugins\FirmarDocumentos\Lib\FirmaFuenteBase;

/**
 * Datos de un proyecto en las plantillas legales de FirmarDocumentos, y su plantilla de ejemplo.
 * Init la registra sólo si el plugin FirmarDocumentos está activo.
 *
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
class FirmaProyectos extends FirmaFuenteBase
{
    /** @var string[] Claves que se pueden actualizar con lo que escriba quien firma => columna. */
    const EDITABLE = [
        'proyecto_descripcion' => 'descripcion',
        'proyecto_fechafin' => 'fechafin',
    ];

    /** @var string Carpeta de los textos de ejemplo. */
    const FOLDER = FS_FOLDER . '/Plugins/Proyectos/Data/Plantillas/';

    /**
     * Guarda en el proyecto los datos elegidos.
     *
     * @param array $values Clave => valor.
     * @param Cliente $customer Cliente.
     * @param ?object $record Proyecto desde el que se envió la plantilla.
     * @param FirmaSolicitud $solicitud Solicitud firmada.
     *
     * @return bool
     */
    public function apply(array $values, Cliente $customer, ?object $record, FirmaSolicitud $solicitud): bool
    {
        // un proyecto cerrado no se puede modificar
        if (null === $record || $record->modelClassName() !== 'Proyecto' || false === $record->editable) {
            Tools::log()->warning('not-allowed-modify');
            return false;
        }

        foreach ($values as $key => $value) {
            $record->{self::EDITABLE[$key]} = $value;
        }

        return $record->save();
    }

    /**
     * Claves que se pueden elegir como dato de la ficha.
     *
     * @return string[]
     */
    public function editableKeys(): array
    {
        return array_keys(self::EDITABLE);
    }

    /**
     * Plantilla de ejemplo: el acta de entrega, para enviar desde el proyecto.
     *
     * @return array
     */
    public function examples(): array
    {
        return [
            'entrega' => [
                'name' => 'Acta de entrega de un proyecto (ejemplo)',
                'text' => (string)file_get_contents(self::FOLDER . 'acta-entrega.md'),
                'fields' => [
                    ['razon_social', 'Nombre o razón social', 'text', 'cliente_razonsocial', true],
                    ['identificador_fiscal', 'Identificador fiscal', 'nif', 'cliente_cifnif', true],
                    ['fecha_entrega', 'Fecha de entrega', 'date', 'proyecto_fechafin', true],
                    ['pendientes', 'Observaciones o detalles pendientes', 'text', '', false],
                    ['revisado', 'He revisado el trabajo', 'checkbox', '', true],
                    ['conforme', 'Doy mi conformidad y acepto la entrega', 'checkbox', '', true],
                ],
            ],
        ];
    }

    /**
     * Claves que se pueden usar en el texto.
     *
     * @return array Clave => clave de traducción.
     */
    public function keys(): array
    {
        return [
            'proyecto_nombre' => 'firma-proyecto-nombre',
            'proyecto_descripcion' => 'firma-proyecto-descripcion',
            'proyecto_fecha' => 'firma-proyecto-fecha',
            'proyecto_fechainicio' => 'firma-proyecto-fechainicio',
            'proyecto_fechafin' => 'firma-proyecto-fechafin',
        ];
    }

    /**
     * Desde un proyecto se pueden enviar plantillas.
     *
     * @return array
     */
    public function models(): array
    {
        return ['Proyecto' => 'project'];
    }

    /**
     * Título del grupo de claves.
     *
     * @return string
     */
    public function title(): string
    {
        return 'project';
    }

    /**
     * Valores del proyecto desde el que se envía la plantilla.
     *
     * @param Empresa $company Empresa.
     * @param ?Cliente $customer Cliente.
     * @param ?object $record Proyecto, o null si se envía desde otro sitio.
     *
     * @return array
     */
    public function values(Empresa $company, ?Cliente $customer, ?object $record): array
    {
        if (null === $record || $record->modelClassName() !== 'Proyecto') {
            return [];
        }

        return [
            'proyecto_descripcion' => (string)Tools::fixHtml($record->descripcion),
            'proyecto_fecha' => (string)$record->fecha,
            'proyecto_fechafin' => (string)$record->fechafin,
            'proyecto_fechainicio' => (string)$record->fechainicio,
            'proyecto_nombre' => (string)Tools::fixHtml($record->nombre),
        ];
    }
}
