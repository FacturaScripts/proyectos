Vincula a un proyecto los presupuestos, pedidos, albaranes y facturas de compra y de venta, y los asientos, para ver en un solo sitio lo que cuesta y lo que se factura.

## 🔗 Vincular un documento existente

Abre el proyecto y entra en el grupo **Compras** o **Ventas** de la izquierda; elige el tipo de documento.

![Documentos de un proyecto](../Assets/agrupar-documentos-por-proyectos/01-presupuestos.png)

1. **Presupuestos en PDF** (solo en **Presupuestos a clientes**): todos los presupuestos del proyecto en un PDF. Mira el apartado **Entregar todos los presupuestos al cliente**, más abajo.
2. **Presupuestos en Excel** (solo en **Presupuestos a clientes**): lo mismo, en una hoja de cálculo.
3. **Vincular...**: asocia un documento que ya existe.
4. **+**: crea un documento nuevo ya ligado al proyecto (en ventas, con el cliente del proyecto).
5. **Desvincular...**: quita el vínculo de los documentos que marques.

![Vincular un documento](../Assets/agrupar-documentos-por-proyectos/02-vincular.png)

1. **Código** del documento: escribe o busca.
2. **Aceptar**.

> ⚠️ Necesitas permiso para modificar el proyecto. Los grupos solo aparecen para los usuarios que pueden abrir ese tipo de documento (**Administrador → Usuarios → Permisos**).

## 🧾 Asignar el proyecto desde el documento

También puedes hacerlo al revés: abre el documento, pulsa **Detalle** en su cabecera, elige el **Proyecto** en el campo correspondiente y guarda. Con el botón de la ✕ de ese campo lo quitas.
Al **duplicar** un documento de compra o venta, la copia queda vinculada al mismo proyecto que el original.

En los asientos el campo **Proyecto** está en la propia cabecera. Puedes elegirlo también antes de guardar el documento o el asiento.

> El campo **Proyecto** solo aparece cuando hay al menos un proyecto creado.

## 💶 Totales del proyecto

La ficha del proyecto resume las compras, lo pendiente de facturar, las ventas y lo que se gana con ellas. El programa los recalcula solo cada vez que vinculas, desvinculas o cambias un documento; no se editan a mano.

![Totales del proyecto](../Assets/agrupar-documentos-por-proyectos/03-totales.png)

1. **Total compras**.
2. **Pendiente facturar**.
3. **Total ventas**.
4. **Beneficios**: el total de ventas menos el total de compras. Si las compras superan a las ventas, sale en negativo.
5. **Margen**: ese beneficio en porcentaje sobre las ventas. Si el proyecto no tiene ventas, es 0.

En el listado de **Proyectos** la columna **Beneficios** se ve siempre y puedes ordenar por ella; la columna **Margen** está oculta y la puedes mostrar desde las opciones del listado.

## 🖨️ Entregar todos los presupuestos al cliente

En la pestaña **Presupuestos a clientes** del proyecto, los botones **Presupuestos en PDF** y **Presupuestos en Excel** (marcas 1 y 2 de la primera imagen; el nombre completo se lee al pasar el ratón por encima) generan un único documento con todos los presupuestos de venta del proyecto, sin agruparlos en un pedido:

1. Cada presupuesto con sus datos, sus líneas y sus totales.
2. Al final, un resumen con el total de cada presupuesto y la suma de todos.
3. El desglose de bases imponibles, IVA, recargo de equivalencia e IRPF de todos los presupuestos.
4. Las formas de pago usadas, con su cuenta bancaria.

El PDF se abre en una pestaña nueva y el resumen (puntos 2 a 4) empieza en una página aparte. El Excel se descarga con los mismos datos.

> ⚠️ Si el proyecto no tiene presupuestos de venta vinculados, el programa avisa de que no hay datos y no genera nada.

## Ver también

- [Cómo crear un proyecto](como-crear-un-proyecto.md)
- [Cronjobs del plugin Proyectos](cronjobs-del-plugin-proyectos.md)
