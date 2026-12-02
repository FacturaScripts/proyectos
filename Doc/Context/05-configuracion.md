# Configuración

Ajustes en `Tools::settings('proyectos', ...)`, editables en `AdminProyectos` (`XMLView/ConfigProyectos.xml`). `Init::setupSettings()` crea los tres primeros.

| Ajuste | Defecto | Efecto |
|---|---|---|
| `patron` | `PR-{ANYO}-{NUM}` | Nombre automático del proyecto. |
| `longnumero` | 6 | Ceros de `{0NUM}`. |
| `reiniciar_patron_anualmente` | 0 | Numeración por empresa y año. |
| `stock` | sin valor | Mostrar y calcular el stock de proyecto; apagado, `rebuild()` no hace nada. |
| `burnstock` | sin valor | Descontar el stock de proyectos del `disponible` del almacén. |

Las notificaciones por correo `new-task-user` y `new-task-status` se crean desactivadas en `Init::updateEmailNotifications()`.

## Al cambiarlo

`stock` y `burnstock` no se inicializan en `Init`; se leen con un valor por defecto en cada uso.
