# Permisos y visibilidad

## Cómo es hoy

- `Init::createRoleForPlugin()` crea el rol `Proyectos` con acceso a `AdminProyectos`, `EditNotaProyecto`, `EditProyecto`, `EditTareaProyecto`, `ListProyecto` y `ListTareaProyecto`, dentro de una transacción.
- `Proyecto::userCanSee()`: ven el proyecto el administrador, su creador y los usuarios de `proyectos_users`; los públicos, solo los usuarios de su empresa o sin empresa asignada (`6081f68`).
- `Proyecto::visibleProjectsSql()` aplica la misma regla en SQL para «Mis tareas» y los informes de proyectos y de tareas; `publicWhere()` da el filtro de públicos.
- `EditProyecto`:
  - Antes de cualquier acción (salvo la vacía y `autocomplete`) comprueba `userCanSeeProject()`, porque la denegación de `loadData()` llega tarde (`62e2e5b`).
  - Vincular, desvincular, importar tareas y pagar recibos validan permiso de modificación, token y el permiso del documento (`Edit<Modelo>`).
  - `rebuild-stock` exige administrador.
  - Las pestañas de ventas y compras solo aparecen con permiso sobre cada documento (`60d272d`).
  - Exportar proyectos privados ajenos está bloqueado (`3364d88`).
- `KanbanProyectos` solo abre proyectos visibles y no deja mover tareas de proyectos ajenos o no editables.

## Al cambiarlo

Toda acción nueva de `EditProyecto` debe pasar por `validateUpdateAction()`. Hay tests de visibilidad en `Test/main/ProyectoTest.php`.
