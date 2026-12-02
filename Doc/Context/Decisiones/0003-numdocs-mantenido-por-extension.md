# 0003. Contador de adjuntos con extensión, migración y cron

- Fecha: 2026-11-04
- Commits: `cde4326`
- Estado: vigente

## Contexto

Los proyectos necesitaban el filtro «Tiene adjuntos», como los documentos de compra y venta.

## Decisión

Columna `proyectos.numdocs` mantenida por `Lib/ProjectAttachmentManager.php`: se recalcula desde la extensión de `AttachedFileRelation`, desde una migración única y desde el Cron mensual. Solo actualiza esa columna.

## Consecuencias

Los borrados en cascada no pasan por el modelo y solo los corrige el Cron.
