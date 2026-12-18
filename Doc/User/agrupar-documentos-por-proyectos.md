Vincula a un proyecto los presupuestos, pedidos, albaranes y facturas de compra y de venta, y los asientos, para ver en un solo sitio lo que cuesta y lo que se factura.

## 🔗 Vincular un documento existente

Abre el proyecto y entra en el grupo **Compras** o **Ventas** de la izquierda; elige el tipo de documento.

![Documentos de un proyecto](../Assets/agrupar-documentos-por-proyectos/01-presupuestos.png)

1. **Vincular...**: asocia un documento que ya existe.
2. **+**: crea un documento nuevo ya ligado al proyecto (en ventas, con el cliente del proyecto).
3. **Desvincular...**: quita el vínculo de los documentos que marques.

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

La ficha del proyecto resume las compras, lo pendiente de facturar y las ventas.

![Totales del proyecto](../Assets/agrupar-documentos-por-proyectos/03-totales.png)

1. **Total compras**.
2. **Pendiente facturar**.
3. **Total ventas**.

Junto a ellos verás el **Beneficio** (total de ventas menos total de compras) y el **Margen**, que es ese beneficio en porcentaje sobre las ventas. En el listado de proyectos puedes ordenar por beneficio y mostrar la columna del margen.

## 🖨️ Entregar todos los presupuestos al cliente

En la pestaña **Presupuestos a clientes** del proyecto, los botones **Presupuestos en PDF** y **Presupuestos en Excel** generan un único documento con todos los presupuestos de venta del proyecto, sin agruparlos en un pedido:

1. Cada presupuesto con sus datos, sus líneas y sus totales.
2. Al final, un resumen con el total de cada presupuesto y la suma de todos.
3. El desglose de bases imponibles, IVA, recargo de equivalencia e IRPF de todos los presupuestos.
4. Las formas de pago usadas, con su cuenta bancaria.

El PDF se abre en una pestaña nueva y el resumen (puntos 2 a 4) empieza en una página aparte.

## Ver también

- [Cómo crear un proyecto](como-crear-un-proyecto.md)
- [Cronjobs del plugin Proyectos](cronjobs-del-plugin-proyectos.md)
