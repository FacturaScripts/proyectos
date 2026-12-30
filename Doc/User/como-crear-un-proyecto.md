Un **proyecto** agrupa las tareas, las notas y los documentos de compra y de venta de un trabajo, y suma sus importes en un solo sitio.

## 📋 Crear el proyecto

Entra en el menú **Proyectos → Proyectos** y pulsa **Nuevo**.

![Listado de proyectos](../Assets/como-crear-un-proyecto/01-listado.png)

1. Botón **Nuevo**. Arriba, las pestañas **Abierto**, **Privado** y **Cerrado** separan los proyectos según su estado y su privacidad.

También puedes crearlo desde el **Tablero** (la página de inicio), con el botón **Proyecto** del bloque **Crear**:

![Crear un proyecto desde el Tablero](../Assets/como-crear-un-proyecto/04-escritorio.png)

1. **Proyecto**: abre el formulario de un proyecto nuevo. Solo aparece si tienes permiso para modificar proyectos.

En el bloque **Abrir** del mismo Tablero aparecen los tres últimos proyectos que has creado en los últimos 7 días, para volver a ellos con un clic.

Rellena el formulario y pulsa **Guardar**:

![Formulario de un proyecto](../Assets/como-crear-un-proyecto/02-formulario.png)

1. **Descripción** (obligatoria): qué es el proyecto.
2. **Nombre** (opcional): si lo dejas vacío, el programa le asigna uno automático con el patrón que se configura en **Administrador → Proyectos → General** (por defecto `PR-año-número`).
3. **Fecha de inicio** y **Fecha de fin**: opcionales. La **Fecha** es la de creación y no se cambia.
4. **Estado** (obligatorio): el que tendrá el proyecto. Por defecto es el estado marcado como predeterminado; para cambiarlos mira [Estados de proyectos](estados-de-proyectos.md).
5. **Administrador** (obligatorio): el usuario responsable del proyecto.
6. **Privado**: si lo marcas, solo lo ven el administrador, los administradores del programa y los usuarios que añadas. Mira [Notas y usuarios de un proyecto](notas-y-usuarios-del-proyecto.md).

También puedes elegir el **Cliente** y, si hay varias empresas, la **Empresa**. Los totales de compras, pendiente de facturar y ventas, el beneficio y el margen los calcula el programa; no se editan. Mira [Agrupar documentos por proyectos](agrupar-documentos-por-proyectos.md).

## 🧩 Lo que se activa al guardar

Cuando el proyecto ya existe aparecen sus pestañas:

![Pestañas de un proyecto](../Assets/como-crear-un-proyecto/03-pestanas.png)

1. **Tareas**: el trabajo del proyecto, con su fase. Mira [Gestión de tareas de proyectos](gestion-de-tareas-de-proyectos.md).
2. **Notas**: apuntes del proyecto. Mira [Notas y usuarios de un proyecto](notas-y-usuarios-del-proyecto.md).

También están **Archivos**, **Usuarios** (desactivada si el proyecto no es privado) y los grupos **Compras**, **Ventas** y **Contabilidad** (con los **Asientos**), con los documentos vinculados: mira [Agrupar documentos por proyectos](agrupar-documentos-por-proyectos.md). Con el plugin Servicios activo, los **Servicios** del proyecto están dentro del grupo **Ventas**.

> ⚠️ Si el estado del proyecto no es editable (por ejemplo Completado o Rechazado), el formulario queda bloqueado salvo el propio campo **Estado**.

## ✍️ Firmar el acta de entrega

Con el plugin **FirmarDocumentos** (versión 2.0 o superior), la ficha del proyecto tiene la pestaña **Firma**, desde la que envías plantillas legales a su cliente.

1. En **Informes → Firmas → Plantillas**, pulsa **Ejemplos**. Se crea, entre otras, **Acta de entrega de un proyecto**.
2. Completa las partes marcadas con **[COMPLETAR**, revisa el texto con tu asesor y activa la plantilla.
3. Abre el proyecto, entra en **Firma**, pulsa **Enviar una plantilla** y elige el acta. El proyecto debe tener un cliente.

Cuando el cliente firme, marca la fecha de entrega y pulsa **Aplicar los marcados** para guardarla como fecha de fin del proyecto. Si el proyecto está cerrado, no se modifica.

## Ver también

- [Estados de proyectos](estados-de-proyectos.md)
- [Gestión de tareas de proyectos](gestion-de-tareas-de-proyectos.md)
- [Agrupar documentos por proyectos](agrupar-documentos-por-proyectos.md)
