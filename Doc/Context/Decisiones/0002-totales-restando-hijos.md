# 0002. Totales descontando los documentos hijos del mismo proyecto

- Fecha: 2026-03-12
- Commits: `5af9fc1`, `8cabc54`, `676759c`
- Estado: vigente

## Contexto

Un albarán o pedido facturado se contaba dos veces (él y su factura).

## Decisión

En `Lib/ProjectTotalManager.php`, cada documento con hijos aporta `max(0, total - total_hijos_del_proyecto)`; el pendiente de facturar suma los netos de presupuestos, pedidos y albaranes.

## Consecuencias

Si el hijo está en otro proyecto, el padre cuenta entero. Un cambio aquí requiere actualizar `Test/main/ProjectTotalManagerTest.php`.
