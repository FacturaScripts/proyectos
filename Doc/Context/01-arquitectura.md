# Arquitectura

El plugin añade proyectos al core: un proyecto agrupa tareas, notas, usuarios autorizados, documentos de compra y venta, asientos y servicios, y acumula sus totales y su stock.

## Cómo es hoy

- Versión 5.4, `min_version` 2026.85. `compatible = 'FacturasProgramadas,WhatsAppClient'`. No declara `require`: Servicios, FacturasProgramadas y WhatsAppClient son opcionales y se detectan con `Plugins::isEnabled()` o `class_exists()`.
- `Init.php`: registra la ruta `/api/3/vincularProyecto`, carga todas las extensiones, registra los tres Mod de cabecera (ventas, compras, contabilidad), carga las extensiones de Randomizer y de WhatsAppClient si están activos y, en `update()`, inicializa tablas, migración, ajustes, rol y notificaciones de correo.
- `Model/`: `Proyecto`, `TareaProyecto`, `NotaProyecto`, `UserProyecto`, `StockProyecto`, `EstadoProyecto`, `FaseTarea` y `Join/TareaProyecto` (tareas unidas con proyectos y estados para los listados).
- `Controller/`: `ListProyecto`, `EditProyecto` (la ficha, 1000 líneas, con las pestañas de documentos repartidas en los grupos `purchases`, `sales` —que incluye los servicios— y `accounting` para los asientos), `ListTareaProyecto`, `EditTareaProyecto`, `EditNotaProyecto`, `KanbanProyectos`, `AdminProyectos` (ajustes, estados y fases), `ApiVincularProyecto`, `Informes/ReportProyecto` e `Informes/ReportTareaProyecto`.
- `Lib/`: la lógica de negocio reutilizable (ver [03-flujos.md](03-flujos.md)): `ProjectDocumentLinker`, `ProjectStockManager`, `ProjectTotalManager`, `ProjectAttachmentManager` y `ProjectCodeGenerator`. `ProjectReport` y `TaskReport` calculan los informes sobre `BaseReport`. `Lib/Random/Proyectos.php` genera proyectos de prueba.
- `Extension/`:
  - `Table/*.xml` añaden `idproyecto` (con clave ajena `ON DELETE SET NULL`) a presupuestos, pedidos, albaranes y facturas de cliente y proveedor, asientos, `serviciosat` y `facturascli_prog`.
  - `XMLView/*.xml` añaden la columna y el filtro de proyecto a listados y fichas.
  - `Controller/*.php` añaden la pestaña de proyectos a `EditCliente`, la de stock a `EditProducto`, el filtro a `ListAsiento`, el autocompletado de proyectos a las fichas de documentos (trait `ProjectControllerSalesPurchases`) y el soporte a `NewServicioAT`, `DocumentStitcher`, `CopyModel` (copia el proyecto al duplicar), `Dashboard` (botón de crear proyecto y proyectos recientes del usuario, con los pipes `loadCreateLinks` y `loadOpenLinks`) y `Randomizer`, y el bloque de proyectos del lateral de `WaClientChat` (WhatsAppClient).
  - `Model/Base/BusinessDocument.php` recalcula stock y totales al actualizar o borrar un documento; `Model/Stock.php` descuenta el stock de proyecto (ajuste `burnstock`); `Model/AttachedFileRelation.php` mantiene `numdocs`; `Model/FacturaProgramada.php` copia el proyecto a la factura generada.
- `Mod/`: `SalesHeaderHTMLMod`, `PurchasesHeaderHTMLMod` y `AccountingHeaderHTMLMod` pintan el campo proyecto en el modal de detalles del documento (autocompletado con `Assets/JS/AutocompleteProject.js`) y lo guardan en `applyBefore()`. El de contabilidad lo pinta en la cabecera del asiento. Los tres permiten asignar el proyecto antes de guardar el documento y no pintan el campo si no existe ningún proyecto (salvo que el documento ya tenga uno): no habría nada que buscar.
- `Cron.php`: trabajo mensual `project-stock-update`.
- `Migration/RecalculateProjectAttachments.php`: rellena `numdocs` una sola vez.
- `Data/Lang/ES/*.csv`: estados de proyecto y fases de tarea por defecto.
- Solo se mantiene la traducción en español (`56a8249`, `05a707d`).

## Por qué

El plugin nació en 2020 como una pestaña de proyectos sobre documentos de negocio y creció por capas (stock, tareas, totales, kanban, API). Por eso la lógica se concentra en `Lib/` y las extensiones solo la llaman.

## Al cambiarlo

- Las clases se usan desde `Dinamic`, no desde el espacio de nombres del plugin (`78c7bae`, `5454945`).
- Toda extensión nueva hay que registrarla en `Init::init()`.
- Los controladores de gestión tienen permisos de rol: si añades uno, súmalo a la lista de `createRoleForPlugin()`.
