# Flujos principales

## Vincular y desvincular documentos

`Lib/ProjectDocumentLinker.php` es el único punto que escribe `idproyecto` desde la ficha (`EditProyecto::linkUpAction` y `unlinkUpAction`) y la API (`Controller/ApiVincularProyecto.php`, `POST|PUT /api/3/vincularProyecto` con `modelo`, `id` e `idproyecto`; vacío o `null` desvincula).

- Hace un `UPDATE` directo, sin `save()`. Motivo: poder vincular facturas emitidas, presupuestos aceptados o asientos de ejercicios cerrados, que `save()` rechaza (`fc5a778`; antes `ad1387f`, tarea 1425). Ver [Decisiones/0001](Decisiones/0001-vincular-sin-save.md).
- Después recalcula stock y totales del proyecto nuevo y del anterior.
- Modelos permitidos: los ocho de compra y venta más `Asiento` (constante `MODELS`).
- Desde el propio documento, el Mod de cabecera guarda `idproyecto` en `applyBefore()` y la extensión `BusinessDocument::saveUpdate()` recalcula (`52d0e13`).
- Agrupar documentos de proyectos distintos deja `idproyecto = null` en el nuevo (`Extension/Controller/DocumentStitcher.php`, `aedaf4b`).
- Duplicar un documento de compra o venta (`CopyModel`) copia su `idproyecto` al nuevo mediante los pipes `beforeSavePurchase` y `beforeSaveSales` (`Extension/Controller/CopyModel.php`, sugerencia 3234); los asientos duplicados no lo conservan.

## Totales

`Lib/ProjectTotalManager::recalculate()` suma compras (facturas, albaranes, pedidos) y ventas (presupuestos, pedidos, albaranes, facturas) del proyecto y guarda `totalpendientefacturar` (neto de presupuestos, pedidos y albaranes, nunca negativo).

- Un documento con hijos solo cuenta lo que no han consumido los hijos **del mismo proyecto**: `max(0, total_padre - total_hijos)`. Así no se cuenta dos veces un albarán ya facturado (`5af9fc1`, `8cabc54`, `676759c`). Ver [Decisiones/0002](Decisiones/0002-totales-restando-hijos.md).
- Las compras no incluyen presupuestos.
- `beneficio = totalventas - totalcompras` y `margen` es su porcentaje sobre `totalventas` (0 sin ventas), redondeados a 2 decimales (sugerencia 3359). Usa los mismos totales, con impuestos e incluyendo presupuestos y pedidos.
- Termina con `$project->save()`.

## Exportar los presupuestos del proyecto

`EditProyecto::exportEstimationsAction()` (acciones `export-estimations-PDF` y `export-estimations-XLS` de la pestaña `ListPresupuestoCliente`, en `execAfterAction`) usa `ExportManager`: una página `addBusinessDocPage()` por presupuesto y tres `addTablePage()` de resumen (totales por presupuesto, impuestos y retenciones sumados con `Calculator::getSubtotals()`, y formas de pago con su IBAN). Así respeta PlantillasPDF si está activo (sugerencia 694). El control de acceso al proyecto lo hace `execPreviousAction()`.

- Los botones son enlaces (`type=link`), no acciones: el PDF se abre en otra pestaña (`target=_blank`) y la descarga del Excel no envía el formulario, que dejaría el spinner activo al no recargar la página.
- `ExportManager::addTablePage()` usa la etiqueta como clave de columna, así que las filas y la alineación se pasan por etiqueta.
- El PDF del core cambia de página en cada tabla, pero el de PlantillasPDF sigue en la página del último presupuesto con su cabecera. Como `ExportManager` no expone el motor, `Closure::bind` le pone el título del proyecto, quita el modelo de cabecera y fuerza la página nueva.
- Las retenciones se agrupan por porcentaje (el core las separa por código y porcentaje) y el IRPF va en positivo: el XLS del core antepone `'` a los textos que empiezan por `-`.

## Stock del proyecto

`Lib/ProjectStockManager::rebuild()` borra y reconstruye `proyectos_stocks` a partir de las líneas de los documentos del proyecto y de sus documentos hijos sin proyecto (los creados al agrupar). Solo actúa si el ajuste `proyectos.stock` está activo.

- `actualizastock` 1 o -1 suma o resta a `cantidad`; 2 va a `pterecibir`; -2 a `reservada`.
- Siempre se cuenta `cantidad - servido`, como hace el core con el stock del almacén: lo servido ya lo mueve el documento hijo. Contar la cantidad completa duplicaba los albaranes facturados en parte. Lo cubre `ProjectStockManagerTest`.
- Se ignoran productos sin stock o inexistentes.
- Ajuste `burnstock`: `Extension/Model/Stock.php` resta de `disponible` del almacén lo disponible de los proyectos; el Cron vuelve a guardar todos los stocks para aplicarlo.

## Estado de proyecto desde las tareas

`TareaProyecto::save()` cambia el estado del proyecto según la fase:

1. Fase predeterminada: el proyecto vuelve al estado predeterminado.
2. Fase sin `idestado`: no hace nada.
3. Fase sin `tipo`: el proyecto toma el `idestado` de la fase.
4. Fase con `tipo`: `checkOtherTasks()` mira si todas las tareas están en esa fase y, si no, `deepTaskCheck()` pasa el proyecto al estado de la fase completada cuando todas están completadas o canceladas.

También fija `fechacompletado` al entrar en una fase completada y envía correos (`new-task-user`, `new-task-status`, desactivados por defecto) al asignar usuario o cambiar de fase.

## Adjuntos

`Lib/ProjectAttachmentManager` mantiene `proyectos.numdocs` (`cde4326`). Lo disparan la extensión de `AttachedFileRelation` (alta y baja), la migración única y el Cron mensual (para los borrados en cascada, que no pasan por el modelo). Actualiza solo esa columna, sin `save()`. Ver [Decisiones/0003](Decisiones/0003-numdocs-mantenido-por-extension.md).

## Código de proyecto

`Lib/ProjectCodeGenerator::new()` rellena `nombre` si está vacío con el patrón `proyectos.patron` (por defecto `PR-{ANYO}-{NUM}`; también `{ANYO2}`, `{MES}`, `{DIA}`, `{0NUM}`) y `longnumero`. Con `reiniciar_patron_anualmente` busca el mayor número entre proyectos de la misma empresa y año con el mismo prefijo; sin él usa `count() + 1` (`b1d45d0`, `bf6101e`).

## Cron

`Cron.php`, trabajo `project-stock-update` cada mes: para cada proyecto recalcula adjuntos, stock y totales; si `burnstock`, regraba el stock; limpia la caché. Historia: empezó procesando todos, se limitó a 10 y 50 proyectos por tanda (`2048ac8`, `1f50c41`) y se volvió a procesar todos (`bf719a0`); el periodo se cambió después (`588de56`).

## Kanban

`Controller/KanbanProyectos.php` muestra las tareas de un proyecto por fase (SortableJS). Mover una tarea exige permiso de modificación, token válido, proyecto visible y editable (`e917f0e`, `30db375`).

## Informes de proyectos y de tareas

`Controller/Informes/ReportProyecto.php` y `ReportTareaProyecto.php` solo recogen los filtros (fechas de creación y empresa); los datos los calculan `Lib/ProjectReport` y `Lib/TaskReport`, y las vistas los pintan. Lo común está en `Lib/BaseReport` (filtros, visibilidad, meses y fila «Otros») y en `View/Macro/ProjectReport.html.twig` (tarjetas, enlaces, filtros y barras).

- Toda consulta debe llevar `BaseReport::where()`, que parte de `Proyecto::visibleProjectsSql()`. Antes contaba todos los proyectos y mostraba datos de los privados y de otras empresas a cualquiera con acceso al informe.
- Las cifras de arriba del informe de proyectos son solo de los abiertos: entre los cerrados están los rechazados, que conservan las ventas de sus presupuestos, y ningún campo del estado los distingue de los completados.
- El SQL usa `EXTRACT`, válido en MySQL y PostgreSQL. Los meses se restan desde el día 1; desde el 29, 30 o 31 se saltaban los meses cortos.
- Los enlaces a `ListProyecto` son formularios POST, porque el core no lee los filtros de la URL. El estado se envía por su posición en `ListProyecto::statusFilterValues()`; no cambies ese orden, también está en los filtros guardados por los usuarios.
- `EstadoProyecto::color` es un nombre de color de Bootstrap (`success`), no un color CSS.

En el informe de tareas:

- Una tarea está abierta si su fase no es completada ni cancelada **y su proyecto está abierto**. Al cerrar un proyecto no se tocan sus tareas, y antes seguían saliendo como abiertas y retrasadas. El filtro `situation` de `ListTareaProyecto` repite la misma regla para que los enlaces cuadren; si cambias una, cambia la otra. Sus posiciones tampoco se pueden cambiar.
- `fechacompletado` existe desde la versión 5.31 y no se rellenó en las tareas anteriores, porque la fecha sería inventada. Por eso el informe avisa de cuántas completadas no salen en el gráfico, y la media de días es solo de las completadas en los últimos 30.

## Al cambiarlo

Cualquier cambio en cómo se guarda un documento con proyecto debe seguir llamando a `rebuild()` y `recalculate()`. Prueba con `Test/main/ProjectTotalManagerTest.php` y `Test/main/ProjectDocumentLinkerTest.php`.
