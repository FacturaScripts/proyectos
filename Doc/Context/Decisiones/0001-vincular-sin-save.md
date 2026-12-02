# 0001. Vincular documentos con UPDATE directo

- Fecha: 2022-08-12 (ficha); 2026-11-25 (API)
- Commits: `ad1387f`, `fc5a778`
- Estado: vigente

## Contexto

Había que vincular a un proyecto facturas emitidas, presupuestos aceptados o asientos de ejercicios cerrados, y `save()` los rechaza.

## Decisión

`Lib/ProjectDocumentLinker.php` actualiza `idproyecto` con SQL directo y recalcula stock y totales del proyecto nuevo y del anterior. Lo usan la ficha y `Controller/ApiVincularProyecto.php`.

## Consecuencias

No se ejecutan `save()` ni los hooks del documento; los recálculos se llaman a mano. Solo valen los modelos de `MODELS`.
