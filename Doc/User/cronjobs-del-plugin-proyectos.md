El plugin tiene una tarea programada que mantiene al día los datos calculados de los proyectos.

## ⏱️ `project-stock-update`

Se ejecuta **una vez al mes** y, para cada proyecto:

1. Recalcula el número de archivos adjuntos.
2. Regenera el stock del proyecto.
3. Recalcula los totales (compras, pendiente de facturar y ventas).

Si en **Administrador → Proyectos → General** tienes marcada la opción **Quemar stock**, además vuelve a guardar todos los stocks para aplicar el descuento del stock de los proyectos. Al terminar limpia la caché para que los listados muestren los totales nuevos.

> ⚠️ No necesitas hacer nada: la ejecuta el cron del programa. Para regenerar el stock de un proyecto al momento, un administrador puede usar el botón **Reconstruir stock** de la pestaña **Stock** del proyecto (aparece si activas **Mostrar stock del proyecto** en la configuración).

## Ver también

- [Agrupar documentos por proyectos](agrupar-documentos-por-proyectos.md)
