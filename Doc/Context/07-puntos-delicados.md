# Puntos delicados

- **Escritura directa de `idproyecto`.** `ProjectDocumentLinker::link()` salta `save()` a propósito. No lo sustituyas por `save()`: fallaría con documentos no editables y asientos cerrados.
- **Recalcular en cadena.** Cada guardado de un documento con proyecto dispara `rebuild()` (borra y reconstruye el stock del proyecto) y `recalculate()` (carga todos los documentos y llama a `Proyecto::save()`). Con proyectos grandes es caro.
- **Totales.** La resta de hijos solo cuenta los del mismo proyecto; si el hijo está en otro proyecto o sin proyecto, el padre cuenta entero. Esta lógica se corrigió varias veces (`676759c`, `5af9fc1`, `8cabc54`); hay tests.
- **Acciones de `EditProyecto`.** La denegación de acceso de `loadData()` llega después de las acciones, por eso se comprueba antes (`62e2e5b`, cambio marcado como «requiere pruebas exhaustivas»). Los commits `720bb29` a `559551c` muestran errores de sintaxis al copiar código de `EditCliente`.
- **Orden de `Init::update()`.** Las tablas de Servicios y FacturasProgramadas deben existir antes de comprobar los documentos (`3540826`); los modelos se inicializan antes de abrir la transacción del rol (`44035ac`).
- **Cron.** Carga todos los proyectos y regraba todo el stock si `burnstock`; limpia toda la caché. Ya se probó limitarlo por tandas y se volvió atrás (`bf719a0`).
- **`Extension/Model/Stock.php`.** Resta de `disponible` en cada guardado; depende de que el core recalcule `disponible` antes. No se ha comprobado aquí.
- **Fases.** `FaseTarea::save()` quita el `tipo` a las demás fases: un tipo solo puede estar en una.
- **Versión.** La de `facturascripts.ini` la suben los revisores.
- **Traducciones.** Solo se conserva `es_ES` (`56a8249`).
- **Tareas huérfanas.** Si la tabla `tareas` se queda sin su clave ajena a `proyectos` (copias o importaciones sin restricciones), al borrar proyectos quedan tareas sin proyecto y el core ya no puede volver a crear la clave: toda página que cargue `TareaProyecto` falla con `Cannot add or update a child row`. `Init::deleteOrphanTasks()` las borra en `update()` antes de comprobar la tabla, igual que haría el `ON DELETE CASCADE`.
- **Notas huérfanas.** Pasa lo mismo con `proyectos_notas` y sus claves ajenas a `proyectos` y `tareas`: `EditProyecto` falla al cargar la pestaña de notas (informes 3002 y 3459 de la forja). `Init::deleteOrphanNotes()` borra en `update()` las notas cuyo proyecto o tarea ya no existe, después de comprobar las tareas y antes de comprobar la tabla. Las notas sin tarea se conservan.
