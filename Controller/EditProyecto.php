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

use Closure;
use FacturaScripts\Core\DataSrc\Agentes;
use FacturaScripts\Core\DataSrc\Almacenes;
use FacturaScripts\Core\DataSrc\Divisas;
use FacturaScripts\Core\DataSrc\Empresas;
use FacturaScripts\Core\DataSrc\FormasPago;
use FacturaScripts\Core\DataSrc\GruposClientes;
use FacturaScripts\Core\DataSrc\Series;
use FacturaScripts\Core\Lib\Calculator;
use FacturaScripts\Core\Lib\ExtendedController\DocFilesTrait;
use FacturaScripts\Core\Lib\ExtendedController\EditController;
use FacturaScripts\Core\Lib\ExtendedController\EditView;
use FacturaScripts\Core\Lib\ExtendedController\ListBusinessActionTrait;
use FacturaScripts\Core\Lib\InvoiceOperation;
use FacturaScripts\Core\Model\Asiento;
use FacturaScripts\Core\Plugins;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Lib\ExportManager;
use FacturaScripts\Dinamic\Lib\ProjectDocumentLinker;
use FacturaScripts\Dinamic\Lib\ProjectStockManager;
use FacturaScripts\Dinamic\Lib\ProjectTotalManager;
use FacturaScripts\Dinamic\Model\EstadoAT;
use FacturaScripts\Dinamic\Model\EstadoDocumento;
use FacturaScripts\Dinamic\Model\FaseTarea;
use FacturaScripts\Dinamic\Model\FormaPago;
use FacturaScripts\Dinamic\Model\PresupuestoCliente;
use FacturaScripts\Dinamic\Model\Proyecto;

/**
 * Description of EditProyecto
 *
 * @author Carlos Garcia Gomez <carlos@facturascripts.com>
 */
class EditProyecto extends EditController
{
    use DocFilesTrait;
    use ListBusinessActionTrait;

    public function getModelClassName(): string
    {
        return 'Proyecto';
    }

    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['menu'] = 'projects';
        $data['title'] = 'project';
        $data['icon'] = 'fa-brands fa-stack-overflow';
        $data['showonmenu'] = false;
        return $data;
    }

    protected function addColorStatus(string $viewName, string $modelName): void
    {
        $estadoDocumento = new EstadoDocumento();
        $where = [Where::eq('tipodoc', $modelName)];
        foreach ($estadoDocumento->all($where, [], 0, 0) as $status) {
            if ($status->color) {
                $this->listView($viewName)->addColor('idestado', $status->idestado, $status->color, $status->nombre);
            }
        }
    }

    protected function addCommonSalesPurchases(string $viewName, string $modelName): void
    {
        // desactivamos la columna de proyecto
        $this->listView($viewName)->disableColumn('project');

        // añadimos botón para enlazar documentos
        if ($this->permissions->allowUpdate) {
            $this->tab($viewName)->addButton([
                'type' => 'modal',
                'action' => 'link-up-' . $modelName,
                'icon' => 'fa-solid fa-link',
                'label' => 'link-document'
            ]);
        }

        // desactivamos el botón de eliminar
        $this->listView($viewName)->setSettings('btnDelete', false);
    }

    protected function addCommonViewFilters(string $viewName, string $modelName): void
    {
        $this->listView($viewName)
            ->addFilterPeriod('date', 'period', 'fecha')
            ->addFilterNumber('min-total', 'total', 'total', '>=')
            ->addFilterNumber('max-total', 'total', 'total', '<=');

        $where = [Where::eq('tipodoc', $modelName)];
        $statusValues = $this->codeModel->all('estados_documentos', 'idestado', 'nombre', true, $where);
        $this->listView($viewName)->addFilterSelect('idestado', 'state', 'idestado', $statusValues);

        if ($this->permissions->onlyOwnerData === false) {
            $users = $this->codeModel->all('users', 'nick', 'nick');
            if (count($users) > 1) {
                $this->listView($viewName)->addFilterSelect('nick', 'user', 'nick', $users);
            }
        }

        $companies = Empresas::codeModel();
        if (count($companies) > 2) {
            $this->listView($viewName)->addFilterSelect('idempresa', 'company', 'idempresa', $companies);
        }

        $warehouses = Almacenes::codeModel();
        if (count($warehouses) > 2) {
            $this->listView($viewName)->addFilterSelect('codalmacen', 'warehouse', 'codalmacen', $warehouses);
        }

        $series = Series::codeModel();
        if (count($series) > 2) {
            $this->listView($viewName)->addFilterSelect('codserie', 'series', 'codserie', $series);
        }

        $operations = [['code' => '', 'description' => '------']];
        foreach (InvoiceOperation::all() as $key => $value) {
            $operations[] = [
                'code' => $key,
                'description' => Tools::trans($value)
            ];
        }
        $this->listView($viewName)->addFilterSelect('operacion', 'operation', 'operacion', $operations);

        $payMethods = FormasPago::codeModel();
        if (count($payMethods) > 2) {
            $this->listView($viewName)->addFilterSelect('codpago', 'payment-method', 'codpago', $payMethods);
        }

        $currencies = Divisas::codeModel();
        if (count($currencies) > 2) {
            $this->listView($viewName)->addFilterSelect('coddivisa', 'currency', 'coddivisa', $currencies);
        }

        $this->listView($viewName)
            ->addFilterCheckbox('totalrecargo', 'surcharge', 'totalrecargo', '!=', 0)
            ->addFilterCheckbox('totalirpf', 'retention', 'totalirpf', '!=', 0)
            ->addFilterCheckbox('totalsuplidos', 'supplied-amount', 'totalsuplidos', '!=', 0)
            ->addFilterCheckbox('numdocs', 'has-attachments', 'numdocs', '!=', 0);
    }

    protected function autocompleteAction(): array
    {
        // si no es una vinculación de documentos de compra o venta, ejecutamos el parent
        $data = $this->requestGet(['field', 'fieldcode', 'fieldtitle', 'source', 'term']);
        if ($data['field'] !== 'linkupcode' || empty($data['source'])) {
            return parent::autocompleteAction();
        }

        $results = [];
        foreach ($this->codeModel->search($data['source'], $data['fieldcode'], $data['fieldtitle'], $data['term']) as $value) {
            $results[] = ['key' => Tools::fixHtml($value->code), 'value' => Tools::fixHtml($value->description)];
        }

        // en documentos, buscamos también por numproveedor o numero2 según el tipo
        if (str_ends_with($data['source'], 'prov') || str_ends_with($data['source'], 'cli')) {
            $additionalField = str_ends_with($data['source'], 'prov') ? 'numproveedor' : 'numero2';
            foreach ($this->codeModel->search($data['source'], $data['fieldcode'], $additionalField, $data['term']) as $value) {
                $key = Tools::fixHtml($value->code);
                // evitamos duplicados
                $found = false;
                foreach ($results as $result) {
                    if ($result['key'] === $key) {
                        $found = true;
                        break;
                    }
                }
                if (false === $found) {
                    $results[] = ['key' => $key, 'value' => Tools::fixHtml($value->description)];
                }
            }
        }

        return empty($results)
            ? [['key' => null, 'value' => Tools::trans('no-data')]]
            : $results;
    }

    protected function createViews()
    {
        parent::createViews();

        // disable company column if there is only one company
        if ($this->empresa->count() < 2) {
            $this->mainTab()->disableColumn('company');
        }

        $this->createViewsTasks();
        $this->createViewsNotes();
        $this->createViewsStock();

        // Purchases (supplier) views - add only if user has permissions (mirror EditProveedor)
        if ($this->user->can('EditPresupuestoProveedor')) {
            $this->createViewPurchases('PresupuestoProveedor', 'supplier-estimations');
        }
        if ($this->user->can('EditPedidoProveedor')) {
            $this->createViewPurchases('PedidoProveedor', 'supplier-orders');
        }
        if ($this->user->can('EditAlbaranProveedor')) {
            $this->createViewPurchases('AlbaranProveedor', 'supplier-delivery-notes');
        }
        if ($this->user->can('EditFacturaProveedor')) {
            $this->createViewPurchases('FacturaProveedor', 'supplier-invoices');
        }
        // Sales (customer) views - add only if user has permissions (mirror EditCliente)
        if ($this->user->can('EditPresupuestoCliente')) {
            $this->createViewSales('PresupuestoCliente', 'customer-estimations');
        }
        if ($this->user->can('EditPedidoCliente')) {
            $this->createViewSales('PedidoCliente', 'customer-orders');
        }
        if ($this->user->can('EditAlbaranCliente')) {
            $this->createViewSales('AlbaranCliente', 'customer-delivery-notes');
        }
        if ($this->user->can('EditFacturaCliente')) {
            $this->createViewSales('FacturaCliente', 'customer-invoices');
        }
        if ($this->user->can('EditReciboCliente')) {
            $this->createReceiptView('ListReciboCliente', 'ReciboCliente')
                ->setSettings('group', 'sales');
        }
        // los servicios (plugin Servicios) van al final del grupo de ventas
        $this->createViewsServices();

        $this->createViewsAccountEntries();
        $this->createViewDocFiles();
        $this->createViewsUsers();
    }

    protected function createViewsAccountEntries(string $viewName = 'ListAsiento'): void
    {
        $operaciones = [
            '' => '------',
            Asiento::OPERATION_OPENING => Tools::trans('opening-operation'),
            Asiento::OPERATION_CLOSING => Tools::trans('closing-operation'),
            Asiento::OPERATION_REGULARIZATION => Tools::trans('regularization-operation')
        ];

        $this->addListView($viewName, 'Asiento', 'accounting-entries', 'fa-solid fa-balance-scale')
            ->addSearchFields(['concepto', 'documento', 'CAST(numero AS char(255))'])
            ->addOrderBy(['fecha', 'numero'], 'date', 2)
            ->addOrderBy(['numero', 'idasiento'], 'number')
            ->addOrderBy(['importe', 'idasiento'], 'amount')
            ->addFilterPeriod('date', 'period', 'fecha')
            ->addFilterNumber('min-total', 'amount', 'importe', '>=')
            ->addFilterNumber('max-total', 'amount', 'importe', '<=')
            ->addFilterCheckbox('editable')
            ->addFilterSelect('operacion', 'operation', 'operacion', $operaciones)
            ->setSettings('btnDelete', false)
            ->setSettings('btnNew', false)
            ->setSettings('group', 'accounting');

        // añadimos botón para enlazar asientos
        if ($this->permissions->allowUpdate) {
            $this->tab($viewName)->addButton([
                'type' => 'modal',
                'action' => 'link-up-Asiento',
                'icon' => 'fa-solid fa-link',
                'label' => 'link-document'
            ]);
        }

        // desactivamos la columna de proyecto
        $this->listView($viewName)->disableColumn('project');

        $selectCompany = Empresas::codeModel();
        if (count($selectCompany) > 2) {
            $this->tab($viewName)->addFilterSelect('idempresa', 'company', 'idempresa', $selectCompany);
        }

        $selectExercise = $this->getSelectExercise();
        if (count($selectExercise) > 2) {
            $this->tab($viewName)->addFilterSelect('codejercicio', 'exercise', 'codejercicio', $selectExercise);
        }

        $selectJournals = $this->codeModel->all('diarios', 'iddiario', 'descripcion');
        $this->tab($viewName)->addFilterSelect('iddiario', 'journals', 'iddiario', $selectJournals);

        $selectChannel = $this->codeModel->all('asientos', 'canal', 'canal');
        if (count($selectChannel) > 1) {
            $this->tab($viewName)->addFilterSelect('canal', 'channel', 'canal', $selectChannel);
        }
    }

    protected function createViewPurchases(string $modelName, string $label): void
    {
        $viewName = 'List' . $modelName;
        $this->addListView($viewName, $modelName, $label, 'fa-regular fa-file')
            ->addOrderBy(['codigo'], 'code')
            ->addOrderBy(['fecha', $this->tableColToNumber('numero')], 'date', 2)
            ->addOrderBy([$this->tableColToNumber('numero')], 'number')
            ->addOrderBy(['numproveedor'], 'numsupplier')
            ->addOrderBy(['codproveedor'], 'supplier-code')
            ->addOrderBy(['total'], 'total')
            ->addSearchFields(['cifnif', 'codigo', 'nombre', 'numproveedor', 'observaciones'])
            ->setSettings('btnPrint', true)
            ->setSettings('btnNew', false)
            ->setSettings('group', 'purchases');

        // filtros
        $this->addCommonViewFilters($viewName, $modelName);
        $this->listView($viewName)
            ->addFilterAutocomplete('codproveedor', 'supplier', 'codproveedor', 'Proveedor')
            ->addFilterCheckbox('femail', 'email-not-sent', 'femail', 'IS', null);

        // asignamos los colores
        $this->addColorStatus($viewName, $modelName);

        $this->addCommonSalesPurchases($viewName, $modelName);
    }

    protected function createViewSales(string $modelName, string $label): void
    {
        $viewName = 'List' . $modelName;
        $this->addListView($viewName, $modelName, $label, 'fa-regular fa-file')
            ->addOrderBy(['codigo'], 'code')
            ->addOrderBy(['codcliente'], 'customer-code')
            ->addOrderBy(['fecha', $this->tableColToNumber('numero')], 'date', 2)
            ->addOrderBy([$this->tableColToNumber('numero')], 'number')
            ->addOrderBy(['numero2'], 'number2')
            ->addOrderBy(['total'], 'total')
            ->addSearchFields(['cifnif', 'codigo', 'codigoenv', 'nombrecliente', 'numero2', 'observaciones'])
            ->setSettings('btnPrint', true)
            ->setSettings('btnNew', false)
            ->setSettings('group', 'sales');

        if ($modelName === 'PresupuestoCliente') {
            $this->listView($viewName)->addOrderBy(['finoferta'], 'expiration');
            // enlaces y no acciones: el PDF se abre en otra pestaña y la descarga del Excel no deja el spinner activo
            $url = 'EditProyecto?code=' . rawurlencode((string)$this->request->queryOrInput('code')) . '&action=export-estimations-';
            foreach (['PDF' => 'fa-solid fa-file-pdf', 'XLS' => 'fa-solid fa-file-excel'] as $option => $icon) {
                $this->tab($viewName)->addButton([
                    'action' => $url . $option,
                    'icon' => $icon,
                    'label' => 'estimations-' . strtolower($option),
                    'target' => $option === 'PDF' ? '_blank' : '',
                    'type' => 'link',
                ]);
            }
        }

        $this->addCommonViewFilters($viewName, $modelName);

        // filtramos por grupos de clientes
        $optionsGroup = [
            ['label' => Tools::trans('any-group'), 'where' => []],
            [
                'label' => Tools::trans('without-groups'),
                'where' => [Where::in('codcliente', "SELECT DISTINCT codcliente FROM clientes WHERE codgrupo IS NULL")]
            ],
            ['label' => '------', 'where' => []],
        ];
        foreach (GruposClientes::all() as $grupo) {
            $sqlGrupo = 'SELECT DISTINCT codcliente FROM clientes WHERE codgrupo = ' . $this->dataBase->var2str($grupo->codgrupo);
            $optionsGroup[] = [
                'label' => $grupo->nombre,
                'where' => [Where::in('codcliente', $sqlGrupo)]
            ];
        }
        if (count($optionsGroup) > 3) {
            $this->listView($viewName)->addFilterSelectWhere('codgrupo', $optionsGroup);
        }

        // filtramos por clientes y direcciones
        $this->listView($viewName)
            ->addFilterAutocomplete('codcliente', 'customer', 'codcliente', 'Cliente')
            ->addFilterAutocomplete('idcontactofact', 'billing-address', 'idcontactofact', 'contactos', 'idcontacto', 'direccion')
            ->addFilterautocomplete('idcontactoenv', 'shipping-address', 'idcontactoenv', 'contactos', 'idcontacto', 'direccion');

        if ($this->permissions->onlyOwnerData === false) {
            $agents = Agentes::codeModel();
            if (count($agents) > 1) {
                $this->listView($viewName)->addFilterSelect('codagente', 'agent', 'codagente', $agents);
            }
        }

        $carriers = $this->codeModel->all('agenciastrans', 'codtrans', 'nombre');
        $this->listView($viewName)
            ->addFilterSelect('codtrans', 'carrier', 'codtrans', $carriers)
            ->addFilterCheckbox('femail', 'email-not-sent', 'femail', 'IS', null);

        // asignamos los colores
        $this->addColorStatus($viewName, $modelName);

        $this->addCommonSalesPurchases($viewName, $modelName);
    }

    /**
     * Add a receipt list view (copied from ComercialContactController to be available in this controller).
     *
     * @param string $viewName
     * @param string $model
     */
    protected function createReceiptView(string $viewName, string $model)
    {
        return $this->addListView($viewName, $model, 'receipts', 'fa-solid fa-dollar-sign')
            ->addOrderBy(['fecha'], 'date')
            ->addOrderBy(['fechapago'], 'payment-date')
            ->addOrderBy(['vencimiento'], 'expiration', 2)
            ->addOrderBy(['importe'], 'amount')
            ->addSearchFields(['codigofactura', 'observaciones'])
            ->addFilterPeriod('period-f', 'fecha', 'fecha')
            ->addFilterPeriod('period-v', 'expiration', 'vencimiento')
            ->addButton([
                'action' => 'pay-receipt',
                'color' => 'outline-success',
                'confirm' => 'true',
                'icon' => 'fa-solid fa-check',
                'label' => 'paid',
                'type' => 'action'
            ])
            ->setSettings('btnPrint', true)
            ->setSettings('btnNew', false)
            ->setSettings('btnDelete', false)
            ->disableColumn('customer')
            ->disableColumn('supplier');
    }

    protected function createViewsNotes(string $viewName = 'ListNotaProyecto'): void
    {
        $this->addListView($viewName, 'NotaProyecto', 'notes', 'fa-solid fa-sticky-note')
            ->addOrderBy(['fecha'], 'date', 2)
            ->addSearchFields(['descripcion']);

        $status = $this->codeModel->all('tareas', 'idtarea', 'nombre');
        $this->listView($viewName)->addFilterSelect('idtarea', 'task', 'idtarea', $status);
    }

    protected function createViewsServices(string $viewName = 'ListServicioAT'): void
    {
        if (false === class_exists('\\FacturaScripts\\Dinamic\\Model\\ServicioAT')) {
            return;
        }

        $this->addListView($viewName, 'ServicioAT', 'services', 'fa-solid fa-headset')
            ->addOrderBy(['fecha', 'hora'], 'date', 2)
            ->addOrderBy(['idprioridad'], 'priority')
            ->addOrderBy(['idservicio'], 'code')
            ->addOrderBy(['neto'], 'net')
            ->addSearchFields(['descripcion', 'idservicio', 'material', 'observaciones', 'solucion']);

        // filters
        $this->listView($viewName)->addFilterPeriod('fecha', 'date', 'fecha')
            ->addFilterAutocomplete('codcliente', 'customer', 'codcliente', 'clientes', 'codcliente', 'nombre');

        $priority = $this->codeModel->all('serviciosat_prioridades', 'id', 'nombre');
        $this->listView($viewName)->addFilterSelect('idprioridad', 'priority', 'idprioridad', $priority);

        $status = $this->codeModel->all('serviciosat_estados', 'id', 'nombre');
        $this->listView($viewName)->addFilterSelect('idestado', 'status', 'idestado', $status);

        $users = $this->codeModel->all('users', 'nick', 'nick');
        $this->listView($viewName)->addFilterSelect('nick', 'user', 'nick', $users);

        $agents = $this->codeModel->all('agentes', 'codagente', 'nombre');
        $this->listView($viewName)->addFilterSelect('codagente', 'agent', 'codagente', $agents);

        $this->listView($viewName)->addFilterNumber('netogt', 'net', 'neto', '>=')
            ->addFilterNumber('netolt', 'net', 'neto', '<=');

        // asignamos colores
        $estadoModel = new EstadoAT();
        foreach ($estadoModel->all() as $estado) {
            if (empty($estado->color)) {
                continue;
            }

            $this->listView($viewName)->getRow('status')->options[] = [
                'tag' => 'option',
                'children' => [],
                'color' => $estado->color,
                'fieldname' => 'idestado',
                'text' => $estado->id,
                'title' => $estado->nombre
            ];
        }

        // desactivamos el botón de eliminar y la agrupamos con las ventas
        $this->setSettings($viewName, 'btnDelete', false);
        $this->setSettings($viewName, 'group', 'sales');
    }

    protected function createViewsStock(string $viewName = 'ListStockProyecto'): void
    {
        if (false === (bool)Tools::settings('proyectos', 'stock', false)) {
            return;
        }

        $this->addListView($viewName, 'StockProyecto', 'stock', 'fa-solid fa-dolly')
            ->addSearchFields(['referencia'])
            ->addOrderBy(['referencia'], 'reference')
            ->addOrderBy(['cantidad'], 'quantity')
            ->addOrderBy(['disponible'], 'available')
            ->addOrderBy(['reservada'], 'reserved')
            ->addOrderBy(['pterecibir'], 'pending-reception');

        // filters
        $this->listView($viewName)->addFilterNumber('cantidad', 'quantity', 'cantidad')
            ->addFilterNumber('reservada', 'reserved', 'reservada')
            ->addFilterNumber('pterecibir', 'pending-reception', 'pterecibir')
            ->addFilterNumber('disponible', 'available', 'disponible');

        // disable column
        $this->listView($viewName)->disableColumn('project');

        // disable buttons
        $this->setSettings($viewName, 'btnDelete', false);
        $this->setSettings($viewName, 'btnNew', false);
        $this->setSettings($viewName, 'checkBoxes', false);

        if ($this->user->admin) {
            $this->tab($viewName)->addButton([
                'action' => 'rebuild-stock',
                'color' => 'warning',
                'confirm' => true,
                'icon' => 'fa-solid fa-magic',
                'label' => 'rebuild-stock'
            ]);
        }
    }

    protected function createViewsTasks(string $viewName = 'ListTareaProyecto'): void
    {
        $this->addListView($viewName, 'TareaProyecto', 'tasks', 'fa-solid fa-project-diagram')
            ->addOrderBy(['fecha'], 'date')
            ->addOrderBy(['fechainicio'], 'start-date')
            ->addOrderBy(['fechafin'], 'end-date')
            ->addOrderBy(['nombre'], 'name', 1)
            ->addOrderBy(['descripcion'], 'description')
            ->addSearchFields(['descripcion', 'nombre']);

        // filters
        $this->listView($viewName)->addFilterPeriod('fecha', 'start-date', 'fecha');
        $this->listView($viewName)->addFilterPeriod('fechafin', 'end-date', 'fechafin');

        $status = $this->codeModel->all('tareas_fases', 'idfase', 'nombre');
        $this->listView($viewName)->addFilterSelect('idfase', 'phase', 'idfase', $status);

        // filtro por usuario asignado
        $users = $this->codeModel->all('users', 'nick', 'nick');
        if (count($users) > 1) {
            $this->listView($viewName)->addFilterSelect('nick', 'user', 'nick', $users);
        }

        // disable columns
        $this->listView($viewName)->disableColumn('project');
        $this->listView($viewName)->disableColumn('company');

        $this->tab($viewName)->addButton([
            'type' => 'modal',
            'action' => 'import-task',
            'icon' => 'fa-solid fa-file-import',
            'label' => 'import'
        ]);

        $this->tab($viewName)->addButton([
            'type' => 'link',
            'action' => 'KanbanProyectos?idproyecto=' . $this->request->queryOrInput('code', ''),
            'icon' => 'fa-brands fa-trello',
            'label' => 'kanban',
            'color' => 'info',
        ]);
    }

    protected function createViewsUsers(string $viewName = 'EditUserProyecto'): void
    {
        $this->addEditListView($viewName, 'UserProyecto', 'users', 'fa-solid fa-users');

        // disable column
        $this->tab($viewName)->disableColumn('project');
    }

    /**
     * @param EditView $view
     */
    protected function disableProjectColumns(&$view): void
    {
        foreach ($view->getColumns() as $group) {
            foreach ($group->columns as $col) {
                if ($col->name !== 'status') {
                    $view->disableColumn($col->name, false, 'true');
                }
            }
        }
    }

    /**
     * Exporta los presupuestos de venta del proyecto en PDF o XLS.
     *
     * @param string $action
     */
    protected function execAfterAction($action)
    {
        if (in_array($action, ['export-estimations-PDF', 'export-estimations-XLS'], true)) {
            $this->exportEstimationsAction(substr($action, -3));
            return;
        }

        parent::execAfterAction($action);
    }

    /**
     * Ejecuta las acciones previas a la carga de datos. Si el usuario no puede ver el proyecto,
     * muestra la página de acceso denegado y detiene la ejecución, para que no se carguen ni
     * exporten sus pestañas.
     *
     * @param string $action
     *
     * @return bool
     */
    protected function execPreviousAction($action)
    {
        // no permitimos ejecutar acciones sobre proyectos que el usuario no puede ver,
        // tampoco las que se ejecutan después de cargar los datos, como exportar
        if (false === in_array($action, ['', 'autocomplete'], true) && false === $this->userCanSeeProject()) {
            Tools::log()->warning('access-denied');
            $this->setTemplate('Error/AccessDenied');
            return false;
        }

        switch ($action) {
            case 'autocomplete':
                $this->setTemplate(false);
                $results = $this->autocompleteAction();
                $this->response->json($results);
                return false;

            case 'import-task':
                return $this->importTaskAction();

            case 'link-up-PresupuestoCliente':
            case 'link-up-PedidoCliente':
            case 'link-up-AlbaranCliente':
            case 'link-up-FacturaCliente':
            case 'link-up-PresupuestoProveedor':
            case 'link-up-PedidoProveedor':
            case 'link-up-AlbaranProveedor':
            case 'link-up-FacturaProveedor':
            case 'link-up-Asiento':
                $parts = explode('-', $action);
                return $this->linkUpAction(end($parts));

            case 'pay-receipt':
                // pagar recibos exige poder modificar el proyecto y también los recibos
                $allowUpdate = $this->permissions->allowUpdate && $this->user->can('EditReciboCliente', 'update');
                $codes = $this->request->request->getArray('codes');
                return $this->payReceiptAction($codes, $this->activeTab()->model, $allowUpdate, $this->dataBase, $this->user->nick);

            case 'rebuild-stock':
                $this->rebuildStockAction();
                return true;

            case 'unlink-up-PresupuestoCliente':
            case 'unlink-up-PedidoCliente':
            case 'unlink-up-AlbaranCliente':
            case 'unlink-up-FacturaCliente':
            case 'unlink-up-PresupuestoProveedor':
            case 'unlink-up-PedidoProveedor':
            case 'unlink-up-AlbaranProveedor':
            case 'unlink-up-FacturaProveedor':
            case 'unlink-up-Asiento':
                $parts = explode('-', $action);
                return $this->unlinkUpAction(end($parts));

            case 'add-file':
                return $this->addFileAction();

            case 'delete-file':
                return $this->deleteFileAction();

            case 'edit-file':
                return $this->editFileAction();

            case 'unlink-file':
                return $this->unlinkFileAction();

            case 'sort-files':
                return $this->sortFilesAction();

            default:
                return parent::execPreviousAction($action);
        }
    }

    /**
     * Exporta cada presupuesto de venta del proyecto con sus líneas y totales, y al final un resumen con el total
     * de cada presupuesto, el desglose de impuestos y retenciones de todos ellos y sus formas de pago.
     *
     * @param string $option formato de exportación (PDF o XLS).
     */
    protected function exportEstimationsAction(string $option): void
    {
        $project = $this->getModel();
        $where = [Where::eq('idproyecto', $project->idproyecto)];
        $estimations = PresupuestoCliente::all($where, ['fecha' => 'ASC', 'idpresupuesto' => 'ASC'], 0, 0);
        if (empty($estimations)) {
            Tools::log()->warning('no-data');
            return;
        }

        $this->setTemplate(false);
        $export = new ExportManager();
        $export->setCompany($project->idempresa);
        $export->newDoc($option, $project->nombre);

        $rows = [];
        $sum = ['neto' => 0.0, 'impuestos' => 0.0, 'totalirpf' => 0.0, 'total' => 0.0];
        $taxes = [];
        $retentions = [];
        $payments = [];
        foreach ($estimations as $doc) {
            $export->addBusinessDocPage($doc);

            $row = [
                'codigo' => $doc->codigo,
                'fecha' => $doc->fecha,
                'neto' => $doc->neto,
                'impuestos' => $doc->totaliva + $doc->totalrecargo,
                'totalirpf' => $doc->totalirpf,
                'total' => $doc->total,
            ];
            foreach (array_keys($sum) as $key) {
                $sum[$key] += $row[$key];
                $row[$key] = Tools::money($row[$key], $doc->coddivisa);
            }
            $rows[] = $row;

            $subtotals = Calculator::getSubtotals($doc, $doc->getLines());
            foreach ($subtotals['iva'] as $key => $iva) {
                $taxes[$key] ??= ['iva' => $iva['iva'], 'neto' => 0.0, 'totaliva' => 0.0, 'recargo' => $iva['recargo'], 'totalrecargo' => 0.0];
                $taxes[$key]['neto'] += $iva['neto'];
                $taxes[$key]['totaliva'] += $iva['totaliva'];
                $taxes[$key]['totalrecargo'] += $iva['totalrecargo'];
            }
            // para el cliente cuenta el porcentaje, no el código de retención
            foreach ($subtotals['retenciones'] as $ret) {
                $key = (string)$ret['irpf'];
                $retentions[$key] ??= ['irpf' => $ret['irpf'], 'neto' => 0.0, 'totalirpf' => 0.0];
                $retentions[$key]['neto'] += $ret['neto'];
                $retentions[$key]['totalirpf'] += $ret['totalirpf'];
            }
            $payments[$doc->codpago] = $doc->codpago;
        }

        $rows[] = ['codigo' => Tools::trans('total'), 'fecha' => ''] + array_map(fn($v) => Tools::money($v), $sum);
        // ExportManager usa la etiqueta como clave de columna: las filas y la alineación van por etiqueta
        $table = function (array $headers, array $rows, array $right, string $title) use ($export) {
            $labels = array_map(fn($key) => Tools::trans($key), $headers);
            $rows = array_map(fn($row) => array_combine($labels, array_map(fn($key) => $row[$key] ?? '', array_keys($headers))), $rows);
            $options = array_fill_keys(array_map(fn($key) => $labels[$key], $right), ['display' => 'right']);
            $export->addTablePage(array_values($labels), $rows, $options, Tools::trans($title));
        };

        // el resumen empieza en otra página con el título del proyecto: el PDF del core ya cambia de página en cada
        // tabla, pero PlantillasPDF sigue en la del último presupuesto y con su cabecera. ExportManager no lo expone.
        if ($option === 'PDF' && Plugins::isEnabled('PlantillasPDF')) {
            $engine = Closure::bind(fn() => static::$engine, null, ExportManager::class)();
            Closure::bind(function () use ($project) {
                $this->template->setHeaderTitle($project->nombre, true);
                $this->template->headerModel = null;
                $this->template->isBusinessDoc = false;
                $this->template->mpdf->AddPage('', '', 1);
            }, $engine, get_class($engine))();
        }

        $table(['codigo' => 'code', 'fecha' => 'date', 'neto' => 'net', 'impuestos' => 'taxes', 'totalirpf' => 'irpf', 'total' => 'total'],
            $rows, ['neto', 'impuestos', 'totalirpf', 'total'], 'estimations');

        $taxRows = [];
        foreach ($taxes as $tax) {
            $taxRows[] = [
                'neto' => Tools::money($tax['neto']),
                'iva' => Tools::number($tax['iva']) . ' %',
                'totaliva' => Tools::money($tax['totaliva']),
                'recargo' => Tools::number($tax['recargo']) . ' %',
                'totalrecargo' => Tools::money($tax['totalrecargo']),
            ];
        }
        foreach ($retentions as $ret) {
            $taxRows[] = [
                'neto' => Tools::money($ret['neto']),
                'iva' => Tools::trans('irpf') . ' ' . Tools::number($ret['irpf']) . ' %',
                'totaliva' => Tools::money($ret['totalirpf']),
                'recargo' => '',
                'totalrecargo' => '',
            ];
        }
        $table(['neto' => 'tax-base', 'iva' => 'tax', 'totaliva' => 'amount', 'recargo' => 're', 'totalrecargo' => 'surcharge'],
            $taxRows, ['neto', 'iva', 'totaliva', 'recargo', 'totalrecargo'], 'taxes');

        $paymentRows = [];
        foreach ($payments as $codpago) {
            $payment = new FormaPago();
            if ($payment->load($codpago)) {
                $paymentRows[] = ['descripcion' => $payment->descripcion, 'iban' => $payment->getBankAccount()->getIban(true)];
            }
        }
        $table(['descripcion' => 'payment-method', 'iban' => 'bank-account'], $paymentRows, [], 'payment-method');

        $export->show($this->response);
    }

    /**
     * Carga el proyecto de la petición. Devuelve null si no existe o el usuario no puede verlo.
     *
     * @return Proyecto|null
     */
    private function getProjectFromRequest(): ?Proyecto
    {
        $project = new Proyecto();
        if (false === $project->load($this->request->queryOrInput('code', ''))) {
            Tools::log()->warning('record-not-found');
            return null;
        }

        if (false === $project->userCanSee($this->user)) {
            Tools::log()->warning('access-denied');
            return null;
        }

        return $project;
    }

    private function getSelectExercise(): array
    {
        $companyFilter = $this->request->input('filteridempresa', 0);
        $exerciseFilter = $this->request->input('filtercodejercicio', '');
        $where = empty($companyFilter) ? [] : [Where::eq('idempresa', $companyFilter)];
        $result = $this->codeModel->all('ejercicios', 'codejercicio', 'nombre', true, $where);
        if (empty($exerciseFilter)) {
            return $result;
        }

        // check if the selected exercise is in the list
        foreach ($result as $exercise) {
            if ($exerciseFilter === $exercise->code) {
                return $result;
            }
        }

        // remove exercise filter if it is not in the list
        $this->request->request->set('filtercodejercicio', '');
        return $result;
    }

    protected function importTaskAction(): bool
    {
        if (false === $this->validateUpdateAction()) {
            return true;
        }

        // cargamos el proyecto actual
        $origProject = $this->getProjectFromRequest();
        if (null === $origProject) {
            return true;
        }

        // obtenemos el ID del proyecto a copiar
        $copyProject = new Proyecto();
        if (false === $copyProject->load($this->request->queryOrInput('idproyecto', '')) ||
            $origProject->idproyecto === $copyProject->idproyecto) {
            return true;
        } elseif (false === $copyProject->userCanSee($this->user)) {
            Tools::log()->warning('access-denied');
            return true;
        }

        $newTransaction = $this->dataBase->inTransaction();
        if (false === $newTransaction) {
            $newTransaction = true;
            $this->dataBase->beginTransaction();
        }

        // obtenemos la fase predefinida
        $idFase = null;
        foreach (FaseTarea::all() as $faseTarea) {
            if ($faseTarea->predeterminado) {
                $idFase = $faseTarea->idfase;
                break;
            }
        }

        // obtenemos las tareas del proyecto a copiar y las insertamos en el proyecto actual
        foreach ($copyProject->getTasks() as $task) {
            $task->idtarea = null;
            $task->fecha = Tools::dateTime();
            $task->idfase = $idFase;
            $task->idproyecto = $origProject->idproyecto;
            if (false === $task->save()) {
                if ($newTransaction) {
                    $this->dataBase->rollback();
                }
                Tools::log()->warning('tasks-not-imported');
                return true;
            }
        }

        if ($newTransaction) {
            $this->dataBase->commit();
        }

        Tools::log()->notice('tasks-imported-correctly');
        return true;
    }

    protected function linkUpAction(string $modelName): bool
    {
        if (false === $this->validateUpdateAction($modelName)) {
            return true;
        }

        $project = $this->getProjectFromRequest();
        if (null === $project) {
            return true;
        }

        $code = $this->request->request->get('linkupcode', '');
        if (empty($code)) {
            Tools::log()->warning('no-selected-item');
            return true;
        }

        $model = ProjectDocumentLinker::loadRecord($modelName, $code);
        if (null === $model) {
            Tools::log()->warning('record-not-found');
            return true;
        }

        // si el documento ya está en otro proyecto, el usuario también debe poder verlo
        $origProject = new Proyecto();
        if (false === empty($model->idproyecto) && $model->idproyecto != $project->idproyecto
            && $origProject->load($model->idproyecto) && false === $origProject->userCanSee($this->user)) {
            Tools::log()->warning('access-denied');
            return true;
        }

        // vincula sin pasar por save() y recalcula este proyecto y el anterior
        if (false === ProjectDocumentLinker::link($model, (int)$project->idproyecto)) {
            Tools::log()->error('record-save-error');
            return true;
        }

        Tools::log()->info('record-updated-correctly');
        return true;
    }

    /**
     * @param string $viewName
     * @param EditView $view
     */
    protected function loadData($viewName, $view)
    {
        $mainViewName = $this->mainTabName();
        $idproyecto = $this->mainTabModelValue('idproyecto');

        switch ($viewName) {
            case $mainViewName:
                $title = $this->title;
                parent::loadData($viewName, $view);
                if (false === $view->model->exists()) {
                    if (false === empty($this->user->idempresa)) {
                        $view->model->idempresa = $this->user->idempresa;
                    }
                    $this->setSettings('docfiles', 'active', true);
                } elseif (false === $view->model->userCanSee($this->user)) {
                    // no mostramos el nombre del proyecto en el título
                    $this->title = $title;
                    $this->setTemplate('Error/AccessDenied');
                } elseif (false === $view->model->editable) {
                    $this->disableProjectColumns($view);
                    $this->setSettings('EditUserProyecto', 'active', false);
                } elseif (false === $view->model->privado) {
                    $this->setSettings('EditUserProyecto', 'active', false);
                }
                break;

            case 'docfiles':
                $this->loadDataDocFiles($view, $this->getModelClassName(), $this->getModel()->id());
                break;

            case 'EditUserProyecto':
            case 'ListNotaProyecto':
            case 'ListStockProyecto':
            case 'ListTareaProyecto':
            case 'ListServicioAT':
                $where = [Where::eq('idproyecto', $idproyecto)];
                $view->loadData('', $where);
                break;

            case 'ListReciboCliente':
                // recibos de las facturas de cliente vinculadas al proyecto
                $sql = 'SELECT idfactura FROM facturascli WHERE idproyecto = ' . $this->dataBase->var2str($idproyecto);
                $where = [Where::in('idfactura', $sql)];
                $view->loadData('', $where);
                break;

            case 'ListAlbaranCliente':
            case 'ListAlbaranProveedor':
            case 'ListFacturaCliente':
            case 'ListFacturaProveedor':
            case 'ListPedidoCliente':
            case 'ListPedidoProveedor':
            case 'ListPresupuestoCliente':
            case 'ListPresupuestoProveedor':
            case 'ListAsiento':
                $where = [Where::eq('idproyecto', $idproyecto)];
                $view->loadData('', $where);

                // añadimos el botón de nuevo documento, no para asientos
                if ($viewName !== 'ListAsiento') {
                    $codcliente = $this->mainTabModelValue('codcliente');
                    $url = $view->model->url('edit') . '?idproyecto=' . $idproyecto;
                    if (false === empty($codcliente)
                        && in_array($view->model->modelClassName(), ['PresupuestoCliente', 'PedidoCliente', 'AlbaranCliente', 'FacturaCliente'])) {
                        $url .= '&codcliente=' . $codcliente;
                    }
                    $this->tab($viewName)->addButton([
                        'type' => 'link',
                        'action' => $url,
                        'color' => 'success',
                        'icon' => 'fa-solid fa-plus',
                    ]);
                }

                // si hay documentos y el usuario puede modificar, añadimos el botón de desvincular
                if ($view->count > 0 && $this->permissions->allowUpdate) {
                    $this->tab($viewName)->addButton([
                        'type' => 'action',
                        'action' => 'unlink-up-' . $view->model->modelClassName(),
                        'color' => 'warning',
                        'icon' => 'fa-solid fa-unlink',
                        'label' => 'unlink-document'
                    ]);
                }
                break;
        }
    }

    protected function rebuildStockAction(?int $idproyecto = null): void
    {
        // el botón solo se muestra a administradores
        if (false === $this->user->admin) {
            Tools::log()->warning('not-allowed-modify');
            return;
        } elseif (false === $this->validateUpdateAction()) {
            return;
        }

        if (empty($idproyecto)) {
            $project = $this->getProjectFromRequest();
            if (null === $project) {
                return;
            }
            $idproyecto = $project->idproyecto;
        }

        if (ProjectStockManager::rebuild($idproyecto)) {
            ProjectTotalManager::recalculate($idproyecto);
            Tools::log()->notice('project-stock-rebuild-ok');
            return;
        }

        Tools::log()->warning('project-stock-rebuild-error');
    }

    private function tableColToNumber(string $name): string
    {
        return Tools::config('db_type') == 'postgresql' ?
            'CAST(' . $name . ' as integer)' :
            'CAST(' . $name . ' as unsigned)';
    }

    protected function unlinkUpAction(string $modelName): bool
    {
        if (false === $this->validateUpdateAction($modelName)) {
            return true;
        }

        // obtenemos el proyecto
        $project = $this->getProjectFromRequest();
        if (null === $project) {
            return true;
        }

        $codes = $this->request->request->getArray('codes');
        if (empty($codes)) {
            Tools::log()->warning('no-selected-item');
            return true;
        }

        $unlinked = 0;
        foreach ($codes as $code) {
            // solo desvinculamos documentos de este proyecto
            $doc = ProjectDocumentLinker::loadRecord($modelName, $code);
            if (null === $doc || $doc->idproyecto != $project->idproyecto) {
                continue;
            }

            if (false === ProjectDocumentLinker::link($doc, null)) {
                Tools::log()->error('record-save-error');
                return true;
            }
            $unlinked++;
        }

        if (0 === $unlinked) {
            Tools::log()->warning('record-not-found');
            return true;
        }

        Tools::log()->info('record-updated-correctly');
        return true;
    }

    /**
     * Comprueba si el usuario puede ver el proyecto de la petición. Si es un proyecto nuevo, devuelve true.
     *
     * @return bool
     */
    private function userCanSeeProject(): bool
    {
        $code = $this->request->queryOrInput('code', '');
        if (empty($code)) {
            return true;
        }

        $project = new Proyecto();
        return false === $project->load($code) || $project->userCanSee($this->user);
    }

    /**
     * Comprueba que el usuario puede modificar el proyecto y, si se indica, el tipo de documento,
     * y que el token del formulario es válido.
     *
     * @param string $modelName
     * @return bool
     */
    private function validateUpdateAction(string $modelName = ''): bool
    {
        if (false === $this->permissions->allowUpdate) {
            Tools::log()->warning('not-allowed-modify');
            return false;
        } elseif ($modelName !== '' && false === $this->user->can('Edit' . $modelName, 'update')) {
            Tools::log()->warning('not-allowed-modify');
            return false;
        }

        return $this->validateFormToken();
    }
}
