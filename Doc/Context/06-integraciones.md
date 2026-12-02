# Integraciones con otros plugins

- **Servicios** (`ServicioAT`): `Extension/Table/serviciosat.xml` añade `idproyecto`; `EditProyecto::createViewsServices()` muestra la pestaña solo si la clase existe; `Extension/Controller/NewServicioAT.php` hereda cliente y proyecto de `?idproyecto=` (`6f7239c`, `7f60dba`). Activar Proyectos antes que Servicios hacía fallar el `ALTER TABLE`; `Init::initModelsFromOtherPlugins()` inicializa antes esas tablas (`3540826`).
- **FacturasProgramadas**: `Extension/Table/facturascli_prog.xml` y `Extension/Model/FacturaProgramada.php` copian el proyecto a la factura generada (`af92b4c`). Está declarado en `compatible`.
- **Randomizer**: `Lib/Random/Proyectos.php` y la extensión `Randomizer`, solo si el plugin está activo (`5c6682d`).
- **API del core**: recurso `vincularProyecto` registrado con `Kernel::addRoute` y `ApiRoot::addCustomResource`.
- **Core**: Mods de `SalesHeaderHTML`, `PurchasesHeaderHTML` y `AccountingHeaderHTML`; `AttachedFileRelation` y `Stock` por extensión.
