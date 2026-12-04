La **fase** indica en qué punto está una tarea. Las fases también pueden cambiar el estado del proyecto.

## ⚙️ Gestionar las fases

Entra en **Administrador → Proyectos** y abre la pestaña **Fases**. El programa trae cuatro: Pendiente, Procesando, Completado y Cancelada.

![Fases de tareas](../Assets/fases-de-tareas/01-fases.png)

1. **Añadir**: crea una fase nueva.
2. **Nombre** de la fase.
3. **Estado**: el estado de proyecto que se aplica cuando una tarea pasa a esta fase. Si lo dejas vacío, la fase no cambia el estado.
4. **Tipo**: Procesando, Completado o Cancelado. Solo una fase puede tener cada tipo; si se lo asignas a otra, se lo quita a la anterior.
5. **Por defecto**: la fase que reciben las tareas nuevas. Solo puede haber una.

## 🔄 Cómo cambia el estado del proyecto

Al guardar una tarea en una fase que tiene **Estado**:

- Si la fase no tiene **Tipo**, el proyecto toma ese estado.
- Si tiene **Tipo**, el proyecto toma ese estado cuando todas sus tareas están en esa fase. Y si todas están Completadas o Canceladas, pasa al estado de la fase de tipo Completado.
- Si la fase es la **predeterminada**, el proyecto vuelve al estado predeterminado.

## Ver también

- [Gestión de tareas de proyectos](gestion-de-tareas-de-proyectos.md)
- [Estados de proyectos](estados-de-proyectos.md)
- [Kanban de proyectos](kanban-de-proyectos.md)
