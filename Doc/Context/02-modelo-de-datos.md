# Modelo de datos

## Cómo es hoy

| Tabla | Modelo | Contenido |
|---|---|---|
| `proyectos` | `Proyecto` | Proyecto: cliente, empresa, estado, usuario creador, fechas, `privado`, `editable`, totales y `numdocs`. |
| `proyectos_estados` | `EstadoProyecto` | Estados con `color`, `editable` y `predeterminado`. |
| `proyectos_users` | `UserProyecto` | Usuarios autorizados en un proyecto privado. |
| `tareas` | `TareaProyecto` | Tareas: fase, usuario asignado (`nick`, opcional), fechas, `fechacompletado`. |
| `tareas_fases` | `FaseTarea` | Fases con `tipo`, estado de proyecto asociado y `predeterminado`. |
| `proyectos_notas` | `NotaProyecto` | Notas de un proyecto o de una tarea. |
| `proyectos_stocks` | `StockProyecto` | Stock por proyecto y referencia: `cantidad`, `reservada`, `pterecibir`, `disponible`. |

Más la columna `idproyecto` añadida a otras tablas (ver [01-arquitectura.md](01-arquitectura.md)).

Campos con significado no evidente:

- `Proyecto.editable`: no se edita a mano; se copia siempre del estado (`test()` y `onChange('idestado')`). Con un estado no editable, las columnas de proyecto de los documentos quedan en solo lectura.
- `Proyecto.totalcompras`, `totalventas`, `totalpendientefacturar`, `beneficio`, `margen`, `numdocs`: los calcula `Lib/`; no se rellenan desde formularios.
- `FaseTarea.tipo`: 0 completada, 1 cancelada, 2 en proceso (constantes `TareaProyecto::TYPE_*`); `null` si la fase no tiene tipo. Solo una fase puede tener cada tipo (`resetPhaseType()`).
- `FaseTarea.idestado`: estado al que pasa el proyecto cuando una tarea entra en esa fase.
- `NotaProyecto.idtarea`: si está vacío, la nota es del proyecto.
- Visibilidad: ver [04-permisos-y-visibilidad.md](04-permisos-y-visibilidad.md).

## Por qué

- Estados y fases por defecto salen de `Data/Lang/ES/*.csv` (Nuevo, Procesando, Completado, Rechazado / Pendiente, Procesando, Completado, Cancelada).
- `EstadoProyecto` y `FaseTarea` no se pueden borrar si son predeterminados (`5ff0c42`), y al marcar uno como predeterminado se quita la marca al resto.
- Las claves ajenas de los documentos usan `ON DELETE SET NULL`: borrar un proyecto no borra documentos.
- `33f98e2`: se arregló el borrado en cascada de notas.

## Al cambiarlo

- Orden de creación de tablas: `EstadoProyecto`, `Proyecto`, `UserProyecto`, `FaseTarea`, `TareaProyecto`, `NotaProyecto`, `StockProyecto`. Cada `install()` instancia sus dependencias.
- Una columna nueva en `proyectos` exige actualizar `Table/proyectos.xml` y, si hay datos antiguos, una migración como `Migration/RecalculateProjectAttachments.php`.
