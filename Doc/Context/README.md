# Proyectos: contexto del equipo

Esta carpeta guarda **por qué el código es como es**: las decisiones que no se ven leyendo una sola clase, para que
todo el equipo y los agentes trabajen con el mismo contexto. Lee este índice y abre solo el tema o la decisión que
necesites.

Se puede dividir en tantos archivos y subcarpetas como haga falta; este índice dice qué hay en cada uno y se actualiza
en el mismo trabajo que cambia el código.

## Temas

- [`01-arquitectura.md`](01-arquitectura.md): piezas del plugin, extensiones del core y dependencias opcionales.
- [`02-modelo-de-datos.md`](02-modelo-de-datos.md): tablas, modelos, estados, fases y columnas calculadas.
- [`03-flujos.md`](03-flujos.md): vincular documentos, totales, stock, estado desde tareas, adjuntos, código, cron, kanban e informes de proyectos y de tareas.
- [`04-permisos-y-visibilidad.md`](04-permisos-y-visibilidad.md): rol, proyectos privados y comprobaciones de `EditProyecto`.
- [`05-configuracion.md`](05-configuracion.md): ajustes `proyectos` y su efecto.
- [`06-integraciones.md`](06-integraciones.md): Servicios, FacturasProgramadas, Randomizer y API.
- [`07-puntos-delicados.md`](07-puntos-delicados.md): trampas, rendimiento y errores recurrentes.
- [`08-evolucion.md`](08-evolucion.md): etapas del código según el historial.

## Decisiones

- [`0001-vincular-sin-save.md`](Decisiones/0001-vincular-sin-save.md): por qué se vincula con UPDATE directo.
- [`0002-totales-restando-hijos.md`](Decisiones/0002-totales-restando-hijos.md): cómo evitar contar dos veces los documentos transformados.
- [`0003-numdocs-mantenido-por-extension.md`](Decisiones/0003-numdocs-mantenido-por-extension.md): cómo se mantiene el contador de adjuntos.
